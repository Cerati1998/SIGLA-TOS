<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Link each certification to the vessel call of its gate out request (H58). It comes from SIGLA 1.0 and is null in
     * the certifications made before.
     */
    public function up(): void
    {
        Schema::table('certifications', function (Blueprint $table) {
            $table->foreignId('vessel_call_id')->nullable()->after('shipping_line_id')->constrained('vessel_calls');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('certifications', function (Blueprint $table) {
            $table->dropConstrainedForeignId('vessel_call_id');
        });
    }
};
