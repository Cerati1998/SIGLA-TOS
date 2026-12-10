<?php

namespace App\Http\Controllers;

use App\Actions\GpsDevices\DescribeGpsDeviceHistory;
use App\Models\GpsDevice;
use Illuminate\Contracts\View\View;

class GpsDeviceController extends Controller
{
    /**
     * Show the data of a GPS device and where it has been, only to read (H49, criteria 4 and 5).
     */
    public function show(GpsDevice $gpsDevice, DescribeGpsDeviceHistory $describeGpsDeviceHistory): View
    {
        $gpsDevice->load(['gpsDeviceModel.brand', 'rentalProvider', 'branch', 'activeAssignment.kit.certification', 'removal.assignment.kit', 'removal.certification', 'currentMaintenance.provider', 'reservation.user']);

        return view('pages.gps-devices.show', [
            'gpsDevice' => $gpsDevice,
            'entries' => $describeGpsDeviceHistory->handle($gpsDevice),
        ]);
    }
}
