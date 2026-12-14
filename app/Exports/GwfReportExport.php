<?php

namespace App\Exports;

use App\Exports\Gwf\CertificationSheet;
use App\Exports\Gwf\CheckpointSheet;
use App\Exports\Gwf\ConditioningSheet;
use App\Exports\Gwf\GwfStyle;
use App\Exports\Gwf\SummarySheet;
use App\Models\Certification;
use App\Models\Company;
use App\Models\VesselCall;
use App\Services\Reports\CertificationReport;
use App\Services\Reports\GwfReport;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithDefaultStyles;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use PhpOffice\PhpSpreadsheet\Style\Style;

/**
 * The Excel file of the GWF template (H59): the summary by vessel call, the devices of the certification, the devices
 * after the checkpoint and the tapes of each unit, in four sheets, with the same filters as the report of
 * certifications (H55), with the font of the file of the company.
 *
 * @phpstan-import-type GwfRow from GwfReport
 */
class GwfReportExport implements Export, WithDefaultStyles, WithMultipleSheets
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
            new CertificationSheet($rows, $report->deviceColumns(), $title),
            new CheckpointSheet($rows, $report->deviceColumns(), $title),
            new ConditioningSheet($rows, $report->tapeCount(), $title),
        ];
    }

    /**
     * Write every sheet in the font of the file of the company.
     *
     * @return array<string, array<string, int|string>>
     */
    public function defaultStyles(Style $defaultStyle): array
    {
        return ['font' => ['name' => GwfStyle::FONT, 'size' => 10]];
    }

    /**
     * Get the name of the file (assumption 6): with the vessel and the voyage when the file holds a single call of the
     * chosen vessel, and always with the dates of the filter («reporte-gwf_MAERSK-JALAN_643N_2026-10-16_2026-10-22.xlsx»).
     *
     * @param  array<string, mixed>  $filters
     */
    public static function fileName(array $filters): string
    {
        $dates = sprintf('%s_%s', $filters['from'] ?? 'inicio', $filters['until'] ?? 'hoy');

        if (($filters['vessel'] ?? '') === '') {
            return "reporte-gwf_{$dates}.xlsx";
        }

        $callIds = app(CertificationReport::class)->filtered($filters)->distinct()->pluck('certifications.vessel_call_id');
        $call = $callIds->count() === 1 ? VesselCall::query()->with('vessel')->whereKey((int) $callIds->first())->first() : null;

        if ($call === null) {
            return "reporte-gwf_{$dates}.xlsx";
        }

        return sprintf('reporte-gwf_%s_%s_%s.xlsx', Str::upper(Str::slug($call->vessel->name, '-', null)), $call->voyage, $dates);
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
