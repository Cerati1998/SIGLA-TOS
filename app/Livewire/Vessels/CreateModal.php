<?php

namespace App\Livewire\Vessels;

use App\Enums\Permission;
use App\Livewire\Attributes\RequiresPermission;
use App\Livewire\Forms\VesselForm;
use Illuminate\Contracts\View\View;
use Livewire\Component;

#[RequiresPermission(Permission::VesselsManage)]
class CreateModal extends Component
{
    public VesselForm $form;

    /**
     * Create the vessel and refresh the table. The vessel call window, when it opened this one with «Agregar», chooses
     * the new vessel with the vessel-created event (H58).
     */
    public function save(): void
    {
        $vessel = $this->form->store();
        $this->form->openModal = false;

        $this->dispatch('toast', icon: 'success', title: 'Nave creada', text: 'La nave se creó correctamente.');
        $this->dispatch('refreshDatatable');
        $this->dispatch('vessel-created', vesselId: $vessel->id);
    }

    /**
     * Forget the validation errors of a form that was closed without saving.
     */
    public function clearErrors(): void
    {
        $this->form->resetValidation();
    }

    /**
     * Render the component.
     */
    public function render(): View
    {
        return view('pages.vessels.create-modal');
    }
}
