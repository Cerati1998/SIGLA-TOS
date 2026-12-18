<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create the vessel calls (H58): the arrival of a vessel on a voyage, with its ETA.
     */
    public function up(): void
    {
        Schema::create('vessel_calls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained();
            $table->foreignId('vessel_id')->constrained('vessels');
            $table->string('voyage', 30);
            $table->date('eta')->nullable()->index();
            $table->timestamps();

            $table->unique(['vessel_id', 'voyage', 'branch_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vessel_calls');
    }
};
