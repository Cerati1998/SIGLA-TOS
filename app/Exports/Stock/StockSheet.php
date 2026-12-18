<?php

namespace App\Exports\Stock;

use App\Exports\Gwf\GwfStyle;
use App\Services\Reports\SecurityDeviceStockReport;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithDrawings;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithFreezePane;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * What the sheets of the stock report (T143) share, with the look of the GWF template (H59): the logo at the top left,
 * the title and the branch beside it, the titles of the columns in navy on row 6 and the cells with black borders.
 * A count of zero is written as 0, not left empty.
 *
 * @phpstan-import-type StockHeader from SecurityDeviceStockReport
 */
abstract class StockSheet implements FromArray, WithColumnWidths, WithDrawings, WithEvents, WithFreezePane, WithStrictNullComparison, WithStyles, WithTitle
{
    /**
     * The row of the title, beside the logo.
     */
    protected const int TITLE_ROW = 3;

    /**
     * The row of the titles of the columns.
     */
    protected const int HEADING_ROW = 6;

    /**
     * The text of the line that replaces the rows when the branch has no stock.
     */
    public const string EMPTY_TEXT = 'No hay dispositivos en stock en esta sucursal';

    /**
     * The lines below the titles of the columns, built once.
     *
     * @var list<list<int|string>>|null
     */
    private ?array $builtLines = null;

    /**
     * @param  StockHeader  $header
     */
    public function __construct(protected array $header) {}

    /**
     * Get the title of the sheet, on row 3.
     */
    abstract protected function heading(): string;

    /**
     * Get the column where the title starts, right of the logo.
     */
    abstract protected function titleColumn(): int;

    /**
     * Get the titles of the columns and their widths, in order.
     *
     * @return array<string, int>
     */
    abstract protected function columns(): array;

    /**
     * Build the lines below the titles of the columns.
     *
     * @return list<list<int|string>>
     */
    abstract protected function buildLines(): array;

    /**
     * Get the lines below the titles of the columns, built only once.
     *
     * @return list<list<int|string>>
     */
    protected function lines(): array
    {
        return $this->builtLines ??= $this->buildLines();
    }

    /**
     * Get the cells of the sheet: room for the logo, the title, the branch and the cut, the titles of the columns and
     * the lines, or the line that says there is no stock. An empty line holds an empty cell: Laravel Excel leaves out
     * a line with no cells.
     *
     * @return list<list<int|string>>
     */
    public function array(): array
    {
        $padding = array_fill(0, $this->titleColumn() - 1, '');
        $lines = $this->lines();

        return [
            [''],
            [''],
            [...$padding, $this->heading()],
            [...$padding, sprintf('%s · %s · %s', $this->header['branch'], $this->header['cutAt']->format('d/m/Y H:i'), $this->header['week'])],
            [''],
            array_keys($this->columns()),
            ...($lines === [] ? [[self::EMPTY_TEXT]] : $lines),
        ];
    }

    /**
     * Get the logo of the company, as in the GWF template.
     */
    public function drawings(): Drawing
    {
        return GwfStyle::logo();
    }

    /**
     * @return array<string, int>
     */
    public function columnWidths(): array
    {
        $widths = [];

        foreach (array_values($this->columns()) as $index => $width) {
            $widths[Coordinate::stringFromColumnIndex($index + 1)] = $width;
        }

        return $widths;
    }

    /**
     * Keep the title and the titles of the columns in view.
     */
    public function freezePane(): string
    {
        return 'A'.(self::HEADING_ROW + 1);
    }

    /**
     * Style the title, the titles of the columns in navy and the lines with black borders.
     *
     * @return array<string, array<string, mixed>>
     */
    public function styles(Worksheet $sheet): array
    {
        return [
            $this->titleRange(self::TITLE_ROW) => GwfStyle::title(18),
            $this->titleRange(self::TITLE_ROW + 1) => ['alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]],
            $this->range(self::HEADING_ROW, self::HEADING_ROW) => GwfStyle::heading(GwfStyle::NAVY),
            $this->range(self::HEADING_ROW + 1, $this->lastRow()) => GwfStyle::body(),
        ];
    }

    /**
     * Merge the title, the line of the branch and the empty line, give room to the title and hide the grid.
     *
     * @return array<class-string, callable>
     */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $sheet = $event->getSheet()->getDelegate();
                $sheet->mergeCells($this->titleRange(self::TITLE_ROW));
                $sheet->mergeCells($this->titleRange(self::TITLE_ROW + 1));

                if ($this->lines() === []) {
                    $sheet->mergeCells($this->range(self::HEADING_ROW + 1, self::HEADING_ROW + 1));
                }

                $sheet->getRowDimension(self::TITLE_ROW)->setRowHeight(28.8);
                $sheet->setShowGridlines(false);
                $this->afterSheet($sheet);
            },
        ];
    }

    /**
     * Let a sheet add its own touches once it is written.
     */
    protected function afterSheet(Worksheet $sheet): void {}

    /**
     * Get the last row with content.
     */
    protected function lastRow(): int
    {
        return self::HEADING_ROW + max(1, count($this->lines()));
    }

    /**
     * Get the range of the given rows across every column.
     */
    protected function range(int $fromRow, int $toRow): string
    {
        return sprintf('A%d:%s%d', $fromRow, $this->lastColumn(), $toRow);
    }

    /**
     * Get the letter of the last column.
     */
    protected function lastColumn(): string
    {
        return Coordinate::stringFromColumnIndex(count($this->columns()));
    }

    /**
     * Get the cells of the title on a row, from the title column to the last one.
     */
    private function titleRange(int $row): string
    {
        return sprintf('%s%d:%s%d', Coordinate::stringFromColumnIndex($this->titleColumn()), $row, $this->lastColumn(), $row);
    }
}
