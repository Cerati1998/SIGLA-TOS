<?php

namespace App\Enums;

/**
 * Whether someone said that a GPS lock was installed or removed, or it was taken for granted when the certification or
 * the checkpoint was closed (H45), or the warehouse removed it by hand, without a checkpoint (H46).
 */
enum GpsDeviceMovementOrigin: string
{
    case Confirmed = 'confirmed';
    case Assumed = 'assumed';
    case Manual = 'manual';
}
