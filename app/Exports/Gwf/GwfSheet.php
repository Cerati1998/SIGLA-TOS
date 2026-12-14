<?php

namespace App\Exports\Gwf;

use App\Models\Certification;
use App\Services\Reports\GwfReport;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithDrawings;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithFreezePane;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * What the sheets of the GWF template (H59) share, with the look of the file of the company: the logo at the top
 * left, the title of two lines beside it, the titles of the columns in color and one row per unit with borders, with
 * the dates in the time of Lima. The rows above the units and the columns up to the container stay fixed.
 *
 * @phpstan-import-type GwfRow from GwfReport
 */
abstract class GwfSheet implements FromArray, WithColumnWidths, WithDrawings, WithEvents, WithFreezePane, WithStyles, WithTitle
{
    /**
     * The row of the title, beside the logo.
     */
    protected const int TITLE_ROW = 3;

    /**
     * The column where the title starts, after the logo, and how many columns it takes.
     */
    protected const int TITLE_COLUMN = 4;

    protected const int TITLE_WIDTH = 5;

    /**
     * The row of the titles of the columns, after the title and an empty line.
     */
    protected const int HEADING_ROW = 5;

    /**
     * The width of a column whose title is not in WIDTHS, as the one of a device.
     */
    private const int DEFAULT_WIDTH = 13;

    /**
     * The width of each column by its title, as the file of the company has them.
     *
     * @var array<string, int>
     */
    private const array WIDTHS = [
        'N°' => 6, 'Semana' => 8, 'F. retiro' => 12, 'Contenedor' => 14, 'Booking' => 13, 'Embarcador' => 30,
        'Placa' => 10, 'Conductor' => 32, 'Nave' => 18, 'Viaje' => 9, 'ETA' => 11, 'Nave - viaje' => 26,
        'F. inspección' => 16, 'Fecha' => 16, 'F. checkpoint' => 12, 'Hora inicio checkpoint' => 11,
        'Hora final checkpoint' => 11, 'Observación' => 30, 'Sellos rotos' => 26, 'Sellos nuevos' => 26, 'Funda' => 13,
        'Inspector' => 22, 'Comentario' => 40,
    ];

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
     * Get the cells of the sheet: two empty lines for the logo, the title, an empty line, the titles of the columns and
     * one row per unit. An empty line holds an empty cell: Laravel Excel leaves out a line with no cells.
     *
     * @return list<list<int|string>>
     */
    public function array(): array
    {
        $cells = [
            [''],
            [''],
            [...array_fill(0, self::TITLE_COLUMN - 1, ''), 'REPORTE SEMANAL - '.mb_strtoupper($this->title['company'])."\n".$this->subject()],
            [''],
            $this->headings(),
        ];

        foreach ($this->rows->values() as $index => $row) {
            $cells[] = $this->cells($row, $index + 1);
        }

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
     * Get the width of each column by its title.
     *
     * @return array<string, int>
     */
    public function columnWidths(): array
    {
        $widths = [];

        foreach ($this->headings() as $index => $heading) {
            $widths[Coordinate::stringFromColumnIndex($index + 1)] = self::WIDTHS[$heading] ?? self::DEFAULT_WIDTH;
        }

        return $widths;
    }

    /**
     * Keep the title, the titles of the columns and the columns up to the container in view.
     */
    public function freezePane(): string
    {
        $container = array_search('Contenedor', $this->headings(), true);

        return Coordinate::stringFromColumnIndex(($container === false ? 0 : $container) + 2).(self::HEADING_ROW + 1);
    }

    /**
     * Style the title, the titles of the columns with their color, the cells of the units and the highlighted ones.
     *
     * @return array<string, array<string, mixed>>
     */
    public function styles(Worksheet $sheet): array
    {
        $headings = $this->headings();
        $lastColumn = Coordinate::stringFromColumnIndex(count($headings));
        $styles = [$this->titleRange() => GwfStyle::title()];

        foreach ($headings as $index => $heading) {
            $styles[Coordinate::stringFromColumnIndex($index + 1).self::HEADING_ROW] = $this->headingStyle($heading);
        }

        if ($this->rows->isEmpty()) {
            return $styles;
        }

        $styles[sprintf('A%d:%s%d', self::HEADING_ROW + 1, $lastColumn, self::HEADING_ROW + $this->rows->count())] = GwfStyle::body();

        foreach ($this->rows->values() as $index => $row) {
            foreach ($this->highlightedColumns($row) as $column) {
                $styles[Coordinate::stringFromColumnIndex($column + 1).(self::HEADING_ROW + 1 + $index)] = GwfStyle::highlight();
            }
        }

        return $styles;
    }

    /**
     * Merge the cells of the title, give room to the title and to the titles of the columns, and hide the grid.
     *
     * @return array<class-string, callable>
     */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $sheet = $event->getSheet()->getDelegate();
                $sheet->mergeCells($this->titleRange());
                $sheet->getRowDimension(self::TITLE_ROW)->setRowHeight(43.2);
                $sheet->getRowDimension(self::HEADING_ROW)->setRowHeight(47.25);
                $sheet->setShowGridlines(false);
            },
        ];
    }

    /**
     * Get the style of the title of a column; blue with white letters unless a sheet gives another one.
     *
     * @return array<string, mixed>
     */
    protected function headingStyle(string $heading): array
    {
        return GwfStyle::heading(GwfStyle::BLUE);
    }

    /**
     * Get the columns to highlight in yellow in the row of a unit, counted from zero; none unless a sheet says so.
     *
     * @param  GwfRow  $row
     * @return list<int>
     */
    protected function highlightedColumns(array $row): array
    {
        return [];
    }

    /**
     * Get the columns of the devices of a row whose serial number is one of the given ones, counted from zero.
     *
     * @param  array<string, string>  $devices  The serial number of each section, by the key of its column.
     * @param  array<string, string>  $deviceColumns  The name of each section, by the key of its column.
     * @param  list<string>  $serialNumbers
     * @return list<int>
     */
    protected static function columnsOf(array $devices, array $deviceColumns, int $firstColumn, array $serialNumbers): array
    {
        $columns = [];

        foreach (array_keys($deviceColumns) as $position => $key) {
            if (in_array($devices[$key] ?? null, $serialNumbers, true)) {
                $columns[] = $firstColumn + $position;
            }
        }

        return $columns;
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

    /**
     * Get the cells of the title, beside the logo.
     */
    private function titleRange(): string
    {
        return sprintf(
            '%s%d:%s%d',
            Coordinate::stringFromColumnIndex(self::TITLE_COLUMN),
            self::TITLE_ROW,
            Coordinate::stringFromColumnIndex(self::TITLE_COLUMN + self::TITLE_WIDTH - 1),
            self::TITLE_ROW,
        );
    }
}
