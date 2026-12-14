<?php

namespace App\Livewire\Forms;

use App\Models\VesselCall;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Form;

class VesselCallForm extends Form
{
    public bool $openModal = false;

    #[Locked]
    public ?int $vesselCallId = null;

    /**
     * The vessel of the call. It is chosen when the call is created; afterwards only the voyage and the ETA change
     * (criterion 4).
     */
    public ?int $vesselId = null;

    #[Locked]
    public string $vesselName = '';

    public string $voyage = '';

    /**
     * The ETA as the date field sends it (AAAA-MM-DD), or empty.
     */
    public string $eta = '';

    /**
     * Fill the form with the vessel call being edited.
     */
    public function setVesselCall(VesselCall $vesselCall): void
    {
        $this->vesselCallId = $vesselCall->id;
        $this->vesselId = $vesselCall->vessel_id;
        $this->vesselName = $vesselCall->vessel->name;
        $this->voyage = $vesselCall->voyage;
        $this->eta = $vesselCall->eta?->toDateString() ?? '';
    }

    /**
     * Get the validation rules of the form (criteria 2 and 3). The vessel must be active when the call is created.
     *
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        return [
            'vesselId' => ['required', 'integer', Rule::exists('vessels', 'id')->whereNull('deleted_at')],
            'voyage' => ['required', 'string', 'max:30', Rule::unique('vessel_calls', 'voyage')->where('vessel_id', $this->vesselId)->ignore($this->vesselCallId)],
            'eta' => ['nullable', 'date_format:Y-m-d'],
        ];
    }

    /**
     * Get the messages that are not the default ones.
     *
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'voyage.unique' => 'Esta nave ya tiene un anuncio con ese viaje.',
        ];
    }

    /**
     * Get the names of the fields in the validation messages.
     *
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'vesselId' => 'nave',
            'voyage' => 'viaje',
            'eta' => 'ETA',
        ];
    }

    /**
     * Create the vessel call.
     */
    public function store(): void
    {
        $this->voyage = VesselCall::normalizeVoyage($this->voyage);

        $this->validate();

        VesselCall::create([
            'vessel_id' => $this->vesselId,
            'voyage' => $this->voyage,
            'eta' => $this->eta === '' ? null : $this->eta,
        ]);
    }

    /**
     * Save the voyage and the ETA of the given vessel call. Its vessel does not change, even if it was deactivated since.
     */
    public function update(VesselCall $vesselCall): void
    {
        $this->vesselId = $vesselCall->vessel_id;
        $this->voyage = VesselCall::normalizeVoyage($this->voyage);

        $this->validate([
            'voyage' => $this->rules()['voyage'],
            'eta' => $this->rules()['eta'],
        ]);

        $vesselCall->update([
            'voyage' => $this->voyage,
            'eta' => $this->eta === '' ? null : $this->eta,
        ]);
    }
}
