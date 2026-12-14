<?php

use Database\Seeders\ShippingReportSectionSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The sections of the report the shipping line asks for (H61): each one is a column of the GWF report (H59) and takes
     * from the kit one device of its type. They load with the deploy, which runs the migrations but not the seeders; the
     * automated tests skip them and build their own.
     */
    public function up(): void
    {
        Schema::create('shipping_report_sections', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->foreignId('security_device_type_id')->constrained('security_device_types');
            $table->unsignedSmallInteger('sort_order')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        if (! app()->runningUnitTests()) {
            app(ShippingReportSectionSeeder::class)->run();
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shipping_report_sections');
    }
};
