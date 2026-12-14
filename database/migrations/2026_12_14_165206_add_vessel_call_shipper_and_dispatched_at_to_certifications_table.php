<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Link each certification to the vessel call of its gate out request (H58) and to its shipper (H60), and keep the
     * date the unit left the depot (H60). The three come from SIGLA 1.0 and are null in the certifications made before.
     */
    public function up(): void
    {
        Schema::table('certifications', function (Blueprint $table) {
            $table->foreignId('vessel_call_id')->nullable()->after('shipping_line_id')->constrained('vessel_calls');
            $table->foreignId('shipper_id')->nullable()->after('vessel_call_id')->constrained('shippers');
            $table->dateTime('dispatched_at')->nullable()->after('product');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('certifications', function (Blueprint $table) {
            $table->dropConstrainedForeignId('vessel_call_id');
            $table->dropConstrainedForeignId('shipper_id');
            $table->dropColumn('dispatched_at');
        });
    }
};
