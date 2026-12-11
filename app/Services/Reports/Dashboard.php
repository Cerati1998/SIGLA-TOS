<?php

namespace App\Services\Reports;

use App\Enums\GpsConnectivity;
use App\Enums\GpsDeviceStatus;
use App\Enums\KitStatus;
use App\Models\Certification;
use App\Models\GpsDevice;
use App\Models\Kit;
use App\Models\KitDispatch;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * The numbers of the dashboard of Inicio (H54) for a branch and a period of days of Lima.
 *
 * - The certifications count on the day of their last closing; the annulled ones do not count (assumption 1). Their
 *   time goes from the start to the last closing (assumption 2). Their branch is the one of their yard zone.
 * - The GPS locks, their connectivity and the kits in the warehouse show today, whatever the period (assumption 3).
 * - Kits and dispatches have no branch: they take the one of the user who built or dispatched them.
 */
class Dashboard
{
    /**
     * How many days the dashboard shows when it is opened, today included (criterion 1).
     */
    public const int DEFAULT_DAYS = 14;

    /**
     * Most days a period can have, so a chart by day stays readable.
     */
    public const int MAX_DAYS = 366;

    /**
     * Get the indicators and the data of the charts of a branch in a period.
     *
     * @return array{
     *     indicators: array{closed: int, averageMinutes: int|null, withinPercent: int|null, installed: int, connected: int, noSignal: int},
     *     daily: array{labels: array<int, string>, within: array<int, int>, outside: array<int, int>, averageMinutes: array<int, int|null>, dispatchedKits: array<int, int>},
     *     timeLimit: int,
     *     gpsStatuses: array<int, array{0: string, 1: int}>,
     *     connectivity: array<int, array{0: string, 1: int}>,
     *     kitsByShippingLine: array<int, array{0: string, 1: int}>,
     *     inspectors: array<int, array{0: string, 1: int}>,
     * }
     */
    public function data(int $branchId, string $from, string $until, int $timeLimit): array
    {
        $timezone = config('app.display_timezone');
        $start = Carbon::parse($from, $timezone)->startOfDay();
        $end = Carbon::parse($until, $timezone)->endOfDay();
        $days = $this->days($start, $end);

        $closed = $this->closedCertifications($branchId, $start, $end);
        $minutes = $closed->map(fn (Certification $certification): int => (int) $certification->started_at->diffInMinutes($certification->closed_at));
        $byDay = $closed->groupBy(fn (Certification $certification): string => $this->day($certification->closed_at));
        $gpsDevices = GpsDevice::withTrashed()->where('branch_id', $branchId)->get();
        $installed = $gpsDevices->filter(fn (GpsDevice $device): bool => ! $device->trashed() && $device->status === GpsDeviceStatus::Installed);

        return [
            'indicators' => [
                'closed' => $closed->count(),
                'averageMinutes' => $minutes->isEmpty() ? null : (int) round((float) $minutes->avg()),
                'withinPercent' => $minutes->isEmpty() ? null : (int) round($minutes->filter(fn (int $value): bool => $value <= $timeLimit)->count() * 100 / $minutes->count()),
                'installed' => $installed->count(),
                'connected' => $installed->filter(fn (GpsDevice $device): bool => $device->connectivity() === GpsConnectivity::Connected)->count(),
                'noSignal' => $installed->filter(fn (GpsDevice $device): bool => $device->connectivity() === GpsConnectivity::NoSignal)->count(),
            ],
            'daily' => [
                'labels' => $days->map(fn (Carbon $day): string => $day->format('d/m'))->all(),
                'within' => $this->perDay($days, $byDay, fn (Collection $day): int => $day->filter(fn (Certification $certification): bool => $this->minutes($certification) <= $timeLimit)->count()),
                'outside' => $this->perDay($days, $byDay, fn (Collection $day): int => $day->filter(fn (Certification $certification): bool => $this->minutes($certification) > $timeLimit)->count()),
                'averageMinutes' => $this->perDay($days, $byDay, fn (Collection $day): ?int => $day->isEmpty() ? null : (int) round((float) $day->avg(fn (Certification $certification): int => $this->minutes($certification)))),
                'dispatchedKits' => $this->dispatchedKitsPerDay($branchId, $start, $end, $days),
            ],
            'timeLimit' => $timeLimit,
            'gpsStatuses' => $this->gpsStatuses($gpsDevices),
            'connectivity' => collect(GpsConnectivity::cases())
                ->map(fn (GpsConnectivity $connectivity): array => [$connectivity->label(), $installed->filter(fn (GpsDevice $device): bool => $device->connectivity() === $connectivity)->count()])
                ->filter(fn (array $pair): bool => $pair[1] > 0)
                ->values()
                ->all(),
            'kitsByShippingLine' => $this->pairs(Kit::query()
                ->where('status', KitStatus::Built)
                ->whereHas('creator', fn (Builder $users) => $users->where('branch_id', $branchId))
                ->with('shippingLine')
                ->get()
                ->countBy(fn (Kit $kit): string => $kit->shippingLine->code)),
            'inspectors' => $this->pairs($closed->countBy(fn (Certification $certification): string => $certification->certifier->name)),
        ];
    }

