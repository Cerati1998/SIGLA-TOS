<?php

namespace App\Http\Controllers;

use App\Models\Role;
use Illuminate\Contracts\View\View;

class RoleController extends Controller
{
    /**
     * Show the screen to change the name and the permissions of a role (H24, criterion 3).
     */
    public function edit(Role $role): View
    {
        return view('pages.roles.edit', ['role' => $role]);
    }
}
