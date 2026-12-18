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
        Schema::create('gps_device_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained();
            $table->foreignId('gps_device_id')->constrained();
            $table->foreignId('gps_device_assignment_id')->nullable()->constrained();
            $table->foreignId('gps_device_maintenance_id')->nullable()->constrained();
            $table->string('type', 30);
            $table->string('from_status', 20);
            $table->string('to_status', 20);
            $table->string('origin', 20)->nullable();
            $table->foreignId('certification_id')->nullable()->constrained();
            $table->foreignId('checkpoint_id')->nullable()->constrained();
            $table->string('reason', 500)->nullable();
            $table->foreignId('user_id')->constrained();
            $table->timestamp('created_at')->nullable();

            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('gps_device_movements');
    }
};
