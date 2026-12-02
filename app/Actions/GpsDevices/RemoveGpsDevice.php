<?php

namespace App\Actions\GpsDevices;

use App\Enums\GpsDeviceMovementOrigin;
use App\Enums\GpsDeviceMovementType;
use App\Enums\GpsDeviceStatus;
use App\Models\Checkpoint;
use App\Models\GpsDeviceAssignment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Remove the GPS lock of a unit in its checkpoint (H45): confirmed by the inspector, or assumed when the checkpoint is
 * closed. The lock is released from its kit and waits for the warehouse to confirm its return. A unit without an active
 * lock is left as it is.
 */
class RemoveGpsDevice
{
    public function __construct(private RecordGpsDeviceMovement $recordGpsDeviceMovement) {}

    /**
     * Confirm that the lock was removed (criterion 5). Return false when there is nothing to confirm: the checkpoint was
     * closed or waits for a reinspection, it has series that ask for one, or the unit no longer has an active lock.
     */
    public function confirm(Checkpoint $checkpoint, User $user): bool
    {
        return DB::transaction(function () use ($checkpoint, $user): bool {
            $locked = Checkpoint::query()->lockForUpdate()->with('steps.marks')->findOrFail($checkpoint->id);

            return ! $locked->isClosed()
                && ! $locked->isInReinspection()
                && $locked->reinspectionMarks()->isEmpty()
                && $this->remove($locked, $user, GpsDeviceMovementOrigin::Confirmed);
        });
    }

    /**
     * Take the removal for granted when the checkpoint is closed (criterion 6). It runs inside the transaction of the
     * closing.
     */
    public function assume(Checkpoint $checkpoint, User $user): void
    {
        $this->remove($checkpoint, $user, GpsDeviceMovementOrigin::Assumed);
    }

    private function remove(Checkpoint $checkpoint, User $user, GpsDeviceMovementOrigin $origin): bool
    {
        $certification = $checkpoint->certification;
        $assignment = GpsDeviceAssignment::query()->activeOfKit($certification->kit_id)->lockForUpdate()->first();

        if ($assignment === null) {
            return false;
        }

        $this->recordGpsDeviceMovement->handle($assignment, GpsDeviceMovementType::CheckpointRemoval, GpsDeviceStatus::Removed, $user, $origin, $certification, $checkpoint);

        return true;
    }
}
