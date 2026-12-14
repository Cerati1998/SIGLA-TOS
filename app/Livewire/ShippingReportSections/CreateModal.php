<?php

namespace App\Livewire\ShippingReportSections;

use App\Enums\Permission;
use App\Livewire\Attributes\RequiresPermission;
use App\Livewire\Forms\ShippingReportSectionForm;
use App\Models\SecurityDeviceType;
use App\Services\ShippingReportSectionOrder;
use Illuminate\Contracts\View\View;
use Livewire\Component;

#[RequiresPermission(Permission::ShippingReportSectionsManage)]
class CreateModal extends Component
{
    public ShippingReportSectionForm $form;

    /**
     * Create the section at the end of the order and refresh the table.
     */
    public function save(ShippingReportSectionOrder $order): void
    {
        $this->form->store($order);
        $this->form->openModal = false;

        $this->dispatch('toast', icon: 'success', title: 'Sección creada', text: 'Quedó al final del orden.');
        $this->dispatch('refreshDatatable');
    }

    /**
     * Forget the validation errors of a form that was closed without saving.
     */
    public function clearErrors(): void
    {
        $this->form->resetValidation();
    }

    /**
     * Render the component, with the active types of device to choose from.
     */
    public function render(): View
    {
        return view('pages.shipping-report-sections.create-modal', [
            'types' => SecurityDeviceType::query()->orderBy('name')->pluck('name', 'id')->all(),
        ]);
    }
}
