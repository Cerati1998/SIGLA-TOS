<?php

namespace App\Services\Reports;

use App\Enums\CheckpointStatus;
use App\Enums\SecurityDeviceKind;
use App\Models\Certification;
use App\Models\CertificationStep;
use App\Models\SecurityDevice;
use App\Models\SecurityDeviceReplacement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * The report of devices by vessel with the GWF template (H59): every device of each assignment of the report of
 * certifications (H55), as the certification left it and as it stayed after the reinspection of the checkpoint, grouped
 * by vessel call (H58). It reads the same filters as the preview, so the file lists the same assignments.
 *
 * Each device goes in a column of its own, named after the section of SIGLA and the type of the device (assumption 1,
 * accepted by the user on 2026-12-14): «Cintas de pared interna · Cinta 1».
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

    public function __construct(private CertificationReport $report) {}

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
     * Get the columns of the devices the rows hold, in the order of the sections: the key of each column and its title.
     *
     * @param  Collection<int, GwfRow>  $rows
     * @return DeviceColumns
     */
    public function deviceColumns(Collection $rows): array
    {
        /** @var array<string, array{position: int, title: string}> $columns */
        $columns = [];

        foreach ($rows as $row) {
            foreach ($row['certification']->steps as $step) {
                foreach ($this->slots($step, $step->devices) as $key => $slot) {
                    $columns[$key] ??= ['position' => $step->position, 'title' => $slot['title']];
                    $columns[$key]['position'] = min($columns[$key]['position'], $step->position);
                }
            }
        }

        uksort($columns, fn (string $first, string $second): int => [$columns[$first]['position'], $first] <=> [$columns[$second]['position'], $second]);

        return array_map(fn (array $column): string => $column['title'], $columns);
    }

    /**
     * Get the most tapes one row holds, for the columns «Cinta 1» to «Cinta n» of ACONDICIONAMIENTO.
     *
     * @param  Collection<int, GwfRow>  $rows
     */
    public function tapeCount(Collection $rows): int
    {
        return (int) $rows->max(fn (array $row): int => count($row['tapes']));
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
                'shippingLine', 'vesselCall.vessel', 'shipper', 'tractor', 'driver', 'certifier', 'kit',
                'steps.section', 'steps.devices.lot.securityDeviceType',
                'replacements.removedDevice.lot.securityDeviceType', 'replacements.installedDevice',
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

        $certified = [];
        $final = [];
        $tapes = [];

        foreach ($certification->steps as $step) {
            $before = $this->devicesBeforeReinspection($step, $reinspectionReplacements);

            foreach ($this->slots($step, $before) as $key => $slot) {
                $certified[$key] = $slot['serial'];
            }

            foreach ($this->slots($step, $step->devices) as $key => $slot) {
                $final[$key] = $slot['serial'];
            }

            foreach ($before->sortBy('serial_number', SORT_NATURAL) as $device) {
                if ($device->lot->securityDeviceType->kind === SecurityDeviceKind::Tape) {
                    $tapes[] = $device->serial_number;
                }
            }
        }

        return [
            'certification' => $certification,
            'group' => $this->group($certification),
            'certified' => $certified,
            'final' => $final,
            'tapes' => $tapes,
            'observation' => $this->observation($certification),
            'broken' => array_values($reinspectionReplacements->map(fn (SecurityDeviceReplacement $replacement): string => $replacement->removedDevice->serial_number)->all()),
            'installed' => array_values($reinspectionReplacements->map(fn (SecurityDeviceReplacement $replacement): string => $replacement->installedDevice->serial_number)->all()),
        ];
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
     * Get the devices the step held before the reinspections, undoing their replacements from the last to the first.
     * The replacements of the inspection itself (H38) stay: the certification closed with them.
     *
     * @param  Collection<int, SecurityDeviceReplacement>  $reinspectionReplacements
     * @return Collection<int, SecurityDevice>
     */
    private function devicesBeforeReinspection(CertificationStep $step, Collection $reinspectionReplacements): Collection
    {
        $devices = $step->devices->keyBy('id');

        foreach ($reinspectionReplacements->reverse() as $replacement) {
            if ($replacement->certification_step_id === $step->id && $devices->has($replacement->installed_device_id)) {
                $devices->forget($replacement->installed_device_id);
                $devices->put($replacement->removed_device_id, $replacement->removedDevice);
            }
        }

        return $devices->values();
    }

    /**
     * Put the devices of a step in their columns: one per type of device, numbered in the order of their series.
     *
     * @param  iterable<SecurityDevice>  $devices
     * @return array<string, array{title: string, serial: string}>
     */
    private function slots(CertificationStep $step, iterable $devices): array
    {
        $byType = collect($devices)
            ->sortBy('serial_number', SORT_NATURAL)
            ->groupBy(fn (SecurityDevice $device): int => $device->lot->security_device_type_id);

        $slots = [];

        foreach ($byType as $typeId => $ofType) {
            foreach ($ofType->values() as $index => $device) {
                $number = $index + 1;
                $slots[sprintf('%d|%d|%d', $step->certification_section_id, $typeId, $number)] = [
                    'title' => $step->section->name.' · '.$device->lot->securityDeviceType->name.' '.$number,
                    'serial' => $device->serial_number,
                ];
            }
        }

        return $slots;
    }
}
