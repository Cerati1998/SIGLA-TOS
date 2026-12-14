<?php

namespace App\Exports\Gwf;

use App\Services\Reports\GwfReport;
use Illuminate\Support\Collection;

/**
 * The sheet CHECK POINT of the GWF template (H59): each unit with the date and the hours of its checkpoint and the
 * devices it carries after the reinspection. As in the file of the company, the titles of the unit go in light blue,
 * the ones of the checkpoint in orange and the ones of the devices in purple, and the devices the reinspection
 * installed are highlighted.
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
     * The columns before the devices: from the number to the hour the checkpoint ended.
     */
    private const int FIRST_DEVICE_COLUMN = 7;

    /**
     * The titles of the columns of the unit and of the checkpoint.
     *
     * @var list<string>
     */
    private const array UNIT_HEADINGS = ['N°', 'F. retiro', 'Contenedor', 'Nave - viaje'];

    /**
     * @var list<string>
     */
    private const array CHECKPOINT_HEADINGS = ['F. checkpoint', 'Hora inicio checkpoint', 'Hora final checkpoint'];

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

    /**
     * The titles of the unit go in light blue with black letters, the ones of the checkpoint in orange and the rest in
     * purple.
     */
    protected function headingStyle(string $heading): array
    {
        return match (true) {
            in_array($heading, self::UNIT_HEADINGS, true) => GwfStyle::heading(GwfStyle::LIGHT_BLUE, GwfStyle::BLACK),
            in_array($heading, self::CHECKPOINT_HEADINGS, true) => GwfStyle::heading(GwfStyle::ORANGE),
            default => GwfStyle::heading(GwfStyle::PURPLE),
        };
    }

    /**
     * Highlight the devices the reinspection installed.
     */
    protected function highlightedColumns(array $row): array
    {
        return self::columnsOf($row['final'], $this->deviceColumns, self::FIRST_DEVICE_COLUMN, $row['installed']);
    }
}
