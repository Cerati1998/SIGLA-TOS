<?php

namespace App\Livewire\Forms;

use App\Actions\GpsDevices\SendGpsDeviceToMaintenance;
use App\Concerns\HasMaintenanceDeparture;
use App\Models\GpsDevice;
use App\Models\GpsDeviceMaintenance;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Form;

/**
 * The departure of a GPS lock to maintenance (H47).
 */
class GpsDeviceMaintenanceForm extends Form
{
    use HasMaintenanceDeparture;

    public bool $openModal = false;

    #[Locked]
    public ?int $gpsDeviceId = null;

    /**
     * Fix the lock that leaves, today by default.
     */
    public function setGpsDevice(GpsDevice $gpsDevice): void
    {
        $this->gpsDeviceId = $gpsDevice->id;
        $this->departedOn = GpsDeviceMaintenance::today();
    }

    /**
     * Send the lock to maintenance.
     */
    public function save(SendGpsDeviceToMaintenance $sendGpsDeviceToMaintenance, User $user): GpsDeviceMaintenance
    {
        $this->reason = trim($this->reason);
        $this->validate();

        try {
            return $sendGpsDeviceToMaintenance->handle(GpsDevice::withTrashed()->findOrFail($this->gpsDeviceId), $this->departureData(), $user);
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages(['form.gpsDeviceId' => $exception->errors()['gpsDevice'] ?? []]);
        }
    }

    /**
     * Get the validation rules of the form.
     *
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        return $this->departureRules();
    }

    /**
     * Get the messages of the rules that need their own wording.
     *
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return $this->departureMessages();
    }
}
