<?php

namespace App\Enums;

/**
 * The kind of change of status of a GPS device: the dispatch (H44), the installation, the removal in the checkpoint and
 * what the annulment of the assignment of its kit does with it (H45), the removal by hand and the return to the warehouse
 * (H46), the maintenance (H47), the reassignment, of the one that leaves and of the one that enters (H48), and the
 * reservation in the warehouse and its release (H53).
 */
enum GpsDeviceMovementType: string
{
    case Dispatch = 'dispatch';
    case Installation = 'installation';
    case CheckpointRemoval = 'checkpoint_removal';
    case AnnulmentReuse = 'annulment_reuse';
    case AnnulmentRemoval = 'annulment_removal';
    case MaintenanceDeparture = 'maintenance_departure';
    case MaintenanceReturn = 'maintenance_return';
    case ManualRemoval = 'manual_removal';
    case WarehouseReturn = 'warehouse_return';
    case ReassignmentRemoval = 'reassignment_removal';
    case ReassignmentEntry = 'reassignment_entry';
    case Reservation = 'reservation';
    case ReservationRelease = 'reservation_release';

    /**
     * Get the name shown on screen.
     */
    public function label(): string
    {
        return match ($this) {
            self::Dispatch => 'Despacho',
            self::Installation => 'Instalación',
            self::CheckpointRemoval => 'Retiro en el checkpoint',
            self::AnnulmentReuse => 'Anulación · el kit se reutiliza',
            self::AnnulmentRemoval => 'Anulación · el kit se inhabilita',
            self::MaintenanceDeparture => 'Salida a mantenimiento',
            self::MaintenanceReturn => 'Retorno de mantenimiento',
            self::ManualRemoval => 'Retiro manual',
            self::WarehouseReturn => 'Retorno',
            self::ReassignmentRemoval => 'Reasignación · sale',
            self::ReassignmentEntry => 'Reasignación · entra',
            self::Reservation => 'Reserva',
            self::ReservationRelease => 'Liberación de reserva',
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
            array_map(fn (self $type): array => ['value' => $type->value, 'label' => $type->label()], self::cases()),
            'label',
            'value',
        );
    }
}
