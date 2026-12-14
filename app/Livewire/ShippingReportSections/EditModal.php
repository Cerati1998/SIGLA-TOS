<?php

namespace App\Livewire\ShippingReportSections;

use App\Enums\Permission;
use App\Livewire\Attributes\RequiresPermission;
use App\Livewire\Forms\ShippingReportSectionForm;
use App\Models\SecurityDeviceType;
use App\Models\ShippingReportSection;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

#[RequiresPermission(Permission::ShippingReportSectionsManage)]
class EditModal extends Component
{
    public ShippingReportSectionForm $form;

    /**
     * Open the form filled with the given section.
     */
    #[On('edit-shipping-report-section')]
    public function edit(int $shippingReportSectionId): void
    {
        $this->form->reset();
        $this->form->resetValidation();
        $this->form->setShippingReportSection(ShippingReportSection::withTrashed()->findOrFail($shippingReportSectionId));
        $this->form->openModal = true;
    }

    /**
     * Save the changes and refresh the table.
     */
    public function save(): void
    {
        $this->form->update(ShippingReportSection::withTrashed()->findOrFail($this->form->shippingReportSectionId));
        $this->form->openModal = false;

        $this->dispatch('toast', icon: 'success', title: 'Sección actualizada', text: 'Los datos de la sección se guardaron correctamente.');
        $this->dispatch('refreshDatatable');
    }

    /**
     * Render the component, with the active types of device and the one the section has, even if it was deactivated.
     */
    public function render(): View
    {
        return view('pages.shipping-report-sections.edit-modal', [
            'types' => SecurityDeviceType::withTrashed()
                ->where(fn ($types) => $types->whereNull('deleted_at')->orWhere('id', $this->form->securityDeviceTypeId))
                ->orderBy('name')
                ->pluck('name', 'id')
                ->all(),
        ]);
    }
}
