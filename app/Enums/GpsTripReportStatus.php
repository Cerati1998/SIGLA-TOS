<?php

namespace App\Enums;

/**
 * How the GPS report of a trip is (H50): being asked to the monitoring platform, ready, without data in its period, or
 * failed.
 */
enum GpsTripReportStatus: string
{
    case Pending = 'pending';
    case Ready = 'ready';
    case Empty = 'empty';
    case Failed = 'failed';

    /**
     * Get the name shown on screen.
     */
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Consultando',
            self::Ready => 'Listo',
            self::Empty => 'Sin datos',
            self::Failed => 'Con error',
        };
    }

    /**
     * Get the variant of the badge that shows it.
     */
    public function badge(): string
    {
        return match ($this) {
            self::Pending => 'info',
            self::Ready => 'success',
            self::Empty => 'warning',
            self::Failed => 'danger',
        };
    }
}
