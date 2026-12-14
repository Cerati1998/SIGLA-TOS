<?php

namespace App\Services\Reports;

use App\Enums\CertificationStatus;
use App\Models\Certification;
use App\Models\Company;
use App\Models\VesselCall;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * The report of certifications (H55): the assignments started in a period, every one but the annulled, with how long
 * each took and whether it closed within the time limit of the company. The preview on screen and the Excel file read
 * the same query and the same filters, so they always list the same rows.
 */
class CertificationReport
{
    /**
     * The filters the report understands, keyed as in the table and the export.
     *
     * @var list<string>
     */
    public const array FILTERS = ['from', 'until', 'shipping_line', 'vessel', 'inspector', 'status'];

    /**
     * Get the assignments of the report, the last started first, without the annulled ones.
     *
     * @return Builder<Certification>
     */
    public function query(): Builder
    {
        return Certification::query()
            ->whereNull('certifications.annulled_at')
            ->withInspectionProgress()
            ->with(['shippingLine', 'kit', 'certifier'])
            ->orderByDesc('certifications.started_at')
            ->orderByDesc('certifications.id');
    }

    /**
     * Get the assignments of the report narrowed by the chosen filters. Empty and unknown filters are skipped.
     *
     * @param  array<string, mixed>  $filters
     * @return Builder<Certification>
     */
    public function filtered(array $filters): Builder
    {
        $query = $this->query();

        foreach ($filters as $key => $value) {
            if (in_array($key, self::FILTERS, true) && is_string($value) && $value !== '') {
                $this->filter($query, $key, $value);
            }
        }

        return $query;
    }

    /**
     * Narrow the assignments by one filter: the start date in Lima, the shipping line, the vessel of its call (H59), the
     * inspector or the status.
     *
     * @param  Builder<Certification>  $query
     * @return Builder<Certification>
     */
    public function filter(Builder $query, string $key, string $value): Builder
    {
        return match ($key) {
            'from' => $query->where('certifications.started_at', '>=', self::day($value)->startOfDay()->utc()),
            'until' => $query->where('certifications.started_at', '<=', self::day($value)->endOfDay()->utc()),
            'shipping_line' => $query->where('certifications.shipping_line_id', (int) $value),
            'vessel' => $query->whereIn('certifications.vessel_call_id', VesselCall::query()->select('id')->where('vessel_id', (int) $value)),
            'inspector' => $query->where('certifications.certified_by', (int) $value),
            'status' => $query->whereStatus(CertificationStatus::from($value)),
            default => $query,
        };
    }

    /**
     * Get the statuses an assignment of the report can have: all of them but Anulada.
     *
     * @return array<string, string>
     */
    public function statusOptions(): array
    {
        return collect(CertificationStatus::cases())
            ->reject(fn (CertificationStatus $status): bool => $status === CertificationStatus::Annulled)
            ->mapWithKeys(fn (CertificationStatus $status): array => [$status->value => $status->label()])
            ->all();
    }

    /**
     * Get the summary of the chosen assignments (criterion 2): how many there are, how many are closed, how long the
     * closed ones took on average and how many of them closed within the time limit.
     *
     * @param  array<string, mixed>  $filters
     * @return array{assignments: int, closed: int, averageMinutes: int|null, withinTimeLimit: int}
     */
    public function summary(array $filters, int $timeLimit): array
    {
        $durations = $this->filtered($filters)
            ->setEagerLoads([])
            ->get(['certifications.started_at', 'certifications.closed_at'])
            ->map(fn (Certification $certification): ?int => $this->durationInMinutes($certification));

        $closed = $durations->filter(fn (?int $minutes): bool => $minutes !== null);

        return [
            'assignments' => $durations->count(),
            'closed' => $closed->count(),
            'averageMinutes' => $closed->isEmpty() ? null : (int) round((float) $closed->avg()),
            'withinTimeLimit' => $closed->filter(fn (int $minutes): bool => $minutes <= $timeLimit)->count(),
        ];
    }

    /**
     * Get how many minutes the certification took, from its start to its last closing. One that is not closed has no
     * duration yet.
     */
    public function durationInMinutes(Certification $certification): ?int
    {
        if ($certification->closed_at === null) {
            return null;
        }

        return (int) $certification->started_at->diffInMinutes($certification->closed_at);
    }

    /**
     * Get the minutes a certification should take at most, from the company (H55).
     */
    public function timeLimit(): int
    {
        return Company::certificationTimeLimitMinutes();
    }

    /**
     * Get a day of Lima chosen in a filter.
     */
    private static function day(string $value): Carbon
    {
        return Carbon::parse($value, config('app.display_timezone'));
    }
}
