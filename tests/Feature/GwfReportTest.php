<?php

namespace Tests\Feature;

use App\Enums\Permission;
use App\Enums\SecurityDeviceKind;
use App\Exports\Gwf\CertificationSheet;
use App\Exports\Gwf\CheckpointSheet;
use App\Exports\Gwf\ConditioningSheet;
use App\Exports\Gwf\SummarySheet;
use App\Exports\GwfReportExport;
use App\Livewire\Tables\CertificationReportTable;
use App\Models\Certification;
use App\Models\Checkpoint;
use App\Models\Company;
use App\Models\Reinspection;
use App\Models\SecurityDevice;
use App\Models\SecurityDeviceLot;
use App\Models\SecurityDeviceReplacement;
use App\Models\SecurityDeviceType;
use App\Models\ShippingLine;
use App\Models\ShippingReportSection;
use App\Models\User;
use App\Models\Vessel;
use App\Models\VesselCall;
use App\Services\Reports\GwfReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Tests\TestCase;

class GwfReportTest extends TestCase
{
    use RefreshDatabase;

    private const array FILTERS = ['from' => '2026-10-16', 'until' => '2026-10-22'];

    private ShippingLine $chiquita;

    private SecurityDeviceType $tape;

    private SecurityDeviceType $bottleSeal;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-10-23 15:00:00');
        Company::factory()->create(['business_name' => 'Macromar Logistics SAC']);
        $this->chiquita = ShippingLine::factory()->create(['code' => 'CHQT', 'name' => 'Chiquita']);
        $this->tape = SecurityDeviceType::factory()->create(['name' => 'Cinta de inspección', 'kind' => SecurityDeviceKind::Tape]);
        $this->bottleSeal = SecurityDeviceType::factory()->create(['name' => 'Sello botella', 'kind' => SecurityDeviceKind::Seal]);
        $containerSeal = SecurityDeviceType::factory()->create(['name' => 'Precinto de naviera', 'kind' => SecurityDeviceKind::ContainerSeal]);

        foreach ([
            'Damper1 Superior' => $this->tape, 'Damper1 Inferior' => $this->tape, 'Damper2 Superior' => $this->tape,
            'SELLO DE NAVIERA (CBP)' => $containerSeal,
            'Precinto Vacio candado' => $this->bottleSeal, 'Precinto Retorno Full Candado' => $this->bottleSeal,
        ] as $name => $type) {
            ShippingReportSection::factory()->create(['name' => $name, 'security_device_type_id' => $type->id]);
        }

        ShippingReportSection::factory()->trashed()->create(['name' => 'Precinto Aduana', 'security_device_type_id' => $this->bottleSeal->id]);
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

