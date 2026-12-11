<?php

namespace App\Services\Reports;

use App\Models\GpsDeviceAssignment;
use App\Models\Kit;
use App\Models\KitDispatch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * The report of kit dispatches (H56): the dispatches of kits made in a period, with the kits each one took, the GPS
 * lock each kit left with and the container it was certified for. The bulk dispatches stay out. The preview lists one
 * row per dispatch and the Excel file one row per kit, with the same filters.
 */
class KitDispatchReport
{
    /**
     * The filters the report understands, keyed as in the table and the export.
     *
     * @var list<string>
     */
    public const array FILTERS = ['from', 'until', 'receiver', 'kit_type', 'shipping_line'];

    /**
     * The filters that choose kits, not dispatches: they also narrow the kits shown for each dispatch.
     *
     * @var list<string>
     */
    private const array KIT_FILTERS = ['kit_type', 'shipping_line'];

    /**
     * Get the dispatches of the report, the last first, with what the preview and the file read.
     *
     * @param  array<string, string>  $kitFilters  the kit filters chosen, to show only the kits that match them
     * @return Builder<KitDispatch>
     */
    public function query(array $kitFilters = []): Builder
    {
        return KitDispatch::query()
            ->with([
                'receiver',
                'creator',
                'kits' => fn (BelongsToMany $kits) => $this->constrainKits($kits->getQuery(), $kitFilters),
                'kits.kitType',
                'kits.shippingLine',
                'kits.certification',
                'gpsDeviceAssignments.gpsDevice',
            ])
            ->orderByDesc('kit_dispatches.created_at')
            ->orderByDesc('kit_dispatches.id');
    }

    /**
     * Get the dispatches of the report narrowed by the chosen filters. Empty and unknown filters are skipped.
     *
     * @param  array<string, mixed>  $filters
     * @return Builder<KitDispatch>
     */
    public function filtered(array $filters): Builder
    {
        $chosen = collect($filters)
            ->filter(fn (mixed $value, string $key): bool => in_array($key, self::FILTERS, true) && is_string($value) && $value !== '')
            ->all();

        $query = $this->query(array_intersect_key($chosen, array_flip(self::KIT_FILTERS)));

        foreach ($chosen as $key => $value) {
            $this->filter($query, $key, $value);
        }

        return $query;
    }

    /**
     * Narrow the dispatches by one filter: the day of the dispatch in Lima, the worker who received it, or a kit type
     * or a shipping line of its kits.
     *
     * @param  Builder<KitDispatch>  $query
     * @return Builder<KitDispatch>
     */
    public function filter(Builder $query, string $key, string $value): Builder
    {
        return match ($key) {
            'from' => $query->where('kit_dispatches.created_at', '>=', self::day($value)->startOfDay()->utc()),
            'until' => $query->where('kit_dispatches.created_at', '<=', self::day($value)->endOfDay()->utc()),
            'receiver' => $query->where('kit_dispatches.receiver_id', (int) $value),
            'kit_type', 'shipping_line' => $query->whereHas('kits', fn (Builder $kits) => $this->constrainKits($kits, [$key => $value])),
            default => $query,
        };
    }

    /**
     * Get the summary of the chosen dispatches (criterion 2): how many dispatches and kits there are, how many workers
     * received them and how many of the kits are already certified.
     *
     * @param  array<string, mixed>  $filters
     * @return array{dispatches: int, kits: int, receivers: int, certified: int}
     */
    public function summary(array $filters): array
    {
        $dispatches = $this->filtered($filters)->get();
        $kits = $dispatches->flatMap(fn (KitDispatch $dispatch): Collection => $dispatch->kits);

        return [
            'dispatches' => $dispatches->count(),
            'kits' => $kits->count(),
            'receivers' => $dispatches->pluck('receiver_id')->unique()->count(),
            'certified' => $kits->filter(fn (Kit $kit): bool => $kit->certification !== null)->count(),
        ];
    }

    /**
     * Get the rows of the Excel file, one per kit (criterion 4).
     *
     * @param  array<string, mixed>  $filters
     * @return Collection<int, list<string>>
     */
    public function rows(array $filters): Collection
    {
        return $this->filtered($filters)->get()->toBase()
            ->flatMap(fn (KitDispatch $dispatch): Collection => $dispatch->kits->toBase()->map(fn (Kit $kit): array => $this->kitRow($dispatch, $kit)))
            ->values();
    }

    /**
     * Get the cells of one kit of a dispatch.
     *
     * @return list<string>
     */
    private function kitRow(KitDispatch $dispatch, Kit $kit): array
    {
        return [
            $dispatch->number(),
            ($dispatch->created_at ?? now())->timezone(config('app.display_timezone'))->format('d/m/Y H:i'),
            $dispatch->receiver->full_name,
            $dispatch->creator->name,
            $kit->pouch_code,
            $kit->kitType->name,
            $kit->shippingLine->name,
            $this->gpsDeviceCode($dispatch, $kit),
            $kit->certification->container ?? '',
        ];
    }

    /**
     * Get the shipping lines of the kits of a dispatch, by their code, for the preview.
     */
    public function shippingLineCodes(KitDispatch $dispatch): string
    {
        return $dispatch->kits->map(fn (Kit $kit): string => $kit->shippingLine->code)->unique()->sort()->join(', ');
    }

    /**
     * Get the code of the GPS lock the kit left with in the dispatch, or an empty text when it left without one.
     */
    private function gpsDeviceCode(KitDispatch $dispatch, Kit $kit): string
    {
        /** @var GpsDeviceAssignment|null $assignment */
        $assignment = $dispatch->gpsDeviceAssignments->firstWhere('kit_id', $kit->id);

        return $assignment !== null ? $assignment->gpsDevice->code : '';
    }

    /**
     * Keep only the kits of the chosen kit type and shipping line.
     *
     * @template TQuery of Builder<Kit>
     *
     * @param  TQuery  $kits
     * @param  array<string, string>  $kitFilters
     * @return TQuery
     */
    private function constrainKits(Builder $kits, array $kitFilters): Builder
    {
        if (isset($kitFilters['kit_type'])) {
            $kits->where('kits.kit_type_id', (int) $kitFilters['kit_type']);
        }

        if (isset($kitFilters['shipping_line'])) {
            $kits->where('kits.shipping_line_id', (int) $kitFilters['shipping_line']);
        }

        return $kits;
    }

    /**
     * Get a day of Lima chosen in a filter.
     */
    private static function day(string $value): Carbon
    {
        return Carbon::parse($value, config('app.display_timezone'));
    }
}
