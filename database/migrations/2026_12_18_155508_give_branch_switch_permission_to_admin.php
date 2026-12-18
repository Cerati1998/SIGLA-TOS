<?php

use App\Enums\Permission;
use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission as PermissionModel;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * Create the permission to change the branch of the session (T144) and give it to the administrator, the only role
     * that works in other branches for now. The seeder of H24 only builds the roles that are missing, so it would leave
     * it out.
     */
    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        PermissionModel::findOrCreate(Permission::BranchesSwitch->value, 'web');
        Role::query()->where('key', Role::ADMIN)->first()?->givePermissionTo(Permission::BranchesSwitch->value);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Reverse the migrations. The permission stays: by then the admin may have given it to other roles.
     */
    public function down(): void
    {
        //
    }
};
