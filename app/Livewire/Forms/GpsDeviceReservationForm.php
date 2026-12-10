<?php

namespace App\Livewire\Forms;

use App\Actions\GpsDevices\ReserveGpsDevice;
use App\Models\GpsDevice;
use App\Models\GpsDeviceMovement;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Form;

/**
 * The reservation of a GPS lock, with its reason (H53).
 */
class GpsDeviceReservationForm extends Form
{
    public bool $openModal = false;

    #[Locked]
    public ?int $gpsDeviceId = null;

    public string $reason = '';

    /**
     * Fix the lock that is reserved.
     */
    public function setGpsDevice(GpsDevice $gpsDevice): void
    {
        $this->gpsDeviceId = $gpsDevice->id;
    }

    /**
     * Reserve the lock.
     */
    public function save(ReserveGpsDevice $reserveGpsDevice, User $user): GpsDeviceMovement
    {
        $this->reason = trim($this->reason);
        $this->validate();

        try {
            return $reserveGpsDevice->handle(GpsDevice::withTrashed()->findOrFail($this->gpsDeviceId), $this->reason, $user);
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages(['form.gpsDeviceId' => $exception->errors()['gpsDevice'] ?? []]);
        }
    }

    /**
     * Get the validation rules of the form.
     *
     * @return array<string, array<int, string>>
     */
    protected function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'max:500'],
        ];
    }

    /**
     * Get the messages of the rules that need their own wording.
     *
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'reason.required' => 'Escribe el motivo de la reserva.',
            'reason.max' => 'El motivo puede tener hasta 500 caracteres.',
        ];
    }
}
