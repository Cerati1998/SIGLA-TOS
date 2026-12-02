<?php

namespace App\Enums;

/**
 * Where a GPS device is in its flow (H40): available in the warehouse or dispatched with a kit (H44). The installation,
 * the removal and the maintenance add their states with their stories. A deactivated device is the one with
 * `deleted_at`.
 */
enum GpsDeviceStatus: string
{
    case Available = 'available';
    case Dispatched = 'dispatched';

    /**
     * Get the name shown on screen.
     */
    public function label(): string
    {
        return match ($this) {
            self::Available => 'Disponible',
            self::Dispatched => 'Despachado',
        };
    }

    /**
     * Get the variant of the badge that shows the status.
     */
    public function badgeVariant(): string
    {
        return match ($this) {
            self::Available => 'success',
            self::Dispatched => 'info',
        };
    }

    /**
     * Get the options of a select, as stored value and name shown on screen.
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        return array_column(
            array_map(fn (self $status): array => ['value' => $status->value, 'label' => $status->label()], self::cases()),
            'label',
            'value',
        );
    }
}
