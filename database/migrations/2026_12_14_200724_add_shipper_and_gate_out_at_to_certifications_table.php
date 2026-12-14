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
        Schema::table('certifications', function (Blueprint $table) {
            $table->foreignId('shipper_id')->nullable()->after('shipping_line_id')->constrained();
            $table->timestamp('gate_out_at')->nullable()->after('product');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('certifications', function (Blueprint $table) {
            $table->dropConstrainedForeignId('shipper_id');
            $table->dropColumn('gate_out_at');
        });
    }
};
