<?php

namespace App\Models;

use App\Enums\GpsDeviceMovementOrigin;
use App\Enums\GpsDeviceMovementType;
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
 * @property-read GpsDevice $gpsDevice
 * @property-read GpsDeviceAssignment|null $assignment
 * @property-read User $user
 */
#[Fillable(['gps_device_id', 'gps_device_assignment_id', 'gps_device_maintenance_id', 'type', 'from_status', 'to_status', 'origin', 'certification_id', 'checkpoint_id', 'reason', 'user_id'])]
class GpsDeviceMovement extends Model
{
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
     * Describe the installation or the removal on screen, in Lima time, as in "Instalado el 20/11/2026 09:50 por Nombre"
     * or "Retirado al cerrar el checkpoint, el 21/11/2026 15:40 · asumido" (H45). Null for the other movements.
     */
    public function description(): ?string
    {
        $at = ($this->created_at ?? now())->copy()->timezone(config('app.display_timezone'))->format('d/m/Y H:i');
        $closed = match ($this->type) {
            GpsDeviceMovementType::Installation => 'la certificación',
            GpsDeviceMovementType::CheckpointRemoval => 'el checkpoint',
            default => null,
        };

        return match (true) {
            $closed === null => null,
            $this->origin === GpsDeviceMovementOrigin::Assumed => "{$this->to_status->label()} al cerrar {$closed}, el {$at} · asumido",
            default => "{$this->to_status->label()} el {$at} por {$this->user->name}",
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
}
