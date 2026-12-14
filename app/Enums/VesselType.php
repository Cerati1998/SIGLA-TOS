<?php

namespace App\Enums;

/**
 * The kind of a vessel (H57), chosen when it is registered or edited (decision of the user of 2026-12-14).
 */
enum VesselType: string
{
    case Container = 'container';
    case Bulk = 'bulk';
    case Tanker = 'tanker';

    /**
     * Get the name shown on screen, as the user wrote it.
     */
    public function label(): string
    {
        return match ($this) {
            self::Container => 'Container',
            self::Bulk => 'Bulk',
            self::Tanker => 'Tanker',
        };
    }

    /**
     * Get the options of a select, as stored value and name shown on screen.
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $type) {
            $options[$type->value] = $type->label();
        }

        return $options;
    }
}
