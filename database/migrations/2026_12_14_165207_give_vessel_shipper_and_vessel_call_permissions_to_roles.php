<?php

use App\Enums\Permission;
use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission as PermissionModel;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * The permissions of the vessels (H57), the shippers (H60) and the vessel calls (H58), for the administrator and the
     * supervisor, as the other master data (assumption accepted by the user on 2026-12-14).
     *
     * @var list<Permission>
     */
    private const array PERMISSIONS = [
        Permission::VesselsManage,
        Permission::VesselsDeactivate,
        Permission::ShippersManage,
        Permission::ShippersDeactivate,
        Permission::VesselCallsManage,
    ];

    /**
     * Create the permissions and give them to the roles that already exist. The seeder of H24 only builds the roles
     * that are missing, so it would leave them out.
     */
    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $permission) {
            PermissionModel::findOrCreate($permission->value, 'web');
        }

        $names = array_map(fn (Permission $permission): string => $permission->value, self::PERMISSIONS);

        foreach (['admin', 'supervisor'] as $key) {
            Role::query()->where('key', $key)->first()?->givePermissionTo($names);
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
