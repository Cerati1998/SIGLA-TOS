<?php

namespace App\Livewire\Forms;

use App\Actions\GpsDevices\ConfirmGpsDeviceReturn;
use App\Concerns\HasMaintenanceDeparture;
use App\Enums\GpsDeviceStatus;
use App\Models\GpsDevice;
use App\Models\GpsDeviceMaintenance;
use App\Models\User;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Form;

/**
 * The return of a removed GPS lock to the warehouse, with the data of its departure when it goes to maintenance (H46).
 */
class GpsDeviceReturnForm extends Form
{
    use HasMaintenanceDeparture;

    public bool $openModal = false;

    #[Locked]
    public ?int $gpsDeviceId = null;

    /**
     * How the lock is left: Disponible or En mantenimiento.
     */
    public string $status = '';

    public string $notes = '';

    /**
     * Fix the lock that comes back, Disponible by default, and today as the departure if it goes to maintenance.
     */
    public function setGpsDevice(GpsDevice $gpsDevice): void
    {
        $this->gpsDeviceId = $gpsDevice->id;
        $this->status = GpsDeviceStatus::Available->value;
        $this->departedOn = GpsDeviceMaintenance::today();
    }

    /**
     * Confirm the return.
     */
    public function save(ConfirmGpsDeviceReturn $confirmGpsDeviceReturn, User $user): GpsDevice
    {
        $this->notes = trim($this->notes);
        $this->reason = trim($this->reason);
        $this->validate();

        try {
            return $confirmGpsDeviceReturn->handle(
                GpsDevice::withTrashed()->findOrFail($this->gpsDeviceId),
                $this->goesToMaintenance() ? $this->departureData() : null,
                $this->notes === '' ? null : $this->notes,
                $user,
            );
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages(['form.gpsDeviceId' => $exception->errors()['gpsDevice'] ?? []]);
        }
    }

    /**
     * Get whether the lock goes to maintenance.
     */
    private function goesToMaintenance(): bool
    {
        return $this->status === GpsDeviceStatus::InMaintenance->value;
    }

    /**
     * Get the validation rules of the form. The departure counts only for a lock that goes to maintenance (criterion 2).
     *
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        return [
            'status' => ['required', Rule::in([GpsDeviceStatus::Available->value, GpsDeviceStatus::InMaintenance->value])],
            'notes' => ['nullable', 'string', 'max:500'],
            ...($this->goesToMaintenance() ? $this->departureRules() : []),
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
            'status.required' => 'Elige cómo queda el candado.',
            'status.in' => 'Elige cómo queda el candado.',
            'notes.max' => 'La observación puede tener hasta 500 caracteres.',
            ...$this->departureMessages(),
        ];
    }
}
