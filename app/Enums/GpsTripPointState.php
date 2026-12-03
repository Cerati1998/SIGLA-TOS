<?php

namespace App\Enums;

/**
 * How the unit was at a point of its trip, worked out from its speed because the monitoring platform does not say it
 * (H50): moving, parked, or at the first point of a long stop.
 */
enum GpsTripPointState: string
{
    case Moving = 'moving';
    case Parked = 'parked';
    case LongStopStart = 'long_stop_start';

    /**
     * Up to this speed, in km/h, the unit is parked.
     */
    public const float PARKED_SPEED = 5.0;

    /**
     * From these minutes without moving, a stop is a long one.
     */
    public const int LONG_STOP_MINUTES = 15;

    /**
     * Get the state of a point by its speed alone.
     */
    public static function ofSpeed(float $speed): self
    {
        return $speed > self::PARKED_SPEED ? self::Moving : self::Parked;
    }

    /**
     * Get the name shown in the report.
     */
    public function label(): string
    {
        return match ($this) {
            self::Moving => 'En movimiento',
            self::Parked => 'Estacionado',
            self::LongStopStart => 'Inicio parada prolongada',
        };
    }
}
