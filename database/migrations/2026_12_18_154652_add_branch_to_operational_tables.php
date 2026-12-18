<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The operational records that keep their own branch (T144), in the order they are filled: a checkpoint, a
     * reinspection and a GPS trip report take the branch of their certification, so the certifications go first. The
     * records below them (steps, photos, items) take the branch of the record they belong to.
     *
     * @var list<string>
     */
    private const array TABLES = [
        'kits',
        'kit_dispatches',
        'bulk_dispatches',
        'certifications',
        'checkpoints',
        'reinspections',
        'gps_trip_reports',
        'gps_device_maintenances',
        'gps_device_movements',
        'vessel_calls',
    ];

    /**
     * Give each operational record the branch where it happened (T144). The records that already exist take the closest
     * branch known: the one of their yard zone, their certification, their GPS lock or who created them, and the first
     * branch when none is found. Then the column becomes required, and a vessel call is unique per branch.
     */
    public function up(): void
    {
        foreach (self::TABLES as $table) {
            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->foreignId('branch_id')->nullable()->after('id')->constrained();
            });
        }

        $this->fillFrom('kits', $this->branchOfUser('kits.created_by'));
        $this->fillFrom('kit_dispatches', $this->branchOfUser('kit_dispatches.created_by'));
        $this->fillFrom('bulk_dispatches', $this->branchOfYardZone('bulk_dispatches.yard_zone_id'));
        $this->fillFrom('bulk_dispatches', $this->branchOfUser('bulk_dispatches.created_by'));
        $this->fillFrom('certifications', $this->branchOfYardZone('certifications.yard_zone_id'));
        $this->fillFrom('certifications', $this->branchOfUser('certifications.certified_by'));

        foreach (['checkpoints', 'reinspections', 'gps_trip_reports'] as $table) {
            $this->fillFrom($table, DB::table('certifications')->select('certifications.branch_id')->whereColumn('certifications.id', "{$table}.certification_id"));
        }

        foreach (['gps_device_maintenances', 'gps_device_movements'] as $table) {
            $this->fillFrom($table, DB::table('gps_devices')->select('gps_devices.branch_id')->whereColumn('gps_devices.id', "{$table}.gps_device_id"));
        }

        $firstBranchId = DB::table('branches')->orderBy('id')->value('id');

        foreach (self::TABLES as $table) {
            if ($firstBranchId !== null) {
                DB::table($table)->whereNull('branch_id')->update(['branch_id' => $firstBranchId]);
            }

            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->foreignId('branch_id')->nullable(false)->change();
            });
        }

        Schema::table('vessel_calls', function (Blueprint $table) {
            $table->unique(['vessel_id', 'voyage', 'branch_id']);
            $table->dropUnique(['vessel_id', 'voyage']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vessel_calls', function (Blueprint $table) {
            $table->unique(['vessel_id', 'voyage']);
            $table->dropUnique(['vessel_id', 'voyage', 'branch_id']);
        });

        foreach (array_reverse(self::TABLES) as $table) {
            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->dropConstrainedForeignId('branch_id');
            });
        }
    }

    /**
     * Fill the branch of the records of the table that have none yet with the given subquery.
     */
    private function fillFrom(string $table, Builder $branch): void
    {
        DB::table($table)->whereNull('branch_id')->update(['branch_id' => $branch]);
    }

    /**
     * Get the branch of the user in the given column.
     */
    private function branchOfUser(string $column): Builder
    {
        return DB::table('users')->select('users.branch_id')->whereColumn('users.id', $column);
    }

    /**
     * Get the branch of the yard zone in the given column.
     */
    private function branchOfYardZone(string $column): Builder
    {
        return DB::table('yard_zones')->select('yard_zones.branch_id')->whereColumn('yard_zones.id', $column);
    }
};
