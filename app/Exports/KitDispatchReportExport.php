<?php

namespace App\Exports;

use App\Services\Reports\KitDispatchReport;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * The Excel file of the report of kit dispatches (H56, criterion 4): one row per kit, with the same filters as the
 * preview.
 */
class KitDispatchReportExport implements FromCollection, ShouldAutoSize, WithHeadings, WithStyles
{
    /**
     * @param  array<string, mixed>  $filters  the filters chosen in the preview
     */
    public function __construct(private array $filters) {}

    /**
     * Get the rows of the file, one per kit.
     *
     * @return Collection<int, list<string>>
     */
    public function collection(): Collection
    {
        return app(KitDispatchReport::class)->rows($this->filters);
    }

    /**
     * Get the titles of the columns.
     *
     * @return list<string>
     */
    public function headings(): array
    {
        return ['Despacho', 'Fecha', 'Trabajador que recibe', 'Despachó', 'Kit', 'Tipo de kit', 'Línea naviera', 'Candado GPS', 'Contenedor certificado'];
    }

    /**
     * Put the titles of the columns in bold.
     *
     * @return array<int, array<string, array<string, bool>>>
     */
    public function styles(Worksheet $sheet): array
    {
        return [1 => ['font' => ['bold' => true]]];
    }
}
