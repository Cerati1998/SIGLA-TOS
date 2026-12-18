<?php

namespace App\Models;

use App\Concerns\BelongsToBranch;
use App\Enums\GpsDeviceMovementOrigin;
use App\Enums\GpsDeviceMovementType;
use App\Enums\GpsDeviceRemovalOrigin;
use App\Enums\GpsDeviceStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A change of status of a GPS device: what it was, what it became, who did it and when (H44). It is never edited nor
 * deleted.
 *
 * @property int $id
 * @property int $branch_id
 * @property int $gps_device_id
 * @property int|null $gps_device_assignment_id
 * @property int|null $gps_device_maintenance_id
 * @property GpsDeviceMovementType $type
 * @property GpsDeviceStatus $from_status
 * @property GpsDeviceStatus $to_status
 * @property GpsDeviceMovementOrigin|null $origin
 * @property int|null $certification_id
 * @property int|null $checkpoint_id
 * @property string|null $reason
 * @property int $user_id
 * @property Carbon|null $created_at
 * @property-read Branch $branch
 * @property-read GpsDevice $gpsDevice
 * @property-read GpsDeviceAssignment|null $assignment
 * @property-read GpsDeviceMaintenance|null $maintenance
 * @property-read Certification|null $certification
 * @property-read User $user
 */
#[Fillable(['branch_id', 'gps_device_id', 'gps_device_assignment_id', 'gps_device_maintenance_id', 'type', 'from_status', 'to_status', 'origin', 'certification_id', 'checkpoint_id', 'reason', 'user_id'])]
class GpsDeviceMovement extends Model
{
    use BelongsToBranch;

    public const UPDATED_AT = null;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => GpsDeviceMovementType::class,
            'from_status' => GpsDeviceStatus::class,
            'to_status' => GpsDeviceStatus::class,
            'origin' => GpsDeviceMovementOrigin::class,
        ];
    }

    /**
     * Get the device that moved, even if it was deactivated afterwards.
     *
     * @return BelongsTo<GpsDevice, $this>
     */
    public function gpsDevice(): BelongsTo
    {
        return $this->belongsTo(GpsDevice::class)->withTrashed();
    }

    /**
     * Get the assignment the movement belongs to, if any.
     *
     * @return BelongsTo<GpsDeviceAssignment, $this>
     */
    public function assignment(): BelongsTo
    {
        return $this->belongsTo(GpsDeviceAssignment::class, 'gps_device_assignment_id');
    }

    /**
     * Get the maintenance it starts or ends, if any.
     *
     * @return BelongsTo<GpsDeviceMaintenance, $this>
     */
    public function maintenance(): BelongsTo
    {
        return $this->belongsTo(GpsDeviceMaintenance::class, 'gps_device_maintenance_id');
    }

    /**
     * Get the certification the movement happened in, if any.
     *
     * @return BelongsTo<Certification, $this>
     */
    public function certification(): BelongsTo
    {
        return $this->belongsTo(Certification::class)->withoutGlobalScope(Certification::BRANCH_SCOPE);
    }

    /**
     * Get how the lock became Retirado, or null when the movement is not a removal (H46).
     */
    public function removalOrigin(): ?GpsDeviceRemovalOrigin
    {
        return GpsDeviceRemovalOrigin::of($this);
    }

    /**
     * Describe the removal on screen, as in "Retirado el 28/11/2026 15:20 por Nombre, en el checkpoint de ABCU7654321."
     * (H46). Null when the movement is not a removal.
     */
    public function removalSummary(): ?string
    {
        $container = $this->certification->container ?? $this->assignment?->kit->pouch_code ?? 'la unidad';
        $circumstance = match ($this->removalOrigin()) {
            GpsDeviceRemovalOrigin::CheckpointConfirmed => "en el checkpoint de {$container}",
            GpsDeviceRemovalOrigin::CheckpointAssumed => "al cerrar el checkpoint de {$container}, como asumido",
            GpsDeviceRemovalOrigin::Manual => "a mano, de {$container}",
            GpsDeviceRemovalOrigin::Annulment => "al anular la asignación de {$container}",
            GpsDeviceRemovalOrigin::Reassignment => "al reasignar el candado de {$container}",
            null => null,
        };

        if ($circumstance === null) {
            return null;
        }

        return "Retirado el {$this->happenedAt()} por {$this->user->name}, {$circumstance}.".($this->reason === null ? '' : " Motivo: {$this->reason}");
    }

    /**
     * Get the name shown on screen, with the number of the dispatch, as in "Despacho D-000013" (H49).
     */
    public function title(): string
    {
        $kitDispatchId = $this->type === GpsDeviceMovementType::Dispatch ? $this->assignment?->kit_dispatch_id : null;

        return $this->type->label().($kitDispatchId === null ? '' : ' '.KitDispatch::numberFor($kitDispatchId));
    }

    /**
     * Get whether it was confirmed, assumed or done by hand, as shown on screen, or null when it does not apply (H49).
     */
    public function originLabel(): ?string
    {
        return match ($this->origin) {
            GpsDeviceMovementOrigin::Confirmed => $this->type === GpsDeviceMovementType::Installation ? 'Confirmada' : 'Confirmado',
            GpsDeviceMovementOrigin::Assumed => match ($this->type) {
                GpsDeviceMovementType::Installation => 'Asumida',
                GpsDeviceMovementType::ReassignmentEntry => 'Instalación asumida',
                default => 'Asumido',
            },
            GpsDeviceMovementOrigin::Manual => 'Manual',
            null => null,
        };
    }

    /**
     * Get when it was taken for granted, as in "al cerrar el checkpoint", or null when it was not (H49).
     */
    public function assumedWhen(): ?string
    {
        if ($this->origin !== GpsDeviceMovementOrigin::Assumed) {
            return null;
        }

        return match ($this->type) {
            GpsDeviceMovementType::Installation => 'al cerrar la certificación',
            GpsDeviceMovementType::CheckpointRemoval => 'al cerrar el checkpoint',
            GpsDeviceMovementType::ReassignmentEntry => 'al reasignar',
            default => null,
        };
    }

    /**
     * Get the certification of its unit: the one it happened in or, without one, the one its kit has now (H49).
     */
    public function unitCertification(): ?Certification
    {
        return $this->certification ?? $this->assignment?->kit?->certification;
    }

    /**
     * Get when it happened, in Lima time, as in "28/11/2026 15:20".
     */
    public function happenedAt(): string
    {
        return ($this->created_at ?? now())->copy()->timezone(config('app.display_timezone'))->format('d/m/Y H:i');
    }

    /**
     * Describe the installation or the removal on screen, in Lima time, as in "Instalado el 20/11/2026 09:50 por Nombre"
     * or "Retirado al cerrar el checkpoint, el 21/11/2026 15:40 · asumido" (H45, H46 and H48). Null for the other movements.
     */
    public function description(): ?string
    {
        return match (true) {
            $this->assumedWhen() !== null => "{$this->to_status->label()} {$this->assumedWhen()}, el {$this->happenedAt()} · asumido",
            $this->origin !== null => "{$this->to_status->label()} el {$this->happenedAt()} por {$this->user->name}",
            default => null,
        };
    }

    /**
     * Get the user who moved the device.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    /**
     * Get the branch a new movement takes without a session (T144): the branch of its GPS lock.
     */
    protected function inheritedBranchId(): ?int
    {
        return $this->gpsDevice->branch_id;
    }
}
