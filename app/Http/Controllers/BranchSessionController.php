<?php

namespace App\Http\Controllers;

use App\Actions\Session\StoreCompanyAndBranchInSession;
use App\Models\Branch;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class BranchSessionController extends Controller
{
    /**
     * Show the active branches to choose the one to work in, with the branch of the session marked (T144).
     */
    public function edit(): View
    {
        return view('pages.branches.choose', [
            'branches' => Branch::query()->orderBy('name')->get(['id', 'code', 'name']),
            'currentBranchId' => Branch::currentId(),
        ]);
    }

    /**
     * Work in the chosen branch from now on, and go back to Inicio saying so (T144). A deactivated branch is not found.
     */
    public function update(Branch $branch, StoreCompanyAndBranchInSession $storeInSession): RedirectResponse
    {
        $storeInSession->switchTo($branch);

        return to_route('intranet.dashboard')->with('toast', [
            'icon' => 'success',
            'title' => 'Sucursal cambiada',
            'text' => "Ahora trabajas en {$branch->name}.",
        ]);
    }
}
