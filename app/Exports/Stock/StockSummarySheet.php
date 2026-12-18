<?php

namespace App\Exports\Stock;

use App\Exports\Gwf\GwfStyle;
use App\Services\Reports\SecurityDeviceStockReport;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * The sheet Resumen of the stock report (T143): one line per shipping line and type with its Inactive, Available and
 * in-a-kit devices and their total, and the general total in navy, as the sheet Resumen of the GWF template.
 *
 * @phpstan-import-type StockRow from SecurityDeviceStockReport
 * @phpstan-import-type StockTotals from SecurityDeviceStockReport
 * @phpstan-import-type StockHeader from SecurityDeviceStockReport
 */
class StockSummarySheet extends StockSheet
{
    /**
     * @param  StockHeader  $header
     * @param  Collection<int, StockRow>  $rows
     * @param  StockTotals  $totals
     */
    public function __construct(array $header, private Collection $rows, private array $totals)
    {
        parent::__construct($header);
    }

    public function title(): string
    {
        return 'Resumen';
    }

    protected function heading(): string
    {
        return 'STOCK DE DISPOSITIVOS';
    }

    protected function titleColumn(): int
    {
        return 3;
    }

    /**
     * @return array<string, int>
     */
    protected function columns(): array
    {
        return ['Naviera' => 10, 'Tipo de dispositivo' => 30, 'Inactivos' => 12, 'Disponibles' => 12, 'En un kit' => 12, 'Total' => 12];
    }

    /**
     * Get one line per shipping line and type, and the general total.
     *
     * @return list<list<int|string>>
     */
    protected function buildLines(): array
    {
        if ($this->rows->isEmpty()) {
            return [];
        }

        return [
            ...$this->rows->map(fn (array $row): array => [$row['shippingLine'], $row['type'], $row['inactive'], $row['available'], $row['inKit'], $row['total']])->all(),
            ['Total general', '', $this->totals['inactive'], $this->totals['available'], $this->totals['inKit'], $this->totals['total']],
        ];
    }

    /**
     * Align the types to the left and put the general total in navy.
     *
     * @return array<string, array<string, mixed>>
     */
    public function styles(Worksheet $sheet): array
    {
        $styles = parent::styles($sheet);

        if ($this->rows->isNotEmpty()) {
            $styles[sprintf('B%d:B%d', self::HEADING_ROW + 1, $this->lastRow())] = ['alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT]];
            $styles[$this->range($this->lastRow(), $this->lastRow())] = GwfStyle::heading(GwfStyle::NAVY);
        }

        return $styles;
    }

    /**
     * Let the general total take the cells of the shipping line and the type.
     */
    protected function afterSheet(Worksheet $sheet): void
    {
        if ($this->rows->isNotEmpty()) {
            $sheet->mergeCells(sprintf('A%d:B%d', $this->lastRow(), $this->lastRow()));
        }
    }
}
