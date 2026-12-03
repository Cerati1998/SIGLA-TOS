<?php

namespace App\Livewire\Forms;

use App\Actions\GpsDevices\SendGpsDeviceToMaintenance;
use App\Models\GpsDevice;
use App\Models\GpsDeviceMaintenance;
use App\Models\Provider;
use App\Models\User;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Form;

/**
 * The departure of a GPS lock to maintenance (H47).
 */
class GpsDeviceMaintenanceForm extends Form
{
    public bool $openModal = false;

    #[Locked]
    public ?int $gpsDeviceId = null;

    public string $departedOn = '';

    public string $expectedReturnOn = '';

    public string $reason = '';

    public ?int $providerId = null;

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
            return $sendGpsDeviceToMaintenance->handle(GpsDevice::withTrashed()->findOrFail($this->gpsDeviceId), [
                'departed_on' => $this->departedOn,
                'expected_return_on' => $this->expectedReturnOn === '' ? null : $this->expectedReturnOn,
                'reason' => $this->reason,
                'provider_id' => $this->providerId,
            ], $user);
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages(['form.gpsDeviceId' => $exception->errors()['gpsDevice'] ?? []]);
        }
    }

    /**
     * Get the validation rules of the form. The days are compared in Lima (criterion 3).
     *
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        return [
            'departedOn' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.GpsDeviceMaintenance::today()],
            'expectedReturnOn' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:departedOn'],
            'reason' => ['required', 'string', 'max:500'],
            'providerId' => ['nullable', 'integer', Rule::exists(Provider::class, 'id')->where(fn (Builder $query) => $query->whereNull('deleted_at'))],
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
            'departedOn.required' => 'Elige la fecha de salida.',
            'departedOn.date_format' => 'La fecha de salida no es válida.',
            'departedOn.before_or_equal' => 'La fecha de salida no puede ser futura.',
            'expectedReturnOn.date_format' => 'La fecha del retorno previsto no es válida.',
            'expectedReturnOn.after_or_equal' => 'El retorno previsto no puede ser anterior a la salida.',
            'reason.required' => 'Escribe el motivo.',
            'reason.max' => 'El motivo puede tener hasta 500 caracteres.',
            'providerId.exists' => 'Elige un proveedor activo.',
        ];
    }
}
