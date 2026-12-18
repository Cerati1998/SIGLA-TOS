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
        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->string('ruc', 11)->unique();
            $table->string('business_name');
            $table->string('trade_name')->nullable();
            $table->string('address');
            $table->string('ubigeo');
            $table->string('logo_path')->nullable();
            $table->string('detraction_account')->nullable();
            $table->text('invoice_header')->nullable();
            $table->text('invoice_footer')->nullable();
            $table->string('sol_user')->nullable();
            $table->text('sol_pass')->nullable();
            $table->string('client_id')->nullable();
            $table->text('client_secret')->nullable();
            $table->text('certificate')->nullable();
            $table->boolean('production')->default(false);
            $table->unsignedSmallInteger('photo_retention_days')->nullable();
            $table->unsignedSmallInteger('certification_time_limit_minutes')->default(45);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('companies');
    }
};
