<?php

namespace App\Actions\GpsDevices;

use App\Enums\GpsTripReportStatus;
use App\Models\GpsTripReport;
use App\Services\Monitoring\MonitoringPlatform;
use App\Services\Monitoring\MonitoringPlatformException;
use App\Services\Monitoring\MonitoringPoint;
use Carbon\CarbonImmutable;

/**
 * @phpstan-import-type StoredPoint from MonitoringPoint
 * @phpstan-import-type Draft from GpsTripReport
 */
class FetchGpsTripReportDay
{
    public function __construct(private MonitoringPlatform $platform) {}

    /**
     * Ask the monitoring platform for the next day of a trip and keep it in the draft of its report; with the last one,
     * the report is saved (H50). The platform takes the code the lock has now, found with the id it had when it left.
     * Return whether it was the last day.
     *
     * @throws MonitoringPlatformException
     */
    public function handle(GpsTripReport $report): bool
    {
        $draft = $report->draft ?? $this->newDraft($report);
        $from = CarbonImmutable::parse($draft['from'], 'UTC');
        $end = CarbonImmutable::instance($report->removal->created_at ?? now())->utc();
        $until = $from->addDay()->min($end);

        $draft['positions'] = [...$draft['positions'], ...$this->stored($this->platform->positions($draft['code'], $from, $until))];
        $draft['events'] = [...$draft['events'], ...$this->stored($this->platform->events($draft['code'], $from, $until))];
        $draft['from'] = $until->format('Y-m-d H:i:s');

        if ($until->lessThan($end)) {
            $report->update(['draft' => $draft]);

            return false;
        }

        $this->finish($report, $draft);

        return true;
    }

    /**
     * Start the draft of a report.
     *
     * @return Draft
     *
     * @throws MonitoringPlatformException
     */
    private function newDraft(GpsTripReport $report): array
    {
        return [
            'code' => $this->platform->asset((int) $report->assignment->monitoring_asset_id)->alias ?? $report->assignment->gpsDevice->code,
            'from' => CarbonImmutable::instance($report->installation->created_at ?? now())->utc()->format('Y-m-d H:i:s'),
            'positions' => [],
            'events' => [],
        ];
    }

    /**
     * Get the points as they are stored.
     *
     * @param  list<MonitoringPoint>  $points
     * @return list<StoredPoint>
     */
    private function stored(array $points): array
    {
        return array_map(fn (MonitoringPoint $point): array => $point->toArray(), $points);
    }

    /**
     * Save what came in every day. Without anything, what it had saved before is kept.
     *
     * @param  Draft  $draft
     */
    private function finish(GpsTripReport $report, array $draft): void
    {
        $isEmpty = $draft['positions'] === [] && $draft['events'] === [];

        if ($isEmpty && $report->hasPoints()) {
            $report->fail('24HM no devolvió posiciones: se conserva lo que ya estaba guardado.');

            return;
        }

        $report->update([
            'status' => $isEmpty ? GpsTripReportStatus::Empty : GpsTripReportStatus::Ready,
            'fetched_at' => now(),
            'failure' => null,
            'positions' => $this->tidy($draft['positions']),
            'events' => $this->tidy($draft['events']),
            'draft' => null,
        ]);
    }

    /**
     * Get the points in order, once each: the limit between two days comes in both.
     *
     * @param  list<StoredPoint>  $points
     * @return list<StoredPoint>
     */
    private function tidy(array $points): array
    {
        return array_values(collect($points)
            ->unique(fn (array $point): string => $point['at'].'|'.$point['event'])
            ->sortBy('at')
            ->all());
    }
}
