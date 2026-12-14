<?php

namespace App\Livewire\Vessels;

use App\Enums\Permission;
use App\Livewire\Attributes\RequiresPermission;
use App\Livewire\Forms\VesselForm;
use App\Models\Vessel;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

#[RequiresPermission(Permission::VesselsManage)]
class EditModal extends Component
{
    public VesselForm $form;

    /**
     * Open the form filled with the given vessel.
     */
    #[On('edit-vessel')]
    public function edit(int $vesselId): void
    {
        $this->form->reset();
        $this->form->resetValidation();
        $this->form->setVessel(Vessel::withTrashed()->findOrFail($vesselId));
        $this->form->openModal = true;
    }

    /**
     * Save the changes and refresh the table.
     */
    public function save(): void
    {
        $this->form->update(Vessel::withTrashed()->findOrFail($this->form->vesselId));
        $this->form->openModal = false;

        $this->dispatch('toast', icon: 'success', title: 'Nave actualizada', text: 'Los datos de la nave se guardaron correctamente.');
        $this->dispatch('refreshDatatable');
    }

    /**
     * Render the component.
     */
    public function render(): View
    {
        return view('pages.vessels.edit-modal');
    }
}
