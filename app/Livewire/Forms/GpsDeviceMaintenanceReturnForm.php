<?php

namespace App\Livewire\Forms;

use App\Actions\GpsDevices\ReturnGpsDeviceFromMaintenance;
use App\Models\GpsDevice;
use App\Models\GpsDeviceMaintenance;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Form;

/**
 * The return of a GPS lock from its maintenance (H47).
 */
class GpsDeviceMaintenanceReturnForm extends Form
{
    public bool $openModal = false;

    #[Locked]
    public ?int $gpsDeviceId = null;

    /**
     * The day the lock left, to compare it with the day it came back.
     */
    #[Locked]
    public string $departedOn = '';

    public string $returnedOn = '';

    public string $notes = '';

    /**
     * Fix the lock that comes back, today by default.
     */
    public function setMaintenance(GpsDeviceMaintenance $maintenance): void
    {
        $this->gpsDeviceId = $maintenance->gps_device_id;
        $this->departedOn = $maintenance->departed_on->toDateString();
        $this->returnedOn = GpsDeviceMaintenance::today();
    }

    /**
     * Bring the lock back.
     */
    public function save(ReturnGpsDeviceFromMaintenance $returnGpsDeviceFromMaintenance, User $user): GpsDeviceMaintenance
    {
        $this->notes = trim($this->notes);
        $this->validate();

        try {
            return $returnGpsDeviceFromMaintenance->handle(
                GpsDevice::withTrashed()->findOrFail($this->gpsDeviceId),
                $this->returnedOn,
                $this->notes === '' ? null : $this->notes,
                $user,
            );
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages(['form.gpsDeviceId' => $exception->errors()['gpsDevice'] ?? []]);
        }
    }

    /**
     * Get the validation rules of the form. The days are compared in Lima (criterion 4).
     *
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        return [
            'returnedOn' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$this->departedOn, 'before_or_equal:'.GpsDeviceMaintenance::today()],
            'notes' => ['nullable', 'string', 'max:500'],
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
            'returnedOn.required' => 'Elige la fecha de retorno.',
            'returnedOn.date_format' => 'La fecha de retorno no es válida.',
            'returnedOn.after_or_equal' => sprintf('El retorno no puede ser anterior a la salida (%s).', implode('/', array_reverse(explode('-', $this->departedOn)))),
            'returnedOn.before_or_equal' => 'La fecha de retorno no puede ser futura.',
            'notes.max' => 'La observación puede tener hasta 500 caracteres.',
        ];
    }
}
