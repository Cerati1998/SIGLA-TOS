<?php

namespace App\Services;

use App\Models\Vessel;
use App\Models\VesselCall;

/**
 * Registers the vessel and the vessel call that a gate out request brings when they are not in SIGLA yet (H57 and H58):
 * the vessel is looked up by its name and the call by its vessel and voyage, and each one is created when it does not
 * exist (firstOrCreate, as the user asked on 2026-12-14). Call it inside the transaction of the assignment.
 */
class VesselCallRegistry
{
    /**
     * Get the call of the vessel on the voyage, registering the vessel and the call when they are missing. A vessel
     * that was deactivated is reactivated. Without a vessel there is nothing to link; without a voyage the vessel is
     * still registered, but there is no call. A new call has no ETA: it is completed on the screen of calls. The call is
     * of the given branch, the one of the assignment (T144).
     */
    public function findOrRegister(?string $vesselName, ?string $voyage, int $branchId): ?VesselCall
    {
        $vesselName = $vesselName === null ? '' : Vessel::normalizeName($vesselName);

        if ($vesselName === '') {
            return null;
        }

        $vessel = Vessel::withTrashed()->firstOrCreate(['name' => $vesselName]);

        if ($vessel->trashed()) {
            $vessel->restore();
        }

        $voyage = $voyage === null ? '' : VesselCall::normalizeVoyage($voyage);

        if ($voyage === '') {
            return null;
        }

        return VesselCall::query()->firstOrCreate(['vessel_id' => $vessel->id, 'voyage' => $voyage, 'branch_id' => $branchId]);
    }
}
