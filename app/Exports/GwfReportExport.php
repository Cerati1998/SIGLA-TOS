<?php

namespace App\Exports;

use App\Exports\Gwf\CertificationSheet;
use App\Exports\Gwf\CheckpointSheet;
use App\Exports\Gwf\ConditioningSheet;
use App\Exports\Gwf\SummarySheet;
use App\Models\Certification;
use App\Models\Company;
use App\Services\Reports\GwfReport;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * The Excel file of the GWF template (H59): the summary by vessel call, the devices of the certification, the devices
 * after the checkpoint and the tapes of each unit, in four sheets, with the same filters as the report of
 * certifications (H55).
 *
 * @phpstan-import-type GwfRow from GwfReport
 */
class GwfReportExport implements WithMultipleSheets
{
    /**
     * @param  array<string, mixed>  $filters  the filters chosen in the preview
     */
    public function __construct(private array $filters) {}

    /**
     * Get the sheets of the file, in the order of the file of the company.
     *
     * @return list<object>
     */
    public function sheets(): array
    {
        $report = app(GwfReport::class);
        $rows = $report->rows($this->filters);
        $title = $this->title($rows->pluck('certification'));

        return [
            new SummarySheet($rows),
            new CertificationSheet($rows, $report->deviceColumns($rows), $title),
            new CheckpointSheet($rows, $report->deviceColumns($rows), $title),
            new ConditioningSheet($rows, $report->tapeCount($rows), $title),
        ];
    }

    /**
     * Get the first line of the title of the sheets: the company and the shipping line, when the file holds only one
     * («REPORTE SEMANAL - MACROMAR LOGISTICS SAC», «CHIQUITA»).
     *
     * @param  Collection<int, Certification>  $certifications
     * @return array{company: string, shippingLine: string}
     */
    private function title(Collection $certifications): array
    {
        $lines = $certifications->map(fn (Certification $certification): string => $certification->shippingLine->name)->unique();

        return [
            'company' => (string) Company::query()->value('business_name'),
            'shippingLine' => $lines->count() === 1 ? mb_strtoupper((string) $lines->first()) : 'TODAS LAS NAVIERAS',
        ];
    }
}
