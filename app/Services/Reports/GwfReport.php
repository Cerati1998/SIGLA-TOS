<?php

namespace App\Services\Reports;

use App\Enums\CheckpointStatus;
use App\Models\Certification;
use App\Models\SecurityDevice;
use App\Models\SecurityDeviceReplacement;
use App\Models\ShippingReportSection;
use App\Services\ShippingReportSectionOrder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

/**
 * The report of devices by vessel with the GWF template (H59): every device of the kit of each assignment of the report
 * of certifications (H55), as the certification left it and as it stayed after the reinspection of the checkpoint,
 * grouped by vessel call (H58). It reads the same filters as the preview, so the file lists the same assignments.
 *
 * Each device goes in the column of a section of the shipping line report (H61, criterion 8): the devices of the kit of
 * a type, by serial number from the lowest, go to the active sections of that type in their order. A section left
 * without a device stays empty, and a device left without a section does not show.
 *
 * @phpstan-type DeviceColumns array<string, string>
 * @phpstan-type GwfRow array{
 *     certification: Certification,
 *     group: string,
 *     certified: array<string, string>,
 *     final: array<string, string>,
 *     tapes: list<string>,
 *     observation: string,
 *     broken: list<string>,
 *     installed: list<string>,
 * }
 */
class GwfReport
{
    /**
     * The group of the assignments without a vessel call (criterion 7).
     */
    public const string WITHOUT_VESSEL = 'Sin nave';

    /**
     * The type of device of the sheet ACONDICIONAMIENTO: its sections are listed there as CINTA1 to CINTAn (decision of
     * the user of 2026-12-14).
     */
    public const string INSPECTION_TAPE = 'Cinta de inspección';

    /**
     * The active sections of the shipping line report, in their order, once loaded.
     *
     * @var EloquentCollection<int, ShippingReportSection>|null
     */
    private ?EloquentCollection $sections = null;

    public function __construct(private CertificationReport $report, private ShippingReportSectionOrder $order) {}

    /**
     * Get the assignments of the file, grouped by vessel and voyage and, within each call, by their start; the ones
     * without a call go last (criterion 3).
     *
     * @param  array<string, mixed>  $filters
     * @return Collection<int, GwfRow>
     */
    public function rows(array $filters): Collection
    {
        return $this->query($filters)
            ->get()
            ->map(fn (Certification $certification): array => $this->row($certification))
            ->sortBy([
                fn (array $first, array $second): int => ($first['group'] === self::WITHOUT_VESSEL) <=> ($second['group'] === self::WITHOUT_VESSEL),
                fn (array $first, array $second): int => $first['group'] <=> $second['group'],
                fn (array $first, array $second): int => $first['certification']->started_at <=> $second['certification']->started_at,
            ])
            ->values();
    }

    /**
     * Get the columns of the devices: the key and the name of each active section of the shipping line report, in their
     * order (criterion 4).
     *
     * @return DeviceColumns
     */
    public function deviceColumns(): array
    {
        $columns = [];

        foreach ($this->sections() as $section) {
            $columns[self::key($section)] = $section->name;
        }

        return $columns;
    }

    /**
     * Get how many sections of inspection tapes there are, for the columns CINTA1 to CINTAn of ACONDICIONAMIENTO.
     */
    public function tapeCount(): int
    {
        return $this->tapeSections()->count();
    }

    /**
     * Get the name of the group of an assignment: its vessel and voyage, as the file of the company writes them
     * («MAERSK JALAN - 643N»).
     */
    public function group(Certification $certification): string
    {
        $call = $certification->vesselCall;

        return $call === null ? self::WITHOUT_VESSEL : $call->vessel->name.' - '.$call->voyage;
    }

    /**
     * Get what the checkpoint says of the unit (criterion 5).
     */
    public function observation(Certification $certification): string
    {
        $checkpoint = $certification->checkpoint;

        if ($checkpoint === null) {
            return 'Sin checkpoint';
        }

        return match ($checkpoint->status()) {
            CheckpointStatus::InProgress => 'Checkpoint en proceso',
            CheckpointStatus::InReinspection => 'En reinspección',
            CheckpointStatus::ClosedWithObservation => 'Cerrado con observación',
            CheckpointStatus::Closed => $checkpoint->reinspections->isEmpty() ? 'Checkpoint OK' : 'Reinspección OK',
        };
    }

