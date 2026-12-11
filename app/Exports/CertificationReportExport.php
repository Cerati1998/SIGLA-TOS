<?php

namespace App\Exports;

use App\Models\Certification;
use App\Services\Reports\CertificationReport;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * The Excel file of the report of certifications (H55, criterion 5): the same rows and filters as the preview, with
 * the booking and the client, and the start and the closing, in columns of their own.
 */
class CertificationReportExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping, WithStyles
{
    /**
     * @param  array<string, mixed>  $filters  the filters chosen in the preview
     * @param  int  $timeLimit  the minutes a certification should take at most
     */
    public function __construct(private array $filters, private int $timeLimit) {}

    /**
     * Get the assignments of the file.
     *
     * @return Builder<Certification>
     */
    public function query(): Builder
    {
        return app(CertificationReport::class)->filtered($this->filters);
    }

    /**
     * Get the titles of the columns.
     *
     * @return list<string>
     */
    public function headings(): array
    {
        return ['Contenedor', 'Estado', 'Línea naviera', 'Booking', 'Cliente', 'Kit', 'Inspector', 'Inicio', 'Cierre', 'Duración (min)', 'Plazo'];
    }

    /**
     * Get the cells of one assignment.
     *
     * @param  Certification  $row
     * @return list<int|string>
     */
    public function map(mixed $row): array
    {
        $timezone = config('app.display_timezone');
        $minutes = app(CertificationReport::class)->durationInMinutes($row);

        return [
            $row->container,
            $row->status()->label(),
            $row->shippingLine->name,
            $row->booking,
            $row->client ?? '',
            $row->kit->pouch_code,
            $row->certifier->name,
            $row->started_at->timezone($timezone)->format('d/m/Y H:i'),
            $row->closed_at?->timezone($timezone)->format('d/m/Y H:i') ?? '',
            $minutes ?? '',
            match (true) {
                $minutes === null => 'Sin cerrar',
                $minutes <= $this->timeLimit => 'Dentro del plazo',
                default => 'Fuera del plazo',
            },
        ];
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
