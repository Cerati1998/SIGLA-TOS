<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('gps_device_movements', function (Blueprint $table) {
            $table->foreignId('gps_device_maintenance_id')->nullable()->after('gps_device_assignment_id')->constrained();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('gps_device_movements', function (Blueprint $table) {
            $table->dropConstrainedForeignId('gps_device_maintenance_id');
        });
    }
};
