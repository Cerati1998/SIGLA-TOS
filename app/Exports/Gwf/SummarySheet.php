<?php

namespace App\Exports\Gwf;

use App\Services\Reports\GwfReport;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * The sheet Resumen of the GWF template (H59, criterion 6): how many containers each vessel call has by observation,
 * with the total of each call and the general total, as the pivot table of the file of the company.
 *
 * @phpstan-import-type GwfRow from GwfReport
 */
class SummarySheet implements FromArray, ShouldAutoSize, WithStyles, WithTitle
{
    /**
     * @param  Collection<int, GwfRow>  $rows
     */
    public function __construct(private Collection $rows) {}

    public function title(): string
    {
        return 'Resumen';
    }

    /**
     * Get the cells of the sheet: one line per call and observation, in the order of the file.
     *
     * @return list<list<int|string>>
     */
    public function array(): array
    {
        $cells = [['REPORTE GWF'], [], ['Nave - viaje', 'Observación', 'Contenedores']];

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
     * Put the title, the titles of the columns and the total in bold.
     *
     * @return array<int, array<string, array<string, bool|int>>>
     */
    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true, 'size' => 13]],
            3 => ['font' => ['bold' => true]],
            count($this->array()) => ['font' => ['bold' => true]],
        ];
    }
}