    public function test_each_active_section_of_the_report_takes_its_device_from_the_kit_by_serial_number(): void
    {
        $jalan = VesselCall::factory()->create(['vessel_id' => Vessel::factory()->create(['name' => 'MAERSK JALAN'])->id, 'voyage' => '643N', 'eta' => '2026-10-23']);
        $certification = $this->certification('MCDU1104565', '2026-10-17 17:52:00', $jalan, [
            $this->tape->id => ['WXG6414878', 'WXG6414877'],
            $this->bottleSeal->id => ['CSP3733113B', 'CSP3733112B', 'CSP3733114B'],
        ]);
        $certification->kit->update(['pouch_code' => 'SPJU019289']);
        $checkpoint = Checkpoint::factory()->closed()->create(['certification_id' => $certification->id, 'observations' => 'Sin novedad']);
        $reinspection = Reinspection::factory()->create(['checkpoint_id' => $checkpoint->id, 'closed_at' => now()]);
        $this->replace($certification, 'WXG6414877', 'WXG6415778', $reinspection);

        $sheets = (new GwfReportExport(self::FILTERS))->sheets();
        $certificationSheet = $this->sheet($sheets, CertificationSheet::class);
        $checkpointSheet = $this->sheet($sheets, CheckpointSheet::class);
        $conditioningSheet = $this->sheet($sheets, ConditioningSheet::class);

        $this->assertSame(['', '', '', 'REPORTE SEMANAL - MACROMAR LOGISTICS SAC
CERTIFICACIÓN CHIQUITA'], $certificationSheet[2]);
        $this->assertNotContains('Precinto Aduana', $certificationSheet[4]);
        $row = array_combine($certificationSheet[4], $certificationSheet[5]);
        $this->assertSame(43, $row['Semana']);
        $this->assertSame(['', ''], [$row['F. retiro'], $row['Embarcador']]);
        $this->assertSame(['MAERSK JALAN', '643N', '23/10/2026', 'MAERSK JALAN - 643N'], [$row['Nave'], $row['Viaje'], $row['ETA'], $row['Nave - viaje']]);
        $this->assertSame(['WXG6414877', 'WXG6414878', ''], [$row['Damper1 Superior'], $row['Damper1 Inferior'], $row['Damper2 Superior']]);
        $this->assertSame(['', 'CSP3733112B', 'CSP3733113B'], [$row['SELLO DE NAVIERA (CBP)'], $row['Precinto Vacio candado'], $row['Precinto Retorno Full Candado']]);
        $this->assertSame(['Reinspección OK', 'WXG6414877', 'WXG6415778', 'SPJU019289'], [$row['Observación'], $row['Sellos rotos'], $row['Sellos nuevos'], $row['Funda']]);

        $after = array_combine($checkpointSheet[4], $checkpointSheet[5]);
        $this->assertSame(['WXG6414878', 'WXG6415778'], [$after['Damper1 Superior'], $after['Damper1 Inferior']]);
        $this->assertSame(['Reinspección OK', 'Sin novedad'], [$after['Observación'], $after['Comentario']]);

        $this->assertStringStartsWith('PK', Excel::raw(new GwfReportExport(self::FILTERS), \Maatwebsite\Excel\Excel::XLSX));

        $this->assertSame(['Contenedor', 'Nave - viaje', 'Fecha', 'CINTA1', 'CINTA2', 'CINTA3'], $conditioningSheet[4]);
        $this->assertSame(['MCDU1104565', 'MAERSK JALAN - 643N', '17/10/2026 12:52', 'WXG6414877', 'WXG6414878', ''], $conditioningSheet[5]);
    }

    public function test_the_file_has_the_logo_the_colors_and_the_highlights_of_the_file_of_the_company(): void
    {
        $jalan = VesselCall::factory()->create(['vessel_id' => Vessel::factory()->create(['name' => 'MAERSK JALAN'])->id, 'voyage' => '643N']);
        $certification = $this->certification('MCDU1104565', '2026-10-17 17:52:00', $jalan, [$this->tape->id => ['WXG6414877', 'WXG6414878']]);
        $checkpoint = Checkpoint::factory()->closed()->create(['certification_id' => $certification->id]);
        $this->replace($certification, 'WXG6414877', 'WXG6415778', Reinspection::factory()->create(['checkpoint_id' => $checkpoint->id, 'closed_at' => now()]));
        $path = tempnam(sys_get_temp_dir(), 'gwf');
        file_put_contents($path, Excel::raw(new GwfReportExport(self::FILTERS), \Maatwebsite\Excel\Excel::XLSX));

        $spreadsheet = IOFactory::load($path);
        unlink($path);

        foreach ($spreadsheet->getAllSheets() as $sheet) {
            $this->assertCount(1, $sheet->getDrawingCollection(), $sheet->getTitle());
            $this->assertFalse($sheet->getShowGridlines(), $sheet->getTitle());
        }

        $certificationSheet = $spreadsheet->getSheetByNameOrThrow('CERTIFICACIÓN');
        $this->assertSame('Aptos Narrow', $certificationSheet->getStyle('C6')->getFont()->getName());
        $this->assertContains('D3:H3', $certificationSheet->getMergeCells());
        $this->assertSame('D6', $certificationSheet->getFreezePane());
        $this->assertSame(['Contenedor', '156082', 'FFFFFF'], $this->heading($certificationSheet, 'C5'));
        $this->assertSame(['F. inspección', 'FFFF00', 'FF0000'], $this->heading($certificationSheet, 'L5'));
        $this->assertSame(['WXG6414877', 'FFFF00'], [$certificationSheet->getCell('M6')->getValue(), $certificationSheet->getStyle('M6')->getFill()->getStartColor()->getRGB()]);
        $this->assertSame(Fill::FILL_NONE, $certificationSheet->getStyle('N6')->getFill()->getFillType());

        $checkpointSheet = $spreadsheet->getSheetByNameOrThrow('CHECK POINT');
        $this->assertSame(['Contenedor', '00B0F0', '000000'], $this->heading($checkpointSheet, 'C5'));
        $this->assertSame(['F. checkpoint', 'AF5525', 'FFFFFF'], $this->heading($checkpointSheet, 'E5'));
        $this->assertSame(['Damper1 Superior', 'A02B93', 'FFFFFF'], $this->heading($checkpointSheet, 'H5'));
        $this->assertSame(['WXG6415778', 'FFFF00'], [$checkpointSheet->getCell('I6')->getValue(), $checkpointSheet->getStyle('I6')->getFill()->getStartColor()->getRGB()]);

        $summarySheet = $spreadsheet->getSheetByNameOrThrow('Resumen');
        $this->assertSame(['Nave - viaje', '002060', 'FFFFFF'], $this->heading($summarySheet, 'A6'));
        $this->assertSame(['Total general', '002060', 'FFFFFF'], $this->heading($summarySheet, 'A8'));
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
            [''],
            [''],
            ['', 'REPORTE GWF'],
            [''],
            [''],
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

    public function test_the_gwf_file_is_downloaded_from_the_report_with_its_filters_and_its_name(): void
    {
        Excel::fake();
        $this->actingAs(User::factory()->withPermissions(Permission::ReportsCertificationsView)->create());
        $jalan = Vessel::factory()->create(['name' => 'MAERSK JALAN']);
        $this->certification('SILU0000001', '2026-10-16 18:00:00', VesselCall::factory()->create(['vessel_id' => $jalan->id, 'voyage' => '643N']));
        $this->certification('SILU0000002', '2026-10-17 18:00:00', null);

        Livewire::test(CertificationReportTable::class)
            ->set('filterComponents.from', self::FILTERS['from'])
            ->set('filterComponents.until', self::FILTERS['until'])
            ->assertSeeText('MAERSK JALAN')
            ->set('filterComponents.vessel', (string) $jalan->id)
            ->assertSeeText('SILU0000001')
            ->assertDontSeeText('SILU0000002')
            ->call('exportGwf');

        Excel::assertDownloaded('reporte-gwf_MAERSK-JALAN_643N_2026-10-16_2026-10-22.xlsx', fn (GwfReportExport $export): bool => true);
        $this->assertSame('reporte-gwf_2026-10-16_2026-10-22.xlsx', GwfReportExport::fileName(self::FILTERS));
    }

    /**
     * Create a certification of Chiquita started at the given time of UTC, with the given devices in its kit, by type.
     *
     * @param  array<int, list<string>>  $devices
     */
    private function certification(string $container, string $startedAt, ?VesselCall $call, array $devices = []): Certification
    {
        $certification = Certification::factory()->create([
            'container' => $container,
            'shipping_line_id' => $this->chiquita->id,
            'vessel_call_id' => $call?->id,
            'started_at' => $startedAt,
        ]);

        foreach ($devices as $typeId => $serialNumbers) {
            foreach ($serialNumbers as $serialNumber) {
                $certification->kit->devices()->attach($this->device($serialNumber, $typeId)->id);
            }
        }

        return $certification;
    }

    /**
     * Replace a tape of the certification in a reinspection, as H35 leaves it: the new one takes its place in the kit.
     */
    private function replace(Certification $certification, string $removed, string $installed, Reinspection $reinspection): void
    {
        $removedDevice = SecurityDevice::query()->where('serial_number', $removed)->sole();
        $installedDevice = $this->device($installed, $this->tape->id);

        DB::table('kit_security_device')
            ->where('kit_id', $certification->kit_id)
            ->where('security_device_id', $removedDevice->id)
            ->update(['security_device_id' => $installedDevice->id]);

        SecurityDeviceReplacement::factory()->create([
            'certification_id' => $certification->id,
            'removed_device_id' => $removedDevice->id,
            'installed_device_id' => $installedDevice->id,
            'reinspection_id' => $reinspection->id,
        ]);
    }

    private function device(string $serialNumber, int $typeId): SecurityDevice
    {
        return SecurityDevice::factory()->create([
            'serial_number' => $serialNumber,
            'security_device_lot_id' => SecurityDeviceLot::factory()->create(['security_device_type_id' => $typeId])->id,
        ]);
    }

    /**
     * Get the text, the fill and the color of the letters of the title of a column.
     *
     * @return array{string, string, string}
     */
    private function heading(Worksheet $sheet, string $coordinate): array
    {
        $style = $sheet->getStyle($coordinate);

        return [(string) $sheet->getCell($coordinate)->getValue(), $style->getFill()->getStartColor()->getRGB(), $style->getFont()->getColor()->getRGB()];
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
