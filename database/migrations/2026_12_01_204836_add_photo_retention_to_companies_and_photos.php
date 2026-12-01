<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. How many days the company keeps the photos of evidence, empty for 730 (H43), and when each
     * photo was purged from the S3 of SILO: the record stays, without its files, to show «Foto vencida».
     */
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->unsignedSmallInteger('photo_retention_days')->nullable()->after('production');
        });

        Schema::table('certification_photos', function (Blueprint $table) {
            $table->timestamp('purged_at')->nullable()->after('superseded_by_replacement_id');
        });

        Schema::table('checkpoint_photos', function (Blueprint $table) {
            $table->timestamp('purged_at')->nullable()->after('uploaded_by');
        });

        Schema::table('checkpoints', function (Blueprint $table) {
            $table->timestamp('container_photo_purged_at')->nullable()->after('container_photo_at');
        });

        Schema::table('security_devices', function (Blueprint $table) {
            $table->timestamp('discard_photo_purged_at')->nullable()->after('discard_thumbnail_path');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('security_devices', function (Blueprint $table) {
            $table->dropColumn('discard_photo_purged_at');
        });

        Schema::table('checkpoints', function (Blueprint $table) {
            $table->dropColumn('container_photo_purged_at');
        });

        Schema::table('checkpoint_photos', function (Blueprint $table) {
            $table->dropColumn('purged_at');
        });

        Schema::table('certification_photos', function (Blueprint $table) {
            $table->dropColumn('purged_at');
        });

        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn('photo_retention_days');
        });
    }
};
