<?php

namespace App\Enums;

use App\Models\GpsDeviceMovement;

/**
 * How a GPS lock became Retirado, worked out from its removal; it is not stored (H46, criterion 1), as
 * with the reassignment of its kit to another lock (H48).
 */
enum GpsDeviceRemovalOrigin: string
{
    case CheckpointConfirmed = 'checkpoint_confirmed';
    case CheckpointAssumed = 'checkpoint_assumed';
    case Manual = 'manual';
    case Annulment = 'annulment';
    case Reassignment = 'reassignment';

    /**
     * Get the origin of a removal, or null for another movement.
     */
    public static function of(GpsDeviceMovement $movement): ?self
    {
        return match ($movement->type) {
            GpsDeviceMovementType::CheckpointRemoval => $movement->origin === GpsDeviceMovementOrigin::Assumed ? self::CheckpointAssumed : self::CheckpointConfirmed,
            GpsDeviceMovementType::ManualRemoval => self::Manual,
            GpsDeviceMovementType::AnnulmentRemoval => self::Annulment,
            GpsDeviceMovementType::ReassignmentRemoval => self::Reassignment,
            default => null,
        };
    }

    /**
     * Get what a movement of this origin has, by column.
     *
     * @return array<string, GpsDeviceMovementType|GpsDeviceMovementOrigin>
     */
    public function conditions(): array
    {
        return match ($this) {
            self::CheckpointConfirmed => ['type' => GpsDeviceMovementType::CheckpointRemoval, 'origin' => GpsDeviceMovementOrigin::Confirmed],
            self::CheckpointAssumed => ['type' => GpsDeviceMovementType::CheckpointRemoval, 'origin' => GpsDeviceMovementOrigin::Assumed],
            self::Manual => ['type' => GpsDeviceMovementType::ManualRemoval],
            self::Annulment => ['type' => GpsDeviceMovementType::AnnulmentRemoval],
            self::Reassignment => ['type' => GpsDeviceMovementType::ReassignmentRemoval],
        };
    }

    /**
     * Get the name shown on screen.
     */
    public function label(): string
    {
        return match ($this) {
            self::CheckpointConfirmed => 'Checkpoint · confirmado',
            self::CheckpointAssumed => 'Checkpoint · asumido',
            self::Manual => 'Manual',
            self::Annulment => 'Anulación',
            self::Reassignment => 'Reasignación',
        };
    }

    /**
     * Get the variant of the badge that shows the origin.
     */
    public function badgeVariant(): string
    {
        return match ($this) {
            self::CheckpointConfirmed => 'success',
            self::CheckpointAssumed => 'muted',
            self::Manual => 'info',
            self::Annulment, self::Reassignment => 'warning',
        };
    }

    /**
     * Get the options of a select, as value and name shown on screen.
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        return array_column(
            array_map(fn (self $origin): array => ['value' => $origin->value, 'label' => $origin->label()], self::cases()),
            'label',
            'value',
        );
    }
}
