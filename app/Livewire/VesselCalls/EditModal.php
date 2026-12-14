<?php

namespace App\Livewire\VesselCalls;

use App\Enums\Permission;
use App\Livewire\Attributes\RequiresPermission;
use App\Livewire\Forms\VesselCallForm;
use App\Models\VesselCall;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

#[RequiresPermission(Permission::VesselCallsManage)]
class EditModal extends Component
{
    public VesselCallForm $form;

    /**
     * Open the form filled with the given vessel call.
     */
    #[On('edit-vessel-call')]
    public function edit(int $vesselCallId): void
    {
        $this->form->reset();
        $this->form->resetValidation();
        $this->form->setVesselCall(VesselCall::query()->with('vessel')->findOrFail($vesselCallId));
        $this->form->openModal = true;
    }

    /**
     * Save the voyage and the ETA, and refresh the table.
     */
    public function save(): void
    {
        $this->form->update(VesselCall::query()->findOrFail($this->form->vesselCallId));
        $this->form->openModal = false;

        $this->dispatch('toast', icon: 'success', title: 'Anuncio de nave actualizado', text: 'Los datos del anuncio de nave se guardaron correctamente.');
        $this->dispatch('refreshDatatable');
    }

    /**
     * Render the component.
     */
    public function render(): View
    {
        return view('pages.vessel-calls.edit-modal');
    }
}
