<?php

namespace App\Exports\Gwf;

use App\Services\Reports\GwfReport;
use Illuminate\Support\Collection;

/**
 * The sheet CERTIFICACIÓN of the GWF template (H59): each unit with its request, its vessel call and every device the
 * certification left, before the reinspection of the checkpoint. As in the file of the company, the date of the
 * inspection has its title in yellow with red letters, and the devices the reinspection broke are highlighted.
 *
 * @phpstan-import-type GwfRow from GwfReport
 * @phpstan-import-type DeviceColumns from GwfReport
 */
class CertificationSheet extends GwfSheet
{
    /**
     * @param  Collection<int, GwfRow>  $rows
     * @param  DeviceColumns  $deviceColumns
     * @param  array{company: string, shippingLine: string}  $title
     */
    public function __construct(Collection $rows, private array $deviceColumns, array $title)
    {
        parent::__construct($rows, $title);
    }

    public function title(): string
    {
        return 'CERTIFICACIÓN';
    }

    protected function subject(): string
    {
        return 'CERTIFICACIÓN '.$this->title['shippingLine'];
    }

    protected function headings(): array
    {
        return [
            'Semana', 'F. retiro', 'Contenedor', 'Booking', 'Embarcador', 'Placa', 'Conductor', 'Nave', 'Viaje', 'ETA', 'Nave - viaje', 'F. inspección',
            ...array_values($this->deviceColumns),
            'Observación', 'Sellos rotos', 'Sellos nuevos', 'Funda', 'Inspector',
        ];
    }

    /**
     * The columns before the devices: from the week to the date of the inspection.
     */
    private const int FIRST_DEVICE_COLUMN = 12;

    /**
     * The date the unit left the depot and its shipper stay empty until H60 brings them (T140).
     */
    protected function cells(array $row, int $number): array
    {
        $certification = $row['certification'];
        $call = $certification->vesselCall;

        return [
            $call?->eta?->isoWeek() ?? '',
            '',
            $certification->container,
            $certification->booking,
            '',
            $certification->tractor->plate ?? '',
            $certification->driver->full_name ?? '',
            $call->vessel->name ?? '',
            $call->voyage ?? '',
            self::eta($certification),
            $row['group'],
            self::dateTime($certification->started_at),
            ...array_map(fn (string $key): string => $row['certified'][$key] ?? '', array_keys($this->deviceColumns)),
            $row['observation'],
            implode(' - ', $row['broken']),
            implode(' - ', $row['installed']),
            $certification->kit->pouch_code,
            $certification->certifier->name,
        ];
    }

    /**
     * The title of the date of the inspection goes in yellow with red letters, as in the file of the company.
     */
    protected function headingStyle(string $heading): array
    {
        return $heading === 'F. inspección' ? GwfStyle::heading(GwfStyle::YELLOW, GwfStyle::RED) : parent::headingStyle($heading);
    }

    /**
     * Highlight the devices the reinspection broke.
     */
    protected function highlightedColumns(array $row): array
    {
        return self::columnsOf($row['certified'], $this->deviceColumns, self::FIRST_DEVICE_COLUMN, $row['broken']);
    }
}
