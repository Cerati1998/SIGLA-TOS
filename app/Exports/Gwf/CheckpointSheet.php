<?php

namespace App\Exports\Gwf;

use App\Services\Reports\GwfReport;
use Illuminate\Support\Collection;

/**
 * The sheet CHECK POINT of the GWF template (H59): each unit with the date and the hours of its checkpoint and the
 * devices it carries after the reinspection.
 *
 * @phpstan-import-type GwfRow from GwfReport
 * @phpstan-import-type DeviceColumns from GwfReport
 */
class CheckpointSheet extends GwfSheet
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
        return 'CHECK POINT';
    }

    protected function subject(): string
    {
        return 'CHECK POINT';
    }

    protected function headings(): array
    {
        return [
            'N°', 'F. retiro', 'Contenedor', 'Nave - viaje', 'F. checkpoint', 'Hora inicio checkpoint', 'Hora final checkpoint',
            ...array_values($this->deviceColumns),
            'Observación', 'Comentario',
        ];
    }

    /**
     * The date the unit left the depot stays empty until H60 brings it (T140).
     */
    protected function cells(array $row, int $number): array
    {
        $certification = $row['certification'];
        $checkpoint = $certification->checkpoint;

        return [
            $number,
            '',
            $certification->container,
            $row['group'],
            self::dateTime($checkpoint?->created_at, 'd/m/Y'),
            self::dateTime($checkpoint?->created_at, 'H:i'),
            self::dateTime($checkpoint?->closed_at, 'H:i'),
            ...array_map(fn (string $key): string => $row['final'][$key] ?? '', array_keys($this->deviceColumns)),
            $row['observation'],
            $checkpoint->observations ?? '',
        ];
    }
}
