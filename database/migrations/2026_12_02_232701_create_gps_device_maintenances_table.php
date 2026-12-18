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
        Schema::create('gps_device_maintenances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained();
            $table->foreignId('gps_device_id')->constrained();
            $table->foreignId('provider_id')->nullable()->constrained();
            $table->date('departed_on');
            $table->date('expected_return_on')->nullable();
            $table->string('reason', 500);
            $table->foreignId('departed_by')->constrained('users');
            $table->date('returned_on')->nullable();
            $table->string('return_notes', 500)->nullable();
            $table->foreignId('returned_by')->nullable()->constrained('users');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('gps_device_maintenances');
    }
};
