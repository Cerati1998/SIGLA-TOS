<?php

namespace App\Exports\Gwf;

use App\Services\Reports\GwfReport;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithDrawings;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * The sheet Resumen of the GWF template (H59, criterion 6): how many containers each vessel call has by observation,
 * with the total of each call and the general total, as the pivot table of the file of the company, with its look:
 * the logo, the big title beside it, and the titles and the total in navy.
 *
 * @phpstan-import-type GwfRow from GwfReport
 */
class SummarySheet implements FromArray, WithColumnWidths, WithDrawings, WithEvents, WithStyles, WithTitle
{
    /**
     * The row of the title, beside the logo.
     */
    private const int TITLE_ROW = 3;

    /**
     * The row of the titles of the columns.
     */
    private const int HEADING_ROW = 6;

    /**
     * @param  Collection<int, GwfRow>  $rows
     */
    public function __construct(private Collection $rows) {}

    public function title(): string
    {
        return 'Resumen';
    }

    /**
     * Get the cells of the sheet: room for the logo, the title, the titles of the columns, one line per call and
     * observation, in the order of the file, and the total. An empty line holds an empty cell: Laravel Excel leaves out
     * a line with no cells.
     *
     * @return list<list<int|string>>
     */
    public function array(): array
    {
        $cells = [[''], [''], ['', 'REPORTE GWF'], [''], [''], ['Nave - viaje', 'Observación', 'Contenedores']];

        foreach ($this->rows->groupBy('group') as $group => $ofGroup) {
            $first = true;

            foreach ($ofGroup->countBy('observation') as $observation => $count) {
                $cells[] = [$first ? (string) $group : '', (string) $observation, $count];
                $first = false;
            }
        }

        $cells[] = ['Total general', '', $this->rows->count()];

        return $cells;
    }

    /**
     * Get the logo of the company.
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
        return ['A' => 40, 'B' => 35, 'C' => 16];
    }

    /**
     * Style the title, the titles of the columns and the total in navy, and the lines with borders.
     *
     * @return array<string, array<string, mixed>>
     */
    public function styles(Worksheet $sheet): array
    {
        $totalRow = count($this->array());

        return [
            'B'.self::TITLE_ROW => GwfStyle::title(22),
            sprintf('A%d:C%d', self::HEADING_ROW, self::HEADING_ROW) => GwfStyle::heading(GwfStyle::NAVY),
            sprintf('A%d:C%d', self::HEADING_ROW + 1, $totalRow) => GwfStyle::body(),
            sprintf('A%d:B%d', self::HEADING_ROW + 1, $totalRow) => ['alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT]],
            sprintf('A%d:C%d', $totalRow, $totalRow) => GwfStyle::heading(GwfStyle::NAVY),
        ];
    }

    /**
     * Give room to the title and hide the grid.
     *
     * @return array<class-string, callable>
     */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $sheet = $event->getSheet()->getDelegate();
                $sheet->getRowDimension(self::TITLE_ROW)->setRowHeight(28.8);
                $sheet->setShowGridlines(false);
            },
        ];
    }
}
