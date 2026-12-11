<?php

use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations. Load the roles and permissions of H24 with the deploy, which runs the migrations but not the
     * seeders, and give the admin role to the users created by the seeder, so that nobody is left out (decision of the
     * user of 2026-12-10). The other users stay without a role until the admin gives them one (T119).
     */
    public function up(): void
    {
        app(RolesAndPermissionsSeeder::class)->run();

        RolesAndPermissionsSeeder::giveAdminRoleTo(DatabaseSeeder::ADMIN_EMAILS);
    }

    /**
     * Reverse the migrations. The roles stay: by then the admin may have changed them.
     */
    public function down(): void
    {
        //
    }
};
