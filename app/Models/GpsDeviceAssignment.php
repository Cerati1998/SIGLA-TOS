<?php

namespace App\Models;

use App\Enums\GpsDeviceDestination;
use App\Enums\GpsDeviceMovementType;
use Database\Factories\GpsDeviceAssignmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * Where a GPS device went: the kit it left with and the dispatch that delivered it (H44). It is active until it is
 * released; a device has a single active assignment, and a kit a single active device.
 *
 * @property int $id
 * @property int $gps_device_id
 * @property GpsDeviceDestination $destination
 * @property int|null $kit_id
 * @property int|null $kit_dispatch_id
 * @property int|null $monitoring_asset_id
 * @property Carbon|null $released_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read GpsDevice $gpsDevice
 * @property-read Kit|null $kit
 * @property-read KitDispatch|null $kitDispatch
 * @property-read GpsDeviceMovement|null $lastTripMovement
 */
#[Fillable(['gps_device_id', 'destination', 'kit_id', 'kit_dispatch_id', 'monitoring_asset_id', 'released_at'])]
class GpsDeviceAssignment extends Model
{
    /** @use HasFactory<GpsDeviceAssignmentFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'destination' => GpsDeviceDestination::class,
            'monitoring_asset_id' => 'integer',
            'released_at' => 'datetime',
        ];
    }

    /**
     * Get the device assigned, even if it was deactivated afterwards.
     *
     * @return BelongsTo<GpsDevice, $this>
     */
    public function gpsDevice(): BelongsTo
    {
        return $this->belongsTo(GpsDevice::class)->withTrashed();
    }

    /**
     * Get the kit the device left with.
     *
     * @return BelongsTo<Kit, $this>
     */
    public function kit(): BelongsTo
    {
        return $this->belongsTo(Kit::class)->withoutGlobalScope(Kit::BRANCH_SCOPE);
    }

    /**
     * Get the dispatch that delivered the device with its kit.
     *
     * @return BelongsTo<KitDispatch, $this>
     */
    public function kitDispatch(): BelongsTo
    {
        return $this->belongsTo(KitDispatch::class)->withoutGlobalScope(KitDispatch::BRANCH_SCOPE);
    }

    /**
     * Get the movements the assignment left.
     *
     * @return HasMany<GpsDeviceMovement, $this>
     */
    public function movements(): HasMany
    {
        return $this->hasMany(GpsDeviceMovement::class)->withoutGlobalScope(GpsDeviceMovement::BRANCH_SCOPE);
    }

    /**
     * Get the last movement of the lock with its unit: where it is, or was, in this trip. The return to the warehouse
     * ends the trip, so it does not count: the unit keeps showing its lock as Retirado (H45, criterion 12).
     *
     * @return HasOne<GpsDeviceMovement, $this>
     */
    public function lastTripMovement(): HasOne
    {
        return $this->hasOne(GpsDeviceMovement::class)->withoutGlobalScope(GpsDeviceMovement::BRANCH_SCOPE)->ofMany(['id' => 'max'], fn (Builder $movements) => $movements->where('type', '!=', GpsDeviceMovementType::WarehouseReturn));
    }

    /**
     * Get whether the lock is in use in this assignment, dispatched or installed with its kit: only then it is seen on
     * the map (H51). A lock in the warehouse is not.
     */
    public function isInUse(): bool
    {
        return $this->released_at === null && $this->gpsDevice->canBeReassigned() && ! $this->gpsDevice->trashed();
    }

    /**
     * Limit to the active assignment of the given kit.
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function activeOfKit(Builder $query, int $kitId): void
    {
        $query->where('kit_id', $kitId)->whereNull('released_at');
    }
}
