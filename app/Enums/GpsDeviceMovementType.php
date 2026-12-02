<?php

namespace App\Enums;

/**
 * The kind of change of status of a GPS device. For now only the dispatch (H44); the others come with their stories.
 */
enum GpsDeviceMovementType: string
{
    case Dispatch = 'dispatch';
}