    /**
     * Get the assignments of the report with everything the file shows, loaded at once.
     *
     * @param  array<string, mixed>  $filters
     * @return Builder<Certification>
     */
    private function query(array $filters): Builder
    {
        return $this->report->filtered($filters)
            ->setEagerLoads([])
            ->with([
                'shippingLine', 'vesselCall.vessel', 'tractor', 'driver', 'certifier', 'kit.devices.lot',
                'replacements.removedDevice.lot', 'replacements.installedDevice',
                'checkpoint.steps.marks', 'checkpoint.reinspections',
            ]);
    }

    /**
     * Get one row of the file.
     *
     * @return GwfRow
     */
    private function row(Certification $certification): array
    {
        $reinspectionReplacements = $certification->replacements
            ->filter(fn (SecurityDeviceReplacement $replacement): bool => $replacement->reinspection_id !== null)
            ->sortBy([['created_at', 'asc'], ['id', 'asc']])
            ->values();

        $final = $certification->kit->devices;
        $certified = $this->distribute($this->devicesBeforeReinspection($final, $reinspectionReplacements));

        return [
            'certification' => $certification,
            'group' => $this->group($certification),
            'certified' => $certified,
            'final' => $this->distribute($final),
            'tapes' => array_values($this->tapeSections()->map(fn (ShippingReportSection $section): string => $certified[self::key($section)] ?? '')->all()),
            'observation' => $this->observation($certification),
            'broken' => array_values($reinspectionReplacements->map(fn (SecurityDeviceReplacement $replacement): string => $replacement->removedDevice->serial_number)->all()),
            'installed' => array_values($reinspectionReplacements->map(fn (SecurityDeviceReplacement $replacement): string => $replacement->installedDevice->serial_number)->all()),
        ];
    }

    /**
     * Get the devices the kit held before the reinspections, undoing their replacements from the last to the first. A
     * replacement changes the device in the kit too, so the kit holds the devices after it. The replacements of the
     * inspection itself (H38) stay: the certification closed with them.
     *
     * @param  Collection<int, SecurityDevice>  $devices
     * @param  Collection<int, SecurityDeviceReplacement>  $reinspectionReplacements
     * @return Collection<int, SecurityDevice>
     */
    private function devicesBeforeReinspection(Collection $devices, Collection $reinspectionReplacements): Collection
    {
        $before = $devices->keyBy('id');

        foreach ($reinspectionReplacements->reverse() as $replacement) {
            if ($before->has($replacement->installed_device_id)) {
                $before->forget($replacement->installed_device_id);
                $before->put($replacement->removed_device_id, $replacement->removedDevice);
            }
        }

        return $before->values();
    }

    /**
     * Share the devices out among the sections of the report: those of each type, by serial number from the lowest, go
     * to the sections of that type in their order (H61, criterion 8).
     *
     * @param  Collection<int, SecurityDevice>  $devices
     * @return array<string, string> The serial number of each section that got a device.
     */
    private function distribute(Collection $devices): array
    {
        /** @var array<int, list<string>> $serialsByType */
        $serialsByType = [];

        foreach ($devices->sortBy('serial_number', SORT_NATURAL) as $device) {
            $serialsByType[$device->lot->security_device_type_id][] = $device->serial_number;
        }

        $serials = [];

        foreach ($this->sections() as $section) {
            $serialsByType[$section->security_device_type_id] ??= [];
            $serial = array_shift($serialsByType[$section->security_device_type_id]);

            if ($serial !== null) {
                $serials[self::key($section)] = $serial;
            }
        }

        return $serials;
    }

    /**
     * Get the active sections of the shipping line report, in their order.
     *
     * @return EloquentCollection<int, ShippingReportSection>
     */
    private function sections(): EloquentCollection
    {
        return $this->sections ??= $this->order->activeSections();
    }

    /**
     * Get the sections of inspection tapes, in their order.
     *
     * @return EloquentCollection<int, ShippingReportSection>
     */
    private function tapeSections(): EloquentCollection
    {
        return $this->sections()
            ->filter(fn (ShippingReportSection $section): bool => $section->securityDeviceType->name === self::INSPECTION_TAPE)
            ->values();
    }

    /**
     * Get the key of the column of a section.
     */
    private static function key(ShippingReportSection $section): string
    {
        return 'section-'.$section->id;
    }
}
