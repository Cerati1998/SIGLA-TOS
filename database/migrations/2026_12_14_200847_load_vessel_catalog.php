<?php

use Database\Seeders\VesselSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Load the vessels of SIGLA 1.0 (H57) with the deploy, which runs the migrations but not the seeders. The automated
     * tests skip it: they build their own vessels.
     */
    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        app(VesselSeeder::class)->run();
    }

    /**
     * Reverse the migrations. The vessels stay: by then the assignments may use them.
     */
    public function down(): void
    {
        //
    }
};
