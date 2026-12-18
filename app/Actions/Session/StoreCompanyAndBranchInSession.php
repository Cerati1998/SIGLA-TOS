<?php

namespace App\Actions\Session;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class StoreCompanyAndBranchInSession
{
    /**
     * Put the company and the branch of the user in the session, as `company` and `branch`.
     * Only the id and the name are stored: the company also holds credentials that must never reach the session.
     */
    public function handle(User $user): void
    {
        /** @var Branch $branch */
        $branch = $user->branch()->withTrashed()->with('company')->firstOrFail();

        $this->store($branch);
    }

    /**
     * Make the given branch the branch of the session, for whoever may work in other branches (T144). The branch of the
     * user does not change: the next sign-in starts again in it.
     */
    public function switchTo(Branch $branch): void
    {
        $this->store($branch->loadMissing('company'));
    }

    /**
     * Refresh the company and the branch in the session of the signed-in user, after one of them was edited, keeping
     * the branch the user chose to work in (T144).
     */
    public function forSignedInUser(): void
    {
        if (Auth::user() instanceof User) {
            $this->store(Branch::query()->withTrashed()->with('company')->findOrFail(Branch::currentId()));
        }
    }

    /**
     * Store the company and the branch in the session.
     */
    private function store(Branch $branch): void
    {
        session([
            'company' => [
                'id' => $branch->company->id,
                'name' => $branch->company->trade_name ?: $branch->company->business_name,
            ],
            'branch' => [
                'id' => $branch->id,
                'name' => $branch->name,
            ],
        ]);
    }
}
