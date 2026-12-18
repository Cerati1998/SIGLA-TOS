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
        Schema::create('gps_device_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gps_device_id')->constrained();
            $table->string('destination', 20);
            $table->foreignId('kit_id')->nullable()->constrained();
            $table->foreignId('kit_dispatch_id')->nullable()->constrained();
            $table->unsignedBigInteger('monitoring_asset_id')->nullable();
            $table->timestamp('released_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('gps_device_assignments');
    }
};