    /**
     * Get the certifications of the branch last closed in the period, without the annulled ones.
     *
     * @return Collection<int, Certification>
     */
    private function closedCertifications(int $branchId, Carbon $start, Carbon $end): Collection
    {
        return Certification::query()
            ->whereNull('certifications.annulled_at')
            ->whereBetween('certifications.closed_at', [$start->copy()->utc(), $end->copy()->utc()])
            ->whereHas('yardZone', fn (Builder $zones) => $zones->where('branch_id', $branchId))
            ->with('certifier')
            ->get()
            ->toBase();
    }

    /**
     * Get how many kits the users of the branch dispatched each day of the period.
     *
     * @param  Collection<int, Carbon>  $days
     * @return array<int, int>
     */
    private function dispatchedKitsPerDay(int $branchId, Carbon $start, Carbon $end, Collection $days): array
    {
        $byDay = KitDispatch::query()
            ->whereBetween('kit_dispatches.created_at', [$start->copy()->utc(), $end->copy()->utc()])
            ->whereHas('creator', fn (Builder $users) => $users->where('branch_id', $branchId))
            ->withCount('kits')
            ->get()
            ->toBase()
            ->groupBy(fn (KitDispatch $dispatch): string => $this->day($dispatch->created_at ?? now()));

        return $this->perDay($days, $byDay, fn (Collection $day): int => (int) $day->sum('kits_count'));
    }

    /**
     * Get how many GPS locks of the branch are in each status today, and how many are deactivated.
     *
     * @param  Collection<int, GpsDevice>  $gpsDevices
     * @return array<int, array{0: string, 1: int}>
     */
    private function gpsStatuses(Collection $gpsDevices): array
    {
        $active = $gpsDevices->reject(fn (GpsDevice $device): bool => $device->trashed());

        return [
            ...array_map(fn (GpsDeviceStatus $status): array => [$status->label(), $active->where('status', $status)->count()], GpsDeviceStatus::cases()),
            ['Desactivado', $gpsDevices->filter(fn (GpsDevice $device): bool => $device->trashed())->count()],
        ];
    }

    /**
     * Get the days of the period, at most MAX_DAYS.
     *
     * @return Collection<int, Carbon>
     */
    private function days(Carbon $start, Carbon $end): Collection
    {
        $days = collect();

        for ($day = $start->copy(); $day->lte($end) && $days->count() < self::MAX_DAYS; $day->addDay()) {
            $days->push($day->copy());
        }

        return $days;
    }

    /**
     * Get one value for each day of the period, worked out from the records of that day.
     *
     * @template TItem
     * @template TValue
     *
     * @param  Collection<int, Carbon>  $days
     * @param  Collection<array-key, Collection<int, TItem>>  $byDay
     * @param  callable(Collection<int, TItem>): TValue  $value
     * @return array<int, TValue>
     */
    private function perDay(Collection $days, Collection $byDay, callable $value): array
    {
        return $days->map(fn (Carbon $day): mixed => $value($byDay->get($day->format('Y-m-d'), collect())))->values()->all();
    }

    /**
     * Get the counts as pairs of a name and a number, the biggest first.
     *
     * @param  Collection<array-key, int>  $counts
     * @return array<int, array{0: string, 1: int}>
     */
    private function pairs(Collection $counts): array
    {
        return $counts->sortDesc()->map(fn (int $count, int|string $name): array => [(string) $name, $count])->values()->all();
    }

    /**
     * Get the minutes a closed certification took.
     */
    private function minutes(Certification $certification): int
    {
        return (int) $certification->started_at->diffInMinutes($certification->closed_at);
    }

    /**
     * Get the day of Lima of a moment, as in 2026-12-11.
     */
    private function day(CarbonInterface $moment): string
    {
        return $moment->copy()->timezone(config('app.display_timezone'))->format('Y-m-d');
    }
}
