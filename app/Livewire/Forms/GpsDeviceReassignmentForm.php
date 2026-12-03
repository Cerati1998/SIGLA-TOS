<?php

namespace App\Livewire\Forms;

use App\Actions\GpsDevices\ReassignGpsDevice;
use App\Models\GpsDevice;
use App\Models\GpsDeviceAssignment;
use App\Models\User;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Form;

/**
 * The replacement of the GPS lock of a kit by another one (H48).
 */
class GpsDeviceReassignmentForm extends Form
{
    public bool $openModal = false;

    /**
     * The assignment of the lock that leaves, so that a later trip of the same lock is not taken for this one.
     */
    #[Locked]
    public ?int $assignmentId = null;

    public ?int $replacementId = null;

    public string $reason = '';

    /**
     * Fix the assignment whose lock leaves.
     */
    public function setAssignment(GpsDeviceAssignment $assignment): void
    {
        $this->assignmentId = $assignment->id;
    }

    /**
     * Replace the lock.
     */
    public function save(ReassignGpsDevice $reassignGpsDevice, User $user): GpsDeviceAssignment
    {
        $this->reason = trim($this->reason);
        $this->validate();

        try {
            return $reassignGpsDevice->handle(
                GpsDeviceAssignment::query()->findOrFail($this->assignmentId),
                GpsDevice::withTrashed()->findOrFail($this->replacementId),
                $this->reason,
                $user,
            );
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages(array_filter([
                'form.gpsDeviceId' => $exception->errors()['gpsDevice'] ?? [],
                'form.replacementId' => $exception->errors()['replacement'] ?? [],
            ]));
        }
    }

    /**
     * Get the validation rules of the form.
     *
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        return [
            'replacementId' => ['required', 'integer', Rule::exists(GpsDevice::class, 'id')],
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
            'replacementId.required' => 'Elige el candado que entra.',
            'replacementId.exists' => 'Elige el candado que entra.',
            'reason.required' => 'Escribe el motivo de la reasignación.',
            'reason.max' => 'El motivo puede tener hasta 500 caracteres.',
        ];
    }
}
