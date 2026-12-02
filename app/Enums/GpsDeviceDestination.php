<?php

namespace App\Enums;

/**
 * What a GPS device is assigned to. For now only a kit of a certification (H44); other destinations come with their own
 * stories, each with its column in the assignment.
 */
enum GpsDeviceDestination: string
{
    case Kit = 'kit';
}
