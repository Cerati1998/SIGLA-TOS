<?php

namespace Tests\Feature;

use App\Enums\SecurityDeviceKind;
use App\Exports\Gwf\CertificationSheet;
use App\Exports\Gwf\CheckpointSheet;
use App\Exports\Gwf\ConditioningSheet;
use App\Exports\Gwf\SummarySheet;
use App\Exports\GwfReportExport;
use App\Models\Certification;
use App\Models\CertificationSection;
use App\Models\CertificationStep;
use App\Models\Checkpoint;
use App\Models\Company;
use App\Models\Reinspection;
use App\Models\SecurityDevice;
use App\Models\SecurityDeviceLot;
use App\Models\SecurityDeviceReplacement;
use App\Models\SecurityDeviceType;
use App\Models\ShippingLine;
use App\Models\Vessel;
use App\Models\VesselCall;
use App\Services\Reports\GwfReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class GwfReportTest extends TestCase
{
    use RefreshDatabase;

    private const array FILTERS = ['from' => '2026-10-16', 'until' => '2026-10-22'];

    private ShippingLine $chiquita;

    private SecurityDeviceType $tape;

    private CertificationSection $evaporators;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-10-23 15:00:00');
        Company::factory()->create(['business_name' => 'Macromar Logistics SAC']);
        $this->chiquita = ShippingLine::factory()->create(['code' => 'CHQT', 'name' => 'Chiquita']);
        $this->tape = SecurityDeviceType::factory()->create(['name' => 'Cinta', 'kind' => SecurityDeviceKind::Tape]);
        $this->evaporators = CertificationSection::factory()->create(['name' => 'Evaporadores cerrados']);
    }

    public function test_the_units_are_grouped_by_vessel_and_voyage_and_the_ones_without_a_call_go_last(): void
    {
        $jalan = VesselCall::factory()->create(['vessel_id' => Vessel::factory()->create(['name' => 'MAERSK JALAN'])->id, 'voyage' => '643N']);
        $this->certification('SILU0000003', '2026-10-18 17:00:00', null);
        $this->certification('TEMU0000002', '2026-10-17 11:00:00', $jalan);
        $this->certification('SILU0000001', '2026-10-16 18:00:00', $jalan);

        $rows = app(GwfReport::class)->rows(self::FILTERS);

        $this->assertSame(['SILU0000001', 'TEMU0000002', 'SILU0000003'], $rows->map(fn (array $row): string => $row['certification']->container)->all());
        $this->assertSame(['MAERSK JALAN - 643N', 'MAERSK JALAN - 643N', 'Sin nave'], $rows->pluck('group')->all());
    }

    public function test_the_certification_sheet_has_the_devices_before_the_reinspection_and_the_checkpoint_sheet_the_ones_after(): void
    {
        $jalan = VesselCall::factory()->create(['vessel_id' => Vessel::factory()->create(['name' => 'MAERSK JALAN'])->id, 'voyage' => '643N', 'eta' => '2026-10-23']);
        $certification = $this->certification('MCDU1104565', '2026-10-17 17:52:00', $jalan, ['WXG6414877', 'WXG6414878']);
        $certification->update(['dispatched_at' => '2026-10-17 18:06:00']);
        $checkpoint = Checkpoint::factory()->closed()->create(['certification_id' => $certification->id, 'observations' => 'Sin novedad']);
        $reinspection = Reinspection::factory()->create(['checkpoint_id' => $checkpoint->id, 'closed_at' => now()]);
        $this->replace($certification, 'WXG6414877', 'WXG6415778', $reinspection);

        $export = new GwfReportExport(self::FILTERS);
        $sheets = $export->sheets();
        $certificationSheet = $this->sheet($sheets, CertificationSheet::class);
        $checkpointSheet = $this->sheet($sheets, CheckpointSheet::class);
        $conditioningSheet = $this->sheet($sheets, ConditioningSheet::class);

        $this->assertSame(['REPORTE SEMANAL - MACROMAR LOGISTICS SAC'], $certificationSheet[0]);
        $this->assertSame(['CERTIFICACIÓN CHIQUITA'], $certificationSheet[1]);
        $headings = $certificationSheet[3];
        $row = array_combine($headings, $certificationSheet[4]);
        $this->assertSame(43, $row['Semana']);
        $this->assertSame('17/10/2026 13:06', $row['F. retiro']);
        $this->assertSame(['MAERSK JALAN', '643N', '23/10/2026', 'MAERSK JALAN - 643N'], [$row['Nave'], $row['Viaje'], $row['ETA'], $row['Nave - viaje']]);
        $this->assertSame(['WXG6414877', 'WXG6414878'], [$row['Evaporadores cerrados · Cinta 1'], $row['Evaporadores cerrados · Cinta 2']]);
        $this->assertSame(['Reinspección OK', 'WXG6414877', 'WXG6415778'], [$row['Observación'], $row['Sellos rotos'], $row['Sellos nuevos']]);

        $after = array_combine($checkpointSheet[3], $checkpointSheet[4]);
        $this->assertSame(['WXG6414878', 'WXG6415778'], [$after['Evaporadores cerrados · Cinta 1'], $after['Evaporadores cerrados · Cinta 2']]);
        $this->assertSame(['Reinspección OK', 'Sin novedad'], [$after['Observación'], $after['Comentario']]);

        $this->assertSame(['Contenedor', 'Nave - viaje', 'Fecha', 'Cinta 1', 'Cinta 2'], $conditioningSheet[3]);
        $this->assertSame(['MCDU1104565', 'MAERSK JALAN - 643N', '17/10/2026 12:52', 'WXG6414877', 'WXG6414878'], $conditioningSheet[4]);
    }

    public function test_the_summary_counts_the_units_of_each_call_by_observation(): void
    {
        $jalan = VesselCall::factory()->create(['vessel_id' => Vessel::factory()->create(['name' => 'MAERSK JALAN'])->id, 'voyage' => '643N']);
        $checked = $this->certification('SILU0000001', '2026-10-16 18:00:00', $jalan);
        Checkpoint::factory()->closed()->create(['certification_id' => $checked->id]);
        $this->certification('TEMU0000002', '2026-10-17 11:00:00', $jalan);
        $this->certification('TEMU0000003', '2026-10-17 12:00:00', $jalan);

        $summary = $this->sheet((new GwfReportExport(self::FILTERS))->sheets(), SummarySheet::class);

        $this->assertSame([
            ['REPORTE GWF'],
            [],
            ['Nave - viaje', 'Observación', 'Contenedores'],
            ['MAERSK JALAN - 643N', 'Checkpoint OK', 1],
            ['', 'Sin checkpoint', 2],
            ['Total general', '', 3],
        ], $summary);
    }

    public function test_the_report_is_filtered_by_the_vessel_of_the_call(): void
    {
        $jalan = Vessel::factory()->create(['name' => 'MAERSK JALAN']);
        $other = Vessel::factory()->create(['name' => 'STAR TRADER']);
        $this->certification('SILU0000001', '2026-10-16 18:00:00', VesselCall::factory()->create(['vessel_id' => $jalan->id, 'voyage' => '643N']));
        $this->certification('TEMU0000002', '2026-10-17 11:00:00', VesselCall::factory()->create(['vessel_id' => $jalan->id, 'voyage' => '644N']));
        $this->certification('SILU0000003', '2026-10-18 17:00:00', VesselCall::factory()->create(['vessel_id' => $other->id, 'voyage' => '101S']));

        $rows = app(GwfReport::class)->rows([...self::FILTERS, 'vessel' => (string) $jalan->id]);

        $this->assertSame(['SILU0000001', 'TEMU0000002'], $rows->map(fn (array $row): string => $row['certification']->container)->all());
    }

    /**
     * Create a certification of Chiquita started at the given time of UTC, with its tapes in the section of the
     * evaporators.
     *
     * @param  list<string>  $tapes
     */
    private function certification(string $container, string $startedAt, ?VesselCall $call, array $tapes = []): Certification
    {
        $certification = Certification::factory()->create([
            'container' => $container,
            'shipping_line_id' => $this->chiquita->id,
            'vessel_call_id' => $call?->id,
            'started_at' => $startedAt,
        ]);

        $step = CertificationStep::factory()->create([
            'certification_id' => $certification->id,
            'certification_section_id' => $this->evaporators->id,
            'position' => 1,
        ]);

        foreach ($tapes as $serialNumber) {
            $step->devices()->attach($this->device($serialNumber)->id);
        }

        return $certification;
    }

    /**
     * Replace a tape of the certification in a reinspection, as H35 leaves it: the new one takes its place in the step.
     */
    private function replace(Certification $certification, string $removed, string $installed, Reinspection $reinspection): void
    {
        $step = $certification->steps()->sole();
        $removedDevice = SecurityDevice::query()->where('serial_number', $removed)->sole();
        $installedDevice = $this->device($installed);

        $step->devices()->detach($removedDevice->id);
        $step->devices()->attach($installedDevice->id);

        SecurityDeviceReplacement::factory()->create([
            'certification_id' => $certification->id,
            'certification_step_id' => $step->id,
            'removed_device_id' => $removedDevice->id,
            'installed_device_id' => $installedDevice->id,
            'reinspection_id' => $reinspection->id,
        ]);
    }

    private function device(string $serialNumber): SecurityDevice
    {
        return SecurityDevice::factory()->create([
            'serial_number' => $serialNumber,
            'security_device_lot_id' => SecurityDeviceLot::factory()->create(['security_device_type_id' => $this->tape->id])->id,
        ]);
    }

    /**
     * Get the cells of the sheet of the given class.
     *
     * @param  list<object>  $sheets
     * @param  class-string  $class
     * @return list<list<int|string>>
     */
    private function sheet(array $sheets, string $class): array
    {
        foreach ($sheets as $sheet) {
            if ($sheet instanceof $class && method_exists($sheet, 'array')) {
                return $sheet->array();
            }
        }

        $this->fail("No sheet {$class}.");
    }
}
