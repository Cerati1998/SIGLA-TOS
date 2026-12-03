<?php

namespace App\Livewire\Forms;

use App\Actions\GpsDevices\RemoveGpsDeviceManually;
use App\Models\GpsDevice;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Form;

/**
 * The removal by hand of an installed GPS lock (H46).
 */
class GpsDeviceRemovalForm extends Form
{
    public bool $openModal = false;

    #[Locked]
    public ?int $gpsDeviceId = null;

    public string $reason = '';

    /**
     * Fix the lock that is removed.
     */
    public function setGpsDevice(GpsDevice $gpsDevice): void
    {
        $this->gpsDeviceId = $gpsDevice->id;
    }

    /**
     * Remove the lock.
     */
    public function save(RemoveGpsDeviceManually $removeGpsDeviceManually, User $user): GpsDevice
    {
        $this->reason = trim($this->reason);
        $this->validate();

        $gpsDevice = GpsDevice::withTrashed()->findOrFail($this->gpsDeviceId);

        try {
            $removeGpsDeviceManually->handle($gpsDevice, $this->reason, $user);
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages(['form.gpsDeviceId' => $exception->errors()['gpsDevice'] ?? []]);
        }

        return $gpsDevice;
    }

    /**
     * Get the validation rules of the form.
     *
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        return ['reason' => ['required', 'string', 'max:500']];
    }

    /**
     * Get the messages of the rules that need their own wording.
     *
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'reason.required' => 'Escribe el motivo del retiro.',
            'reason.max' => 'El motivo puede tener hasta 500 caracteres.',
        ];
    }
}
