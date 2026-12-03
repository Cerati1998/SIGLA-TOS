<?php

namespace App\Services\Monitoring;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Where a GPS device was at a moment, in UTC, as the monitoring platform gives it in its history (H50): a position or,
 * with its name, an event. The speed comes in km/h and the odometer in metres.
 *
 * @phpstan-type StoredPoint array{at: string, latitude: float|null, longitude: float|null, speed: float, heading: int|null, odometer: float|null, address: string|null, event: string|null}
 */
readonly class MonitoringPoint
{
    public function __construct(
        public CarbonInterface $at,
        public ?float $latitude,
        public ?float $longitude,
        public float $speed,
        public ?int $heading,
        public ?float $odometer,
        public ?string $address,
        public ?string $event = null,
    ) {}

    /**
     * Get it as it is stored.
     *
     * @return StoredPoint
     */
    public function toArray(): array
    {
        return [
            'at' => $this->at->copy()->utc()->format('Y-m-d H:i:s'),
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'speed' => $this->speed,
            'heading' => $this->heading,
            'odometer' => $this->odometer,
            'address' => $this->address,
            'event' => $this->event,
        ];
    }

    /**
     * Get it from how it is stored.
     *
     * @param  StoredPoint  $point
     */
    public static function fromArray(array $point): self
    {
        return new self(
            CarbonImmutable::parse($point['at'], 'UTC'),
            $point['latitude'],
            $point['longitude'],
            $point['speed'],
            $point['heading'],
            $point['odometer'],
            $point['address'],
            $point['event'],
        );
    }
}
