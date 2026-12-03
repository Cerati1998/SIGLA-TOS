<?php

namespace App\Concerns;

use App\Models\GpsDeviceMaintenance;
use App\Models\Provider;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Validation\Rule;

/**
 * The data of the departure of a GPS lock to maintenance (H47), for the forms that ask for it: the departure itself and
 * the confirmation of a return (H46).
 */
trait HasMaintenanceDeparture
{
    public string $departedOn = '';

    public string $expectedReturnOn = '';

    public string $reason = '';

    public ?int $providerId = null;

    /**
     * Get the data of the departure, as it is saved.
     *
     * @return array{departed_on: string, expected_return_on: string|null, reason: string, provider_id: int|null}
     */
    protected function departureData(): array
    {
        return [
            'departed_on' => $this->departedOn,
            'expected_return_on' => $this->expectedReturnOn === '' ? null : $this->expectedReturnOn,
            'reason' => $this->reason,
            'provider_id' => $this->providerId,
        ];
    }

    /**
     * Get the validation rules of the departure. The days are compared in Lima (H47, criterion 3).
     *
     * @return array<string, array<int, mixed>>
     */
    protected function departureRules(): array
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
    protected function departureMessages(): array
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
