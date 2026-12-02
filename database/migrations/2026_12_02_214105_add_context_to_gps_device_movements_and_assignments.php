<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. The assignments made before take the id their device has now in the monitoring platform.
     */
    public function up(): void
    {
        Schema::table('gps_device_assignments', function (Blueprint $table) {
            $table->unsignedBigInteger('monitoring_asset_id')->nullable()->after('kit_dispatch_id');
        });

        DB::table('gps_device_assignments')->update([
            'monitoring_asset_id' => DB::raw('(select gps_devices.monitoring_asset_id from gps_devices where gps_devices.id = gps_device_assignments.gps_device_id)'),
        ]);

        Schema::table('gps_device_movements', function (Blueprint $table) {
            $table->string('origin', 20)->nullable()->after('to_status');
            $table->foreignId('certification_id')->nullable()->after('origin')->constrained();
            $table->foreignId('checkpoint_id')->nullable()->after('certification_id')->constrained();
            $table->string('reason', 500)->nullable()->after('checkpoint_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('gps_device_movements', function (Blueprint $table) {
            $table->dropConstrainedForeignId('checkpoint_id');
            $table->dropConstrainedForeignId('certification_id');
            $table->dropColumn(['origin', 'reason']);
        });

        Schema::table('gps_device_assignments', function (Blueprint $table) {
            $table->dropColumn('monitoring_asset_id');
        });
    }
};
