<?php

namespace App\Exports\Gwf;

use App\Services\Reports\GwfReport;
use Illuminate\Support\Collection;

/**
 * The sheet ACONDICIONAMIENTO of the GWF template (H59): the inspection tapes each unit got in the certification, listed
 * and numbered as CINTA1 to CINTAn in the order of their sections of the shipping line report (H61).
 *
 * @phpstan-import-type GwfRow from GwfReport
 */
class ConditioningSheet extends GwfSheet
{
    /**
     * @param  Collection<int, GwfRow>  $rows
     * @param  array{company: string, shippingLine: string}  $title
     */
    public function __construct(Collection $rows, private int $tapeCount, array $title)
    {
        parent::__construct($rows, $title);
    }

    public function title(): string
    {
        return 'ACONDICIONAMIENTO';
    }

    protected function subject(): string
    {
        return 'CINTAS DE SEGURIDAD (INTERNAS Y EXTERNAS)';
    }

    protected function headings(): array
    {
        return ['Contenedor', 'Nave - viaje', 'Fecha', ...array_map(fn (int $number): string => 'CINTA'.$number, $this->tapeCount === 0 ? [] : range(1, $this->tapeCount))];
    }

    protected function cells(array $row, int $number): array
    {
        $certification = $row['certification'];

        return [
            $certification->container,
            $row['group'],
            self::dateTime($certification->started_at),
            ...$row['tapes'],
        ];
    }
}
