<?php

namespace App\Exports\Stock;

use App\Models\SecurityDevice;
use App\Services\Reports\SecurityDeviceStockReport;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * The sheet Detalle of the stock report (T143): each device in stock, one per line, with its type, its shipping line,
 * its status and the announcement it came in, in one table with the filter of Excel.
 *
 * @phpstan-import-type StockHeader from SecurityDeviceStockReport
 */
class StockDetailSheet extends StockSheet
{
    /**
     * @param  StockHeader  $header
     * @param  Collection<int, SecurityDevice>  $devices
     */
    public function __construct(array $header, private Collection $devices)
    {
        parent::__construct($header);
    }

    public function title(): string
    {
        return 'Detalle';
    }

    protected function heading(): string
    {
        return 'STOCK DE DISPOSITIVOS · DETALLE';
    }

    protected function titleColumn(): int
    {
        return 4;
    }

    /**
     * @return array<string, int>
     */
    protected function columns(): array
    {
        return ['N.º' => 8, 'Serie' => 16, 'Tipo de dispositivo' => 26, 'Naviera' => 10, 'Estado' => 13, 'Proveedor' => 30, 'Guía' => 15, 'Recepción' => 12, 'Anuncio' => 12];
    }

    /**
     * Get one line per device.
     *
     * @return list<list<int|string>>
     */
    protected function buildLines(): array
    {
        return array_values($this->devices->values()->map(fn (SecurityDevice $device, int $index): array => [
            $index + 1,
            $device->serial_number,
            $device->lot->securityDeviceType->name,
            $device->lot->announcement->shippingLine->code,
            $device->status->label(),
            $device->lot->announcement->provider->business_name,
            $device->lot->announcement->dispatch_number,
            $device->lot->announcement->received_at->format('d/m/Y'),
            $device->lot->announcement->number(),
        ])->all());
    }

    /**
     * Align the types and the providers to the left.
     *
     * @return array<string, array<string, mixed>>
     */
    public function styles(Worksheet $sheet): array
    {
        $styles = parent::styles($sheet);

        if ($this->devices->isNotEmpty()) {
            foreach (['C', 'F'] as $column) {
                $styles[sprintf('%s%d:%s%d', $column, self::HEADING_ROW + 1, $column, $this->lastRow())] = ['alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT]];
            }
        }

        return $styles;
    }

    /**
     * Put the filter of Excel on the titles of the columns.
     */
    protected function afterSheet(Worksheet $sheet): void
    {
        if ($this->devices->isNotEmpty()) {
            $sheet->setAutoFilter($this->range(self::HEADING_ROW, $this->lastRow()));
        }
    }
}
