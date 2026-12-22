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
        foreach (['certification_photos', 'checkpoint_photos'] as $photos) {
            Schema::table($photos, function (Blueprint $table) {
                $table->uuid('upload_id')->nullable()->unique()->after('id');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['certification_photos', 'checkpoint_photos'] as $photos) {
            Schema::table($photos, function (Blueprint $table) {
                $table->dropUnique(['upload_id']);
                $table->dropColumn('upload_id');
            });
        }
    }
};
