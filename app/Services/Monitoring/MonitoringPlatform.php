<?php

namespace App\Services\Monitoring;

use Carbon\CarbonInterface;

/**
 * A monitoring platform that the GPS devices report to (E10). Today the only one is 24HM (`Gps24hmClient`); another
 * provider adds its own client with this same contract, and its story decides how a device knows its platform.
 */
interface MonitoringPlatform
{
    /**
     * Get the last report of the given asset.
     *
     * @throws MonitoringPlatformException
     */
    public function asset(int $assetId): MonitoringReport;

    /**
     * Get the positions of the device with the given code, in a period of a day at most.
     *
     * @return list<MonitoringPoint>
     *
     * @throws MonitoringPlatformException
     */
    public function positions(string $code, CarbonInterface $from, CarbonInterface $until): array;

    /**
     * Get the events of the device with the given code, in a period of a day at most.
     *
     * @return list<MonitoringPoint>
     *
     * @throws MonitoringPlatformException
     */
    public function events(string $code, CarbonInterface $from, CarbonInterface $until): array;
}
