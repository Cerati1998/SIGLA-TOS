<?php

namespace App\Livewire\Forms;

use App\Enums\VesselType;
use App\Models\Vessel;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Form;

class VesselForm extends Form
{
    public bool $openModal = false;

    #[Locked]
    public ?int $vesselId = null;

    public string $name = '';

    public string $type = '';

    public string $imoNumber = '';

    public string $callSign = '';

    /**
     * Fill the form with the vessel being edited.
     */
    public function setVessel(Vessel $vessel): void
    {
        $this->vesselId = $vessel->id;
        $this->name = $vessel->name;
        $this->type = $vessel->type->value ?? '';
        $this->imoNumber = $vessel->imo_number ?? '';
        $this->callSign = $vessel->call_sign ?? '';
    }

    /**
     * Get the validation rules of the form (criteria 1, 2 and 9).
     *
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique(Vessel::class)->ignore($this->vesselId)],
            'type' => ['nullable', Rule::enum(VesselType::class)],
            'imoNumber' => ['nullable', 'digits:7', Rule::unique(Vessel::class, 'imo_number')->ignore($this->vesselId)],
            'callSign' => ['nullable', 'alpha_num:ascii', 'max:7'],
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
            'name' => 'nombre',
            'type' => 'tipo de nave',
            'imoNumber' => 'número IMO',
            'callSign' => 'call sign',
        ];
    }

    /**
     * Create the vessel.
     */
    public function store(): Vessel
    {
        $this->validateNormalized();

        return Vessel::create($this->vesselAttributes());
    }

    /**
     * Save the changes to the given vessel.
     */
    public function update(Vessel $vessel): void
    {
        $this->validateNormalized();

        $vessel->update($this->vesselAttributes());
    }

    /**
     * Validate the fields as they will be stored, so that `Maersk  Jalan` and `MAERSK JALAN` count as the same vessel.
     */
    private function validateNormalized(): void
    {
        $this->name = Vessel::normalizeName($this->name);
        $this->imoNumber = trim($this->imoNumber);
        $this->callSign = Str::upper(trim($this->callSign));

        $this->validate();
    }

    /**
     * Get the columns of the vessel that this form writes. An empty optional field is kept as null.
     *
     * @return array<string, string|null>
     */
    private function vesselAttributes(): array
    {
        return [
            'name' => $this->name,
            'type' => $this->type === '' ? null : $this->type,
            'imo_number' => $this->imoNumber === '' ? null : $this->imoNumber,
            'call_sign' => $this->callSign === '' ? null : $this->callSign,
        ];
    }
}
