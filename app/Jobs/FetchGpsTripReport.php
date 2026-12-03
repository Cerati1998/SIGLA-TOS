<?php

namespace App\Jobs;

use App\Actions\GpsDevices\FetchGpsTripReportDay;
use App\Enums\GpsTripReportStatus;
use App\Models\GpsTripReport;
use App\Services\Monitoring\MonitoringPlatformException;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Asks the monitoring platform for a day of the GPS report of a trip and leaves the next one in the queue (H50): the
 * platform takes up to half a minute per day, and a job has to end before the queue gives it up. A day that fails is
 * tried again before the report is left as failed. A request made again meanwhile leaves this one without effect.
 */
class FetchGpsTripReport implements ShouldQueue
{
    use Queueable;

    /**
     * How many seconds to wait before each new try of a day.
     *
     * @var list<int>
     */
    private const array WAITS = [60, 300];

    public int $tries = 1;

    /**
     * Less than the `retry_after` of the queue, and more than what its three calls may take.
     */
    public int $timeout = 80;

    public function __construct(public int $reportId, public int $requestNumber, public int $failedTries = 0) {}

    /**
     * Ask for the next day of the report.
     */
    public function handle(FetchGpsTripReportDay $fetchGpsTripReportDay): void
    {
        $report = $this->report();

        if ($report === null) {
            return;
        }

        try {
            $isLastDay = $fetchGpsTripReportDay->handle($report);
        } catch (MonitoringPlatformException $exception) {
            $this->tryAgain($report, $exception);

            return;
        }

        if (! $isLastDay) {
            self::dispatch($this->reportId, $this->requestNumber);
        }
    }

    /**
     * Leave the report as failed when the job ended without saying why.
     */
    public function failed(?Throwable $exception): void
    {
        $this->report()?->fail('No se pudo completar la consulta a 24HM.');
    }

    /**
     * Try the same day again later, or leave the report as failed when there are no more tries.
     */
    private function tryAgain(GpsTripReport $report, MonitoringPlatformException $exception): void
    {
        $wait = self::WAITS[$this->failedTries] ?? null;

        if ($wait === null) {
            $report->fail($exception->getMessage());

            return;
        }

        self::dispatch($this->reportId, $this->requestNumber, $this->failedTries + 1)->delay($wait);
    }

    /**
     * Get the report while this request is still the one in course.
     */
    private function report(): ?GpsTripReport
    {
        return GpsTripReport::query()
            ->whereKey($this->reportId)
            ->where('request_number', $this->requestNumber)
            ->where('status', GpsTripReportStatus::Pending)
            ->with(['assignment.gpsDevice', 'installation', 'removal'])
            ->first();
    }
}
