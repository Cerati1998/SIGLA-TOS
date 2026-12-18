<?php

use Database\Seeders\CertificationSectionDeviceSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations. Give the sections of the catalog the devices of the sheet «SECCIONES INTERNAS-EXTERNAS BMK»
     * and the verifications of T145 with the deploy, which runs the migrations but not the seeders. A new database has
     * no device types yet: `DatabaseSeeder` applies them after creating the types. The automated tests skip it.
     */
    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        app(CertificationSectionDeviceSeeder::class)->run();
    }

    /**
     * Reverse the migrations. The devices stay: by then certifications may use them.
     */
    public function down(): void
    {
        //
    }
};
