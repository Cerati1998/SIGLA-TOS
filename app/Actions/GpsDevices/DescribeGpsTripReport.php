<?php

namespace App\Actions\GpsDevices;

use App\Enums\GpsTripPointState;
use App\Models\GpsTripReport;
use App\Services\Monitoring\MonitoringPoint;
use Carbon\CarbonImmutable;

/**
 * @phpstan-import-type StoredPoint from MonitoringPoint
 *
 * @phpstan-type Row array{point: MonitoringPoint, distance: float|null, state: string, isEvent: bool, isHighlighted: bool}
 * @phpstan-type Description array{startOdometer: float|null, endOdometer: float|null, distance: float|null, rows: list<Row>}
 */
class DescribeGpsTripReport
{
    /**
     * Every how many minutes a position is shown.
     */
    public const int INTERVAL_MINUTES = 10;

    /**
     * Describe the report of a trip for the PDF (H50, criteria 5b and 5c): its odometers and distance, in km, and its
     * rows, with a position every 10 minutes since the installation, the start of every long stop and all the events.
     *
     * @return Description
     */
    public function handle(GpsTripReport $report): array
    {
        $start = CarbonImmutable::instance($report->installation->created_at ?? now());
        $end = CarbonImmutable::instance($report->removal->created_at ?? now());
        $positions = $this->points($report->positions, $start, $end);
        $events = $this->points($report->events, $start, $end);
        $odometers = array_values(array_filter(array_map(fn (MonitoringPoint $point): ?float => $point->odometer, $positions !== [] ? $positions : $events), fn (?float $odometer): bool => $odometer !== null));
        $first = $odometers[0] ?? null;
        $last = $odometers[count($odometers) - 1] ?? null;

        $rows = [
            ...$this->positionRows($positions, $events, $start, $end),
            ...array_map(fn (MonitoringPoint $event): array => ['point' => $event, 'state' => $event->event ?? 'Evento', 'isEvent' => true, 'isHighlighted' => true], $events),
        ];
        usort($rows, fn (array $a, array $b): int => $a['point']->at <=> $b['point']->at);

        return [
            'startOdometer' => $this->kilometres($first),
            'endOdometer' => $this->kilometres($last),
            'distance' => $this->kilometres($this->since($first, $last)),
            'rows' => array_map(fn (array $row): array => [...$row, 'distance' => $this->kilometres($this->since($first, $row['point']->odometer))], $rows),
        ];
    }

    /**
     * Get the rows of the positions: the first one of every 10 minutes and the first one of every long stop. One that is
     * also an event is already a row.
     *
     * @param  list<MonitoringPoint>  $positions
     * @param  list<MonitoringPoint>  $events
     * @return list<array{point: MonitoringPoint, state: string, isEvent: bool, isHighlighted: bool}>
     */
    private function positionRows(array $positions, array $events, CarbonImmutable $start, CarbonImmutable $end): array
    {
        $eventMoments = array_map(fn (MonitoringPoint $event): int => $event->at->getTimestamp(), $events);
        $states = $this->states($positions, $end);
        $shown = [];
        $rows = [];

        foreach ($positions as $index => $position) {
            $isLongStop = $states[$index] === GpsTripPointState::LongStopStart;
            $interval = intdiv($position->at->getTimestamp() - $start->getTimestamp(), self::INTERVAL_MINUTES * 60);
            $isDue = ! isset($shown[$interval]) && ! in_array($position->at->getTimestamp(), $eventMoments, true);

            if ($isLongStop || $isDue) {
                $rows[] = ['point' => $position, 'state' => $states[$index]->label(), 'isEvent' => false, 'isHighlighted' => $isLongStop];
                $shown[$interval] = true;
            }
        }

        return $rows;
    }

    /**
     * Get the state of each position, which the platform does not give: by its speed and, in the first one of a stop, by
     * how long it lasted, up to the next movement or the end of the trip.
     *
     * @param  list<MonitoringPoint>  $positions
     * @return list<GpsTripPointState>
     */
    private function states(array $positions, CarbonImmutable $end): array
    {
        $states = array_map(fn (MonitoringPoint $position): GpsTripPointState => GpsTripPointState::ofSpeed($position->speed), $positions);
        $stop = null;

        foreach ([...$states, GpsTripPointState::Moving] as $index => $state) {
            if ($state === GpsTripPointState::Parked) {
                $stop ??= $index;

                continue;
            }

            $until = isset($positions[$index]) ? $positions[$index]->at : $end;

            if ($stop !== null && $until->getTimestamp() - $positions[$stop]->at->getTimestamp() >= GpsTripPointState::LONG_STOP_MINUTES * 60) {
                $states[$stop] = GpsTripPointState::LongStopStart;
            }

            $stop = null;
        }

        return array_values($states);
    }

    /**
     * Get the saved points that are inside the trip.
     *
     * @param  list<StoredPoint>|null  $points
     * @return list<MonitoringPoint>
     */
    private function points(?array $points, CarbonImmutable $start, CarbonImmutable $end): array
    {
        return array_values(array_filter(
            array_map(MonitoringPoint::fromArray(...), $points ?? []),
            fn (MonitoringPoint $point): bool => $point->at->betweenIncluded($start, $end),
        ));
    }

    /**
     * Get the metres between two odometers, never less than zero.
     */
    private function since(?float $start, ?float $odometer): ?float
    {
        return $start === null || $odometer === null ? null : max(0.0, $odometer - $start);
    }

    /**
     * Turn metres into kilometres.
     */
    private function kilometres(?float $metres): ?float
    {
        return $metres === null ? null : $metres / 1000;
    }
}
