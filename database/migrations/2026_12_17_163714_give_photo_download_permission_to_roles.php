<?php

use App\Enums\Permission;
use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission as PermissionModel;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * The roles that get the permission of T142, by the key of the role: the ones that already see the assignments.
     *
     * @var list<string>
     */
    private const array ROLES = ['admin', 'supervisor', 'certified_inspector'];

    /**
     * Create the permission to download the photos of an assignment and give it to the roles that already exist. The
     * seeder of H24 only builds the roles that are missing, so it would leave it out.
     */
    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        PermissionModel::findOrCreate(Permission::CertificationsDownloadPhotos->value, 'web');

        foreach (self::ROLES as $key) {
            Role::query()->where('key', $key)->first()?->givePermissionTo(Permission::CertificationsDownloadPhotos->value);
        }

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
