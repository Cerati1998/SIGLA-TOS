<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. A report per trip of a lock with a unit, from its installation to its removal.
     */
    public function up(): void
    {
        Schema::create('gps_trip_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained();
            $table->foreignId('certification_id')->constrained();
            $table->foreignId('gps_device_assignment_id')->constrained();
            $table->foreignId('installation_movement_id')->constrained('gps_device_movements');
            $table->foreignId('removal_movement_id')->unique()->constrained('gps_device_movements');
            $table->string('status', 20);
            $table->unsignedInteger('request_number');
            $table->timestamp('requested_at')->nullable();
            $table->timestamp('fetched_at')->nullable();
            $table->string('failure')->nullable();
            $table->json('positions')->nullable();
            $table->json('events')->nullable();
            $table->json('draft')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('gps_trip_reports');
    }
};
