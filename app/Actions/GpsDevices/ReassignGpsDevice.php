<?php

namespace App\Actions\GpsDevices;

use App\Enums\GpsDeviceDestination;
use App\Enums\GpsDeviceMovementOrigin;
use App\Enums\GpsDeviceMovementType;
use App\Enums\GpsDeviceStatus;
use App\Models\Certification;
use App\Models\Checkpoint;
use App\Models\GpsDevice;
use App\Models\GpsDeviceAssignment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReassignGpsDevice
{
    public function __construct(private RecordGpsDeviceMovement $recordGpsDeviceMovement) {}

    /**
     * Replace the GPS lock of a kit by another one, because it failed (H48). The one that leaves becomes Retirado; the
     * one that enters becomes Instalado, as assumed, when the certification is closed or in reinspection, or Despachado
     * otherwise. It has its own assignment, without the dispatch, whose PDF keeps the lock that was delivered. All or
     * nothing, with everything checked again under a lock.
     *
     * @throws ValidationException With the key "gpsDevice", when the lock that leaves is no longer with its kit, or
     *                             "replacement", when the one that enters is not available in the branch of the user.
     */
    public function handle(GpsDeviceAssignment $assignment, GpsDevice $replacement, string $reason, User $user): GpsDeviceAssignment
    {
        return DB::transaction(function () use ($assignment, $replacement, $reason, $user): GpsDeviceAssignment {
            $certification = $this->lockCertification($assignment);
            $lockedAssignment = GpsDeviceAssignment::query()->lockForUpdate()->findOrFail($assignment->id);
            $gpsDevices = GpsDevice::withTrashed()->whereKey([$assignment->gps_device_id, $replacement->id])->orderBy('id')->lockForUpdate()->get();
            $outgoing = $gpsDevices->findOrFail($assignment->gps_device_id);
            $incoming = $gpsDevices->findOrFail($replacement->id);

            $this->check($lockedAssignment, $outgoing, $incoming, $user);

            $this->recordGpsDeviceMovement->handle(
                $lockedAssignment,
                GpsDeviceMovementType::ReassignmentRemoval,
                GpsDeviceStatus::Removed,
                $user,
                certification: $certification,
                reason: $reason,
            );

            $newAssignment = GpsDeviceAssignment::query()->create([
                'gps_device_id' => $incoming->id,
                'destination' => GpsDeviceDestination::Kit,
                'kit_id' => $lockedAssignment->kit_id,
                'monitoring_asset_id' => $incoming->monitoring_asset_id,
            ]);
            $isInstalled = $certification?->isClosed() ?? false;

            $this->recordGpsDeviceMovement->handle(
                $newAssignment,
                GpsDeviceMovementType::ReassignmentEntry,
                $isInstalled ? GpsDeviceStatus::Installed : GpsDeviceStatus::Dispatched,
                $user,
                $isInstalled ? GpsDeviceMovementOrigin::Assumed : null,
                $certification,
                reason: $reason,
            );

            return $newAssignment;
        });
    }

    /**
     * Lock the certification of the kit, if any, after its checkpoint, so that neither is closed meanwhile.
     */
    private function lockCertification(GpsDeviceAssignment $assignment): ?Certification
    {
        $certificationId = Certification::query()->where('kit_id', $assignment->kit_id)->whereNull('annulled_at')->value('id');

        if ($certificationId === null) {
            return null;
        }

        Checkpoint::query()->where('certification_id', $certificationId)->lockForUpdate()->first();

        return Certification::query()->whereKey($certificationId)->whereNull('annulled_at')->lockForUpdate()->first();
    }

    /**
     * Check that the lock that leaves is still with its kit and that the one that enters is available for the user.
     *
     * @throws ValidationException
     */
    private function check(GpsDeviceAssignment $assignment, GpsDevice $outgoing, GpsDevice $incoming, User $user): void
    {
        if ($assignment->released_at !== null || ! $outgoing->canBeReassigned()) {
            $removedInCheckpoint = $assignment->lastTripMovement?->type === GpsDeviceMovementType::CheckpointRemoval;

            throw ValidationException::withMessages(['gpsDevice' => $removedInCheckpoint
                ? "{$outgoing->code} ya se retiró en el checkpoint: no se puede reasignar."
                : "{$outgoing->code} ya no está con su kit: no se puede reasignar."]);
        }

        if ($incoming->trashed() || ! $incoming->isAvailable() || $incoming->branch_id !== $user->branch_id) {
            throw ValidationException::withMessages(['replacement' => "{$incoming->code} ya no está Disponible. Elige otro."]);
        }
    }
}
