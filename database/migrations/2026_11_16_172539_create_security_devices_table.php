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
        Schema::create('security_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('security_device_lot_id')->constrained();
            $table->unsignedBigInteger('serial_number_scope')->default(0);
            $table->string('serial_number', 50)->index();
            $table->string('status', 20)->index();
            $table->foreignId('security_device_lot_approval_id')->nullable()->constrained();
            $table->timestamp('discarded_at')->nullable();
            $table->foreignId('discarded_by')->nullable()->constrained('users');
            $table->string('discard_reason', 255)->nullable();
            $table->string('discard_photo_path', 255)->nullable();
            $table->string('discard_thumbnail_path', 255)->nullable();
            $table->timestamp('discard_photo_purged_at')->nullable();
            $table->timestamps();

            $table->unique(['serial_number_scope', 'serial_number']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('security_devices');
    }
};
