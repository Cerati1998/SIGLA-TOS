<?php

namespace App\Livewire\Workers;

use App\Enums\Permission;
use App\Livewire\Attributes\RequiresPermission;
use App\Livewire\Forms\WorkerForm;
use App\Services\SunatService;
use Illuminate\Contracts\View\View;
use Livewire\Component;

#[RequiresPermission(Permission::WorkersManage)]
class CreateModal extends Component
{
    public WorkerForm $form;

    /**
     * Look up the DNI and fill in the name the service finds.
     */
    public function lookup(SunatService $sunat, bool $force = false): void
    {
        $this->form->lookup($sunat, $force);
    }

    /**
     * Create the worker and refresh the table.
     */
    public function save(): void
    {
        $this->form->store();
        $this->form->reset();

        $this->dispatch('toast', icon: 'success', title: 'Trabajador creado', text: 'El trabajador se creó correctamente.');
        $this->dispatch('refreshDatatable');
    }

    /**
     * Forget the validation errors and the lookup of a form that was closed without saving.
     */
    public function clearErrors(): void
    {
        $this->form->resetValidation();
        $this->form->reset('lookedUpDocument');
    }

    /**
     * Render the component.
     */
    public function render(): View
    {
        return view('pages.workers.create-modal');
    }
}
