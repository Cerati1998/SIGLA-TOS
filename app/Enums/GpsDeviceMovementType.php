<?php

namespace App\Enums;

/**
 * The kind of change of status of a GPS device: the dispatch (H44), the installation, the removal in the checkpoint and
 * what the annulment of the assignment of its kit does with it (H45), the removal by hand and the return to the warehouse
 * (H46), and the maintenance (H47). The others come with their stories.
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
}
