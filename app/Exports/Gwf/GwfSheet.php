<?php

namespace App\Exports\Gwf;

use App\Models\Certification;
use App\Services\Reports\GwfReport;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * What the sheets of the GWF template (H59) share: a title of two lines, an empty line, the titles of the columns in
 * bold and one row per unit, with the dates in the time of Lima.
 *
 * @phpstan-import-type GwfRow from GwfReport
 */
abstract class GwfSheet implements FromArray, ShouldAutoSize, WithStyles, WithTitle
{
    /**
     * The row of the titles of the columns, after the title and an empty line.
     */
    protected const int HEADING_ROW = 4;

    /**
     * @param  Collection<int, GwfRow>  $rows
     * @param  array{company: string, shippingLine: string}  $title
     */
    public function __construct(protected Collection $rows, protected array $title) {}

    /**
     * Get the titles of the columns.
     *
     * @return list<string>
     */
    abstract protected function headings(): array;

    /**
     * Get the cells of one unit.
     *
     * @param  GwfRow  $row
     * @return list<int|string>
     */
    abstract protected function cells(array $row, int $number): array;

    /**
     * Get the second line of the title.
     */
    abstract protected function subject(): string;

    /**
     * Get the cells of the sheet.
     *
     * @return list<list<int|string>>
     */
    public function array(): array
    {
        $cells = [
            ['REPORTE SEMANAL - '.mb_strtoupper($this->title['company'])],
            [$this->subject()],
            [],
            $this->headings(),
        ];

        foreach ($this->rows->values() as $index => $row) {
            $cells[] = $this->cells($row, $index + 1);
        }

        return $cells;
    }

    /**
     * Put the title and the titles of the columns in bold.
     *
     * @return array<int, array<string, array<string, bool|int>>>
     */
    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true, 'size' => 13]],
            2 => ['font' => ['bold' => true]],
            self::HEADING_ROW => ['font' => ['bold' => true]],
        ];
    }

    /**
     * Write a date and time of the database in the time of Lima.
     */
    protected static function dateTime(?CarbonInterface $value, string $format = 'd/m/Y H:i'): string
    {
        return $value?->timezone(config('app.display_timezone'))->format($format) ?? '';
    }

    /**
     * Get the ETA of the call of a unit.
     */
    protected static function eta(Certification $certification): string
    {
        return $certification->vesselCall?->eta?->format('d/m/Y') ?? '';
    }
}
