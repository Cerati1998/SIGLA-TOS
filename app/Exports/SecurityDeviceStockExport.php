<?php

namespace App\Exports;

use App\Exports\Gwf\GwfStyle;
use App\Exports\Stock\StockDetailSheet;
use App\Exports\Stock\StockSummarySheet;
use App\Services\Reports\SecurityDeviceStockReport;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithDefaultStyles;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use PhpOffice\PhpSpreadsheet\Style\Style;

/**
 * The Excel file of the stock report (T143): the summary by shipping line and type and each device in stock of the
 * branch, in two sheets, with the font of the GWF template.
 *
 * @phpstan-import-type StockHeader from SecurityDeviceStockReport
 */
class SecurityDeviceStockExport implements Export, WithDefaultStyles, WithMultipleSheets
{
    /**
     * @param  StockHeader  $header
     */
    public function __construct(private int $branchId, private array $header) {}

    /**
     * @return list<object>
     */
    public function sheets(): array
    {
        $report = app(SecurityDeviceStockReport::class);
        $rows = $report->summary($this->branchId);

        return [
            new StockSummarySheet($this->header, $rows, $report->totals($rows)),
            new StockDetailSheet($this->header, $report->devices($this->branchId)),
        ];
    }

    /**
     * Write every sheet in the font of the GWF template.
     *
     * @return array<string, array<string, int|string>>
     */
    public function defaultStyles(Style $defaultStyle): array
    {
        return ['font' => ['name' => GwfStyle::FONT, 'size' => 10]];
    }
}
