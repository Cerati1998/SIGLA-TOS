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
        Schema::create('certifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained();
            $table->string('source', 10)->default('api');
            $table->string('gate_out_request_reference', 50);
            $table->string('booking', 50);
            $table->string('container', 50);
            $table->string('client', 255)->nullable();
            $table->string('product', 255)->nullable();
            $table->timestamp('pickup_at')->nullable();
            $table->foreignId('shipping_line_id')->constrained();
            $table->foreignId('shipper_id')->nullable()->constrained();
            $table->foreignId('vessel_call_id')->nullable()->constrained('vessel_calls');
            $table->foreignId('carrier_id')->nullable()->constrained();
            $table->foreignId('driver_id')->nullable()->constrained();
            $table->foreignId('tractor_id')->nullable()->constrained('vehicles');
            $table->foreignId('semi_trailer_id')->nullable()->constrained('vehicles');
            $table->foreignId('kit_id')->index()->constrained();
            $table->string('inspection_sheet_code', 50)->nullable()->unique();
            $table->foreignId('yard_zone_id')->constrained();
            $table->foreignId('certified_by')->constrained('users');
            $table->dateTime('started_at');
            $table->dateTime('closed_at')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users');
            $table->timestamp('annulled_at')->nullable();
            $table->foreignId('annulled_by')->nullable()->constrained('users');
            $table->string('annulment_reason', 500)->nullable();
            $table->string('kit_decision', 20)->nullable();
            $table->timestamps();

            $table->unique(['source', 'gate_out_request_reference']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('certifications');
    }
};
