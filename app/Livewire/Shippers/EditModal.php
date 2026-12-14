<?php

namespace App\Livewire\Shippers;

use App\Enums\Permission;
use App\Livewire\Attributes\RequiresPermission;
use App\Livewire\Forms\ShipperForm;
use App\Models\Shipper;
use App\Services\SunatService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

#[RequiresPermission(Permission::ShippersManage)]
class EditModal extends Component
{
    public ShipperForm $form;

    /**
     * Open the form filled with the given shipper.
     */
    #[On('edit-shipper')]
    public function edit(int $shipperId): void
    {
        $this->form->reset();
        $this->form->resetValidation();
        $this->form->setShipper(Shipper::withTrashed()->findOrFail($shipperId));
        $this->form->openModal = true;
    }

    /**
     * Look up the RUC and fill in the data the service finds.
     */
    public function lookup(SunatService $sunat, bool $force = false): void
    {
        $this->form->lookup($sunat, $force);
    }

    /**
     * Save the changes and refresh the table.
     */
    public function save(): void
    {
        $this->form->update(Shipper::withTrashed()->findOrFail($this->form->shipperId));
        $this->form->openModal = false;

        $this->dispatch('toast', icon: 'success', title: 'Embarcador actualizado', text: 'Los datos del embarcador se guardaron correctamente.');
        $this->dispatch('refreshDatatable');
    }

    /**
     * Render the component.
     */
    public function render(): View
    {
        return view('pages.shippers.edit-modal');
    }
}
