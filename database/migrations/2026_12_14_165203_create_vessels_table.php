<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create the catalog of vessels (H57): their name, written in capitals with single spaces, and, when they are known,
     * their kind, their IMO number and their call sign (asked by the user on 2026-12-14). The assignment registers a
     * vessel with only its name, so the other three are optional.
     */
    public function up(): void
    {
        Schema::create('vessels', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('type', 20)->nullable();
            $table->string('imo_number', 7)->nullable()->unique();
            $table->string('call_sign', 10)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vessels');
    }
};
