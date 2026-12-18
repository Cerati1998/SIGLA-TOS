<?php

namespace Tests\Feature;

use App\Enums\Permission;
use App\Enums\SecurityDeviceStatus;
use App\Exports\SecurityDeviceStockExport;
use App\Livewire\Tables\SecurityDeviceAnnouncementsTable;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Provider;
use App\Models\SecurityDevice;
use App\Models\SecurityDeviceAnnouncement;
use App\Models\SecurityDeviceLot;
use App\Models\SecurityDeviceType;
use App\Models\ShippingLine;
use App\Models\User;
use App\Services\Reports\SecurityDeviceStockReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Tests\TestCase;

class SecurityDeviceStockReportTest extends TestCase
{
    use RefreshDatabase;

    private Branch $paita;

    private Branch $callao;

    private User $user;

    private ShippingLine $maersk;

    private SecurityDeviceType $bottleSeal;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-18 14:10:00');
        $company = Company::factory()->create(['business_name' => 'MACROMAR LOGISTICS', 'trade_name' => 'Macromar Logistics']);
        $this->paita = Branch::factory()->create(['company_id' => $company->id, 'name' => 'Depot Paita - Macromar']);
        $this->callao = Branch::factory()->create(['company_id' => $company->id, 'name' => 'Depot Callao']);
        $this->user = User::factory()->withPermissions(Permission::AnnouncementsView, Permission::AnnouncementsStockReport)->create(['branch_id' => $this->paita->id, 'name' => 'Bodeguero Uno']);
        $this->maersk = ShippingLine::factory()->create(['code' => 'MSK']);
        $this->bottleSeal = SecurityDeviceType::factory()->create(['name' => 'Sello botella']);

