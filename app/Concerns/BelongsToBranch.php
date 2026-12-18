<?php

namespace App\Concerns;

use App\Models\Branch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An operational record that keeps the branch where it happened (T144, rule «Sucursal en los registros operativos»).
 * It is born in the branch of the session; without a session, as in a job or a seeder, in the branch it inherits.
 * While someone works in a branch, the record of another branch does not exist for them: lists, reports, the dashboard
 * and the routes only find the records of the branch of the session.
 *
 * @property int $branch_id
 * @property-read Branch $branch
 */
trait BelongsToBranch
{
    /**
     * The name of the scope that keeps the records of the branch of the session.
     */
    public const string BRANCH_SCOPE = 'branch';

    /**
     * Keep the records of the branch of the session and give a new record that branch.
     */
    public static function bootBelongsToBranch(): void
    {
        static::addGlobalScope(self::BRANCH_SCOPE, function (Builder $query): void {
            $branchId = Branch::currentId();

            if ($branchId !== 0) {
                $query->where($query->qualifyColumn('branch_id'), $branchId);
            }
        });

        static::creating(function (Model $record): void {
            /** @var Model&self $record */
            $record->branch_id ??= Branch::currentId() ?: $record->inheritedBranchId();
        });
    }

    /**
     * Get the branch a new record takes when there is no session: none unless the record says where it comes from.
     */
    protected function inheritedBranchId(): ?int
    {
        return null;
    }

    /**
     * Get the branch where the record happened.
     *
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class)->withTrashed();
    }
}
