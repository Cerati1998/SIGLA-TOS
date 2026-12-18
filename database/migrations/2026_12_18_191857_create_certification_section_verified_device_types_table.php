<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. Each row limits a checkpoint section of verification to a security device type of the
     * sections it verifies (T145): only the series of those types are shown. Without rows, it shows all of them.
     */
    public function up(): void
    {
        Schema::create('certification_section_verified_device_types', function (Blueprint $table) {
            $table->foreignId('checkpoint_section_id')->constrained('certification_sections', indexName: 'section_verified_types_section_foreign');
            $table->foreignId('security_device_type_id')->constrained(indexName: 'section_verified_types_type_foreign');

            $table->primary(['checkpoint_section_id', 'security_device_type_id'], 'section_verified_types_primary');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('certification_section_verified_device_types');
    }
};
