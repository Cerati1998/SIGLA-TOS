<?php

use App\Enums\Permission;
use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission as PermissionModel;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * The permissions of H60 and the roles that get them, by the key of the role: the administrator and the supervisor,
     * as the other master data of H24 (H60, assumption 4).
     *
     * @var array<string, list<Permission>>
     */
    private const array ROLES = [
        'admin' => [Permission::ShippersManage, Permission::ShippersDeactivate],
        'supervisor' => [Permission::ShippersManage, Permission::ShippersDeactivate],
    ];

    /**
     * Create the permissions of the shippers and give them to the roles that already exist. The seeder of H24 only
     * builds the roles that are missing, so it would leave them out.
     */
    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach ([Permission::ShippersManage, Permission::ShippersDeactivate] as $permission) {
            PermissionModel::findOrCreate($permission->value, 'web');
        }

        foreach (self::ROLES as $key => $permissions) {
            Role::query()->where('key', $key)->first()?->givePermissionTo(array_map(fn (Permission $permission): string => $permission->value, $permissions));
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Reverse the migrations. The permissions stay: by then the admin may have given them to other roles.
     */
    public function down(): void
    {
        //
    }
};
