<?php

namespace Database\Factories\Concerns;

use App\Models\Branch;

/**
 * Create operational records (T144) where the test works: in the branch of the session or of the signed-in user, and
 * without one, in the first branch, so the records of a test share the branch of the first user it creates.
 */
trait InTheBranchOfTheSession
{
    /**
     * Get the id of the branch a new record takes.
     */
    protected function branchOfTheSession(): int
    {
        return Branch::currentId() ?: (int) (Branch::query()->withTrashed()->orderBy('id')->value('id') ?? Branch::factory()->create()->id);
    }
}
