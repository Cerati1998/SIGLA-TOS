<?php

namespace App\Enums;

/**
 * Where a GPS device is in its flow (H40): available in the warehouse, reserved there with a reason (H53), dispatched
 * with a kit (H44), installed in the unit or removed from it, on its way back (H45), or in maintenance (H47). A
 * deactivated device is the one with `deleted_at`. The order of the cases is the one of the counters (H49).
 */
enum GpsDeviceStatus: string
{
    case Available = 'available';
    case Reserved = 'reserved';
    case Dispatched = 'dispatched';
    case Installed = 'installed';
    case Removed = 'removed';
    case InMaintenance = 'in_maintenance';

    /**
     * Get the name shown on screen.
     */
    public function label(): string
    {
        return match ($this) {
            self::Available => 'Disponible',
            self::Reserved => 'Reservado',
            self::Dispatched => 'Despachado',
            self::Installed => 'Instalado',
            self::Removed => 'Retirado',
            self::InMaintenance => 'En mantenimiento',
        };
    }

    /**
     * Get the variant of the badge that shows the status.
     */
    public function badgeVariant(): string
    {
        return match ($this) {
            self::Available => 'success',
            self::Reserved => 'brand',
            self::Dispatched => 'info',
            self::Installed => 'strong-success',
            self::Removed => 'highlight',
            self::InMaintenance => 'purple',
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
