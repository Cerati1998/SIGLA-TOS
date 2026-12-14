<?php

namespace App\Livewire\VesselCalls;

use App\Enums\Permission;
use App\Livewire\Attributes\RequiresPermission;
use App\Livewire\Forms\VesselCallForm;
use Illuminate\Contracts\View\View;
use Livewire\Component;

#[RequiresPermission(Permission::VesselCallsManage)]
class CreateModal extends Component
{
    public VesselCallForm $form;

    /**
     * Create the vessel call and refresh the table.
     */
    public function save(): void
    {
        $this->form->store();
        $this->form->openModal = false;

        $this->dispatch('toast', icon: 'success', title: 'Anuncio de nave creado', text: 'El anuncio de nave se creó correctamente.');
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
     * Render the component.
     */
    public function render(): View
    {
        return view('pages.vessel-calls.create-modal');
    }
}
