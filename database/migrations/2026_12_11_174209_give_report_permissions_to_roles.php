<?php

use App\Enums\Permission;
use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission as PermissionModel;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * The permissions of E11 (H54 to H56) and the roles that get them, by the key of the role (decision of the user of
     * 2026-12-11): the dashboard and the report of certifications for the administrator and the supervisor, and the
     * report of kit dispatches also for the warehouse user.
     *
     * @var array<string, list<Permission>>
     */
    private const array ROLES = [
        'admin' => [Permission::DashboardView, Permission::ReportsCertificationsView, Permission::ReportsKitDispatchesView],
        'supervisor' => [Permission::DashboardView, Permission::ReportsCertificationsView, Permission::ReportsKitDispatchesView],
        'warehouse' => [Permission::ReportsKitDispatchesView],
    ];

    /**
     * Create the permissions of the reports and the dashboard and give them to the roles that already exist. The seeder
     * of H24 only builds the roles that are missing, so it would leave them out.
     */
    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach ([Permission::DashboardView, Permission::ReportsCertificationsView, Permission::ReportsKitDispatchesView] as $permission) {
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
