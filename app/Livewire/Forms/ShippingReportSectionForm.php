<?php

namespace App\Livewire\Forms;

use App\Models\ShippingReportSection;
use App\Services\ShippingReportSectionOrder;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Form;

class ShippingReportSectionForm extends Form
{
    public bool $openModal = false;

    #[Locked]
    public ?int $shippingReportSectionId = null;

    public string $name = '';

    public ?int $securityDeviceTypeId = null;

    /**
     * Fill the form with the section being edited.
     */
    public function setShippingReportSection(ShippingReportSection $section): void
    {
        $this->shippingReportSectionId = $section->id;
        $this->name = $section->name;
        $this->securityDeviceTypeId = $section->security_device_type_id;
    }

    /**
     * Get the validation rules of the form (criteria 1 and 2). Only an active type can be chosen; a section keeps the
     * type it has even if that type was deactivated afterwards.
     *
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        $currentTypeId = $this->shippingReportSectionId === null
            ? null
            : ShippingReportSection::withTrashed()->whereKey($this->shippingReportSectionId)->value('security_device_type_id');

        return [
            'name' => ['required', 'string', 'max:100', Rule::unique(ShippingReportSection::class)->ignore($this->shippingReportSectionId)],
            'securityDeviceTypeId' => ['required', 'integer', Rule::exists('security_device_types', 'id')->where(
                fn ($query) => $query->whereNull('deleted_at')->when($currentTypeId !== null, fn ($query) => $query->orWhere('id', $currentTypeId)),
            )],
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
            'securityDeviceTypeId' => 'tipo de dispositivo',
        ];
    }

    /**
     * Create the section at the end of the order (criterion 4).
     */
    public function store(ShippingReportSectionOrder $order): void
    {
        $this->name = trim($this->name);

        $this->validate();

        ShippingReportSection::create([
            'name' => $this->name,
            'security_device_type_id' => $this->securityDeviceTypeId,
            'sort_order' => $order->nextPosition(),
        ]);
    }

    /**
     * Save the name and the type of the given section.
     */
    public function update(ShippingReportSection $section): void
    {
        $this->name = trim($this->name);

        $this->validate();

        $section->update([
            'name' => $this->name,
            'security_device_type_id' => $this->securityDeviceTypeId,
        ]);
    }
}
