<?php

namespace App\Livewire\Forms;

use App\Concerns\LooksUpDocuments;
use App\Models\Identity;
use App\Models\Shipper;
use App\Services\SunatLookupResult;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Form;

class ShipperForm extends Form
{
    use LooksUpDocuments;

    /**
     * The digits of a RUC.
     */
    public const int RUC_DIGITS = 11;

    public bool $openModal = false;

    #[Locked]
    public ?int $shipperId = null;

    /**
     * A shipper is always identified by its RUC.
     */
    #[Locked]
    public string $identityId = Identity::RUC;

    public string $documentNumber = '';

    public string $businessName = '';

    public string $address = '';

    public string $email = '';

    public string $phone = '';

    /**
     * Fill the form with the shipper being edited.
     */
    public function setShipper(Shipper $shipper): void
    {
        $this->shipperId = $shipper->id;
        $this->documentNumber = $shipper->document_number;
        $this->businessName = $shipper->business_name;
        $this->address = (string) $shipper->address;
        $this->email = (string) $shipper->email;
        $this->phone = (string) $shipper->phone;
        $this->rememberLookedUpDocument();
    }

    /**
     * Get the validation rules of the form.
     *
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        $rules = $this->lookupRules();

        $rules['documentNumber'][] = Rule::unique(Shipper::class, 'document_number')
            ->where('identity_id', Identity::RUC)
            ->ignore($this->shipperId);

        return [
            ...$rules,
            'businessName' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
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
            'documentNumber.digits' => 'El RUC debe tener :digits dígitos.',
            'documentNumber.unique' => 'Ya existe un embarcador con este RUC, aunque esté desactivado.',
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
            'documentNumber' => 'RUC',
            'businessName' => 'razón social',
            'address' => 'dirección',
            'email' => 'correo electrónico',
            'phone' => 'teléfono',
        ];
    }

    /**
     * Create the shipper.
     */
    public function store(): void
    {
        $this->validateTrimmed();

        Shipper::query()->create($this->shipperAttributes());
    }

    /**
     * Save the changes to the given shipper.
     */
    public function update(Shipper $shipper): void
    {
        $this->validateTrimmed();

        $shipper->update($this->shipperAttributes());
    }

    /**
     * Get the rules that check the format of the RUC, the ones checked before looking it up.
     *
     * @return array<string, array<int, mixed>>
     */
    protected function lookupRules(): array
    {
        return [
            'documentNumber' => ['required', 'string', 'digits:'.self::RUC_DIGITS],
        ];
    }

    /**
     * Put the business name and the address the service found in the form.
     */
    protected function fillFromLookup(SunatLookupResult $result): void
    {
        $this->businessName = (string) $result->data['business_name'];
        $this->address = $result->data['address'] ?? $this->address;
    }

    /**
     * Validate the data as it will be stored, without spaces around it.
     */
    private function validateTrimmed(): void
    {
        foreach (['documentNumber', 'businessName', 'address', 'email', 'phone'] as $field) {
            $this->{$field} = trim($this->{$field});
        }

        $this->validate();
    }

    /**
     * Get the columns of the shipper that this form writes.
     *
     * @return array{identity_id: string, document_number: string, business_name: string, address: string|null, email: string|null, phone: string|null}
     */
    private function shipperAttributes(): array
    {
        return [
            'identity_id' => Identity::RUC,
            'document_number' => $this->documentNumber,
            'business_name' => $this->businessName,
            'address' => $this->address === '' ? null : $this->address,
            'email' => $this->email === '' ? null : $this->email,
            'phone' => $this->phone === '' ? null : $this->phone,
        ];
    }
}