        $this->actingAs($this->user);
    }

    public function test_the_stock_counts_the_inactive_available_and_in_kit_devices_of_the_branch_by_shipping_line_and_type(): void
    {
        $tape = SecurityDeviceType::factory()->create(['name' => 'Cinta de inspección']);
        $hapag = ShippingLine::factory()->create(['code' => 'HLC']);
        $this->devices($this->paita, $this->maersk, $this->bottleSeal, [
            'MSK01' => SecurityDeviceStatus::Inactive,
            'MSK02' => SecurityDeviceStatus::Available,
            'MSK03' => SecurityDeviceStatus::Available,
            'MSK04' => SecurityDeviceStatus::InKit,
            'MSK05' => SecurityDeviceStatus::Used,
            'MSK06' => SecurityDeviceStatus::Dispatched,
            'MSK07' => SecurityDeviceStatus::Damaged,
            'MSK08' => SecurityDeviceStatus::Discarded,
        ]);
        $this->devices($this->paita, $this->maersk, $tape, ['CTA01' => SecurityDeviceStatus::InKit]);
        $this->devices($this->paita, $hapag, $this->bottleSeal, ['HLC01' => SecurityDeviceStatus::Available]);
        $this->devices($this->callao, $this->maersk, $this->bottleSeal, ['CAL01' => SecurityDeviceStatus::Available]);

        $spreadsheet = $this->spreadsheet();

        $this->assertSame([
            ['Naviera', 'Tipo de dispositivo', 'Inactivos', 'Disponibles', 'En un kit', 'Total'],
            ['HLC', 'Sello botella', '0', '1', '0', '1'],
            ['MSK', 'Cinta de inspección', '0', '0', '1', '1'],
            ['MSK', 'Sello botella', '1', '2', '1', '4'],
            ['Total general', null, '1', '3', '2', '6'],
        ], $spreadsheet->getSheetByNameOrThrow('Resumen')->rangeToArray('A6:F10'));
        $this->assertSame(
            [['HLC01', 'Disponible'], ['CTA01', 'En un kit'], ['MSK01', 'Inactivo'], ['MSK02', 'Disponible'], ['MSK03', 'Disponible'], ['MSK04', 'En un kit']],
            array_map(fn (array $row): array => [$row[0], $row[3]], $spreadsheet->getSheetByNameOrThrow('Detalle')->rangeToArray('B7:E12')),
        );
        $this->assertNull($spreadsheet->getSheetByNameOrThrow('Detalle')->getCell('B13')->getValue());
    }

    public function test_the_excel_file_has_the_look_of_the_gwf_template_and_the_branch_and_moment_of_the_cut(): void
    {
        $this->devices($this->paita, $this->maersk, $this->bottleSeal, ['MSK01' => SecurityDeviceStatus::Available]);

        $spreadsheet = $this->spreadsheet();

        foreach ($spreadsheet->getAllSheets() as $sheet) {
            $this->assertCount(1, $sheet->getDrawingCollection(), $sheet->getTitle());
            $this->assertFalse($sheet->getShowGridlines(), $sheet->getTitle());
            $this->assertSame('Aptos Narrow', $sheet->getStyle('A7')->getFont()->getName());
            $this->assertSame('002060', $sheet->getStyle('A6')->getFill()->getStartColor()->getRGB());
        }

        $detail = $spreadsheet->getSheetByNameOrThrow('Detalle');
        $this->assertSame('STOCK DE DISPOSITIVOS · DETALLE', $detail->getCell('D3')->getValue());
        $this->assertSame('Depot Paita - Macromar · 18/12/2026 09:10 · WK51', $detail->getCell('D4')->getValue());
        $this->assertSame('A6:I7', $detail->getAutoFilter()->getRange());
    }

    public function test_without_stock_the_files_say_so(): void
    {
        $this->devices($this->paita, $this->maersk, $this->bottleSeal, ['MSK01' => SecurityDeviceStatus::Used]);

        $spreadsheet = $this->spreadsheet();

        $this->assertSame('No hay dispositivos en stock en esta sucursal', $spreadsheet->getSheetByNameOrThrow('Resumen')->getCell('A7')->getValue());
        $this->assertSame('No hay dispositivos en stock en esta sucursal', $spreadsheet->getSheetByNameOrThrow('Detalle')->getCell('A7')->getValue());
        $this->get(route('intranet.security-device-announcements.stock-report.pdf'))->assertOk();
        $this->assertStringContainsString('No hay dispositivos en stock en esta sucursal.', $this->pdfHtml());
    }

    public function test_the_list_offers_the_report_that_downloads_the_stock_of_the_branch_of_the_session(): void
    {
        Excel::fake();
        $this->devices($this->callao, $this->maersk, $this->bottleSeal, ['CAL01' => SecurityDeviceStatus::Available]);
        $this->withSession(['company' => ['id' => $this->callao->company_id, 'name' => 'Macromar Logistics'], 'branch' => ['id' => $this->callao->id, 'name' => $this->callao->name]]);

        $this->get(route('intranet.security-device-announcements.index'))
            ->assertOk()
            ->assertSeeText('Reporte de stock');
        $this->get(route('intranet.security-device-announcements.stock-report.pdf'))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertDownload('existencias_Depot-Callao_2026-12-18_0910.pdf');
        $this->get(route('intranet.security-device-announcements.stock-report.excel'))->assertOk();

        Excel::assertDownloaded('stock_Depot-Callao_2026-12-18_0910.xlsx', fn (SecurityDeviceStockExport $export): bool => true);
        $this->assertStringContainsString('Depot Callao', $this->pdfHtml($this->callao));
    }

    public function test_the_pdf_shows_the_header_the_counts_and_the_signature_of_who_is_responsible(): void
    {
        $this->devices($this->paita, $this->maersk, $this->bottleSeal, ['MSK01' => SecurityDeviceStatus::Inactive, 'MSK02' => SecurityDeviceStatus::InKit]);

        $html = $this->pdfHtml();

        $this->assertStringContainsString('Existencias de inventario', $html);
        $this->assertStringContainsString('Macromar Logistics · Depot Paita - Macromar', $html);
        $this->assertStringContainsString('WK51', $html);
        $this->assertStringContainsString('18/12/2026 09:10', $html);
        $this->assertMatchesRegularExpression('/Sello botella<\/td>\s*<td>MSK<\/td>\s*<td class="derecha">1<\/td>\s*<td class="derecha">0<\/td>\s*<td class="derecha">1<\/td>\s*<td class="derecha">2<\/td>/', $html);
        $this->assertStringContainsString('Responsable:', $html);
        $this->assertStringContainsString('DNI:', $html);
    }

    public function test_the_list_shows_only_the_announcements_of_the_branch_of_the_session(): void
    {
        SecurityDeviceAnnouncement::factory()->create(['branch_id' => $this->paita->id, 'received_at' => '2026-12-17', 'dispatch_number' => 'T001-000111']);
        SecurityDeviceAnnouncement::factory()->create(['branch_id' => $this->callao->id, 'received_at' => '2026-12-17', 'dispatch_number' => 'T001-000222']);

        Livewire::test(SecurityDeviceAnnouncementsTable::class)
            ->assertSeeText('T001-000111')
            ->assertDontSeeText('T001-000222');
    }

    public function test_without_the_permission_the_report_is_neither_offered_nor_downloaded(): void
    {
        $this->actingAs(User::factory()->withPermissions(Permission::AnnouncementsView)->create(['branch_id' => $this->paita->id]));

        $this->get(route('intranet.security-device-announcements.index'))
            ->assertOk()
            ->assertDontSeeText('Reporte de stock');
        $this->get(route('intranet.security-device-announcements.stock-report.pdf'))->assertForbidden();
        $this->get(route('intranet.security-device-announcements.stock-report.excel'))->assertForbidden();
    }

    /**
     * Create, in an announcement of the branch, a lot of the type with one device per serial number and status.
     *
     * @param  array<string, SecurityDeviceStatus>  $statuses
     */
    private function devices(Branch $branch, ShippingLine $shippingLine, SecurityDeviceType $type, array $statuses): void
    {
        $announcement = SecurityDeviceAnnouncement::factory()->create([
            'branch_id' => $branch->id,
            'shipping_line_id' => $shippingLine->id,
            'provider_id' => Provider::factory()->create()->id,
        ]);
        $lot = SecurityDeviceLot::factory()->create(['security_device_announcement_id' => $announcement->id, 'security_device_type_id' => $type->id]);

        foreach ($statuses as $serialNumber => $status) {
            SecurityDevice::factory()->create(['security_device_lot_id' => $lot->id, 'serial_number' => $serialNumber, 'status' => $status]);
        }
    }

    /**
     * Build the Excel file of the stock of the branch of the user and open it.
     */
    private function spreadsheet(): Spreadsheet
    {
        $report = app(SecurityDeviceStockReport::class);
        $path = tempnam(sys_get_temp_dir(), 'stock');
        file_put_contents($path, Excel::raw(new SecurityDeviceStockExport($this->paita->id, $report->header($this->paita->id)), \Maatwebsite\Excel\Excel::XLSX));

        $spreadsheet = IOFactory::load($path);
        unlink($path);

        return $spreadsheet;
    }

    /**
     * Render the HTML of the PDF of the stock of the branch, Paita unless another one is given.
     */
    private function pdfHtml(?Branch $branch = null): string
    {
        $report = app(SecurityDeviceStockReport::class);
        $branchId = ($branch ?? $this->paita)->id;
        $rows = $report->summary($branchId);

        return view('pdf.security-devices.stock', [
            'header' => $report->header($branchId),
            'rows' => $rows,
            'totals' => $report->totals($rows),
            'generatedBy' => 'Bodeguero Uno',
        ])->render();
    }
}
