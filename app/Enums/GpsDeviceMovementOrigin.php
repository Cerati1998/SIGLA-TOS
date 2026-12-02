<?php

namespace App\Enums;

/**
 * Whether someone said that a GPS lock was installed or removed, or it was taken for granted when the certification or
 * the checkpoint was closed (H45).
 */
enum GpsDeviceMovementOrigin: string
{
    case Confirmed = 'confirmed';
    case Assumed = 'assumed';
}
