<?php

namespace App\Actions\Roles;

use App\Enums\Permission;
use App\Models\Role;
use Illuminate\Support\Facades\DB;

class SaveRole
{
    /**
     * Create the role, or rename the given one, and leave it with exactly these permissions (H24, criterion 3). The
     * admin role always keeps the permissions to manage users and roles, so that nobody is left out (criterion 5).
     *
     * @param  list<Permission>  $permissions
     */
    public function handle(?Role $role, string $name, array $permissions): Role
    {
        return DB::transaction(function () use ($role, $name, $permissions): Role {
            $role ??= new Role(['guard_name' => 'web']);
            $role->name = $name;
            $role->save();

            if ($role->isAdmin()) {
                $permissions = [...$permissions, ...Role::ADMIN_FIXED_PERMISSIONS];
            }

            $role->syncPermissions(array_values(array_unique(array_map(fn (Permission $permission): string => $permission->value, $permissions))));

            return $role;
        });
    }
}
