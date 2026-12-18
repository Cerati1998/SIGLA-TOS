<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Give each announcement the branch where it was received (T143), so its lots and devices count in the stock of that
     * branch. The announcements that already exist take the branch of the user who registered them, or the first branch
     * if that user has none; then the column becomes required.
     */
    public function up(): void
    {
        Schema::table('security_device_announcements', function (Blueprint $table) {
            $table->foreignId('branch_id')->nullable()->after('id')->constrained();
        });

        DB::table('security_device_announcements')->update([
            'branch_id' => DB::table('users')
                ->select('users.branch_id')
                ->whereColumn('users.id', 'security_device_announcements.created_by'),
        ]);

        $firstBranchId = DB::table('branches')->orderBy('id')->value('id');

        if ($firstBranchId !== null) {
            DB::table('security_device_announcements')->whereNull('branch_id')->update(['branch_id' => $firstBranchId]);
        }

        Schema::table('security_device_announcements', function (Blueprint $table) {
            $table->foreignId('branch_id')->nullable(false)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('security_device_announcements', function (Blueprint $table) {
            $table->dropConstrainedForeignId('branch_id');
        });
    }
};
