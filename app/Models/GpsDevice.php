<?php

namespace App\Models;

use App\Enums\CertificationStatus;
use App\Enums\GpsConnectivity;
use App\Enums\GpsDeviceMovementType;
use App\Enums\GpsDeviceOwnership;
use App\Enums\GpsDeviceStatus;
use Database\Factories\GpsDeviceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * A physical GPS device, such as a lock with the code HBR140 (H40): its model, whether it is own or rented, its branch
 * and its id in the monitoring platform, to check its connectivity (H42). Deactivating it gives it its discharge.
 *
 * @property int $id
 * @property string $code
 * @property int|null $monitoring_asset_id
 * @property int $gps_device_model_id
 * @property GpsDeviceOwnership $ownership
 * @property int|null $rental_provider_id
 * @property int $branch_id
 * @property GpsDeviceStatus $status
 * @property string|null $notes
 * @property string|null $photo_path
 * @property string|null $thumbnail_path
 * @property Carbon|null $last_reported_at
 * @property string|null $last_latitude
 * @property string|null $last_longitude
 * @property string|null $last_address
 * @property string|null $service_status
 * @property string|null $operational_status
 * @property string|null $supply_voltage
 * @property Carbon|null $last_checked_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read GpsDeviceModel $gpsDeviceModel
 * @property-read Provider|null $rentalProvider
 * @property-read Branch $branch
 * @property-read GpsDeviceMaintenance|null $currentMaintenance
 * @property-read GpsDeviceAssignment|null $activeAssignment
 * @property-read GpsDeviceMovement|null $removal
 * @property-read GpsDeviceMovement|null $reservation
 */
#[Fillable(['code', 'monitoring_asset_id', 'gps_device_model_id', 'ownership', 'rental_provider_id', 'branch_id', 'status', 'notes', 'photo_path', 'thumbnail_path', 'last_reported_at', 'last_latitude', 'last_longitude', 'last_address', 'service_status', 'operational_status', 'supply_voltage', 'last_checked_at'])]
class GpsDevice extends Model
{
    /** @use HasFactory<GpsDeviceFactory> */
    use HasFactory, SoftDeletes;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'monitoring_asset_id' => 'integer',
            'ownership' => GpsDeviceOwnership::class,
            'status' => GpsDeviceStatus::class,
            'last_reported_at' => 'datetime',
            'last_latitude' => 'decimal:7',
            'last_longitude' => 'decimal:7',
            'supply_voltage' => 'decimal:2',
            'last_checked_at' => 'datetime',
        ];
    }

    /**
     * Get the model of the device, even if it was deactivated afterwards.
     *
     * @return BelongsTo<GpsDeviceModel, $this>
     */
    public function gpsDeviceModel(): BelongsTo
    {
        return $this->belongsTo(GpsDeviceModel::class)->withTrashed();
    }

    /**
     * Get the provider that rents the device, even if it was deactivated afterwards. Null for an own device.
     *
     * @return BelongsTo<Provider, $this>
     */
    public function rentalProvider(): BelongsTo
    {
        return $this->belongsTo(Provider::class, 'rental_provider_id')->withTrashed();
    }

    /**
     * Get the branch of the device, even if it was deactivated afterwards.
     *
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class)->withTrashed();
    }

    /**
     * Get the maintenance the device is in, or null (H47).
     *
     * @return HasOne<GpsDeviceMaintenance, $this>
     */
    public function currentMaintenance(): HasOne
    {
        return $this->hasOne(GpsDeviceMaintenance::class)->withoutGlobalScope(GpsDeviceMaintenance::BRANCH_SCOPE)->whereNull('returned_on');
    }

    /**
     * Get the active assignment of the device, or null while it is not with a kit (H44).
     *
     * @return HasOne<GpsDeviceAssignment, $this>
     */
    public function activeAssignment(): HasOne
    {
        return $this->hasOne(GpsDeviceAssignment::class)->whereNull('released_at');
    }

    /**
     * Get the assignments of the device, one for each of its trips (H49).
     *
     * @return HasMany<GpsDeviceAssignment, $this>
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(GpsDeviceAssignment::class);
    }

    /**
     * Get every maintenance of the device (H49).
     *
     * @return HasMany<GpsDeviceMaintenance, $this>
     */
    public function maintenances(): HasMany
    {
        return $this->hasMany(GpsDeviceMaintenance::class)->withoutGlobalScope(GpsDeviceMaintenance::BRANCH_SCOPE);
    }

    /**
     * Load what kit() and certification() read.
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function withLocation(Builder $query): void
    {
        $query->with(['activeAssignment.kit.certification', 'removal.assignment.kit', 'removal.certification', 'currentMaintenance.provider', 'reservation.user']);
    }

    /**
     * Get the kit the device is with or, once removed, the one of its last trip (H49).
     */
    public function kit(): ?Kit
    {
        return $this->status === GpsDeviceStatus::Removed ? $this->removal?->assignment?->kit : $this->activeAssignment?->kit;
    }

    /**
     * Get the certification of the unit the device is with or, once removed, the one it was removed from (H49).
     */
    public function certification(): ?Certification
    {
        return $this->status === GpsDeviceStatus::Removed ? $this->removal?->certification : $this->activeAssignment?->kit?->certification;
    }

    /**
     * Get the last removal of the device: how it became Retirado the last time (H46).
     *
     * @return HasOne<GpsDeviceMovement, $this>
     */
    public function removal(): HasOne
    {
        return $this->hasOne(GpsDeviceMovement::class)->withoutGlobalScope(GpsDeviceMovement::BRANCH_SCOPE)->ofMany(['id' => 'max'], fn (Builder $movements) => $movements->where('to_status', GpsDeviceStatus::Removed));
    }

    /**
     * Get the last reservation of the device: who reserved it, when and why (H53). It is the current one only while the
     * device is Reservado.
     *
     * @return HasOne<GpsDeviceMovement, $this>
     */
    public function reservation(): HasOne
    {
        return $this->hasOne(GpsDeviceMovement::class)->withoutGlobalScope(GpsDeviceMovement::BRANCH_SCOPE)->ofMany(['id' => 'max'], fn (Builder $movements) => $movements->where('type', GpsDeviceMovementType::Reservation));
    }

    /**
     * Get the reservations of the device and their releases, in the order they happened (H53).
     *
     * @return HasMany<GpsDeviceMovement, $this>
     */
    public function reservationMovements(): HasMany
    {
        return $this->hasMany(GpsDeviceMovement::class)->withoutGlobalScope(GpsDeviceMovement::BRANCH_SCOPE)
            ->whereIn('type', [GpsDeviceMovementType::Reservation, GpsDeviceMovementType::ReservationRelease])
            ->orderBy('id');
    }

    /**
     * Load whether the device can be removed by hand: it is installed and the certification of its kit is closed, neither
     * reopened nor in reinspection (H46, criterion 5).
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function withManualRemoval(Builder $query): void
    {
        $query->withExists(['activeAssignment as certification_is_closed' => fn (Builder $assignments) => $assignments
            ->whereHas('kit.certification', fn (Builder $certifications) => $certifications->whereStatus(CertificationStatus::Closed))]);
    }

    /**
     * Get whether the device can be removed by hand, from what withManualRemoval() loaded.
     */
    public function canBeRemovedManually(): bool
    {
        return $this->status === GpsDeviceStatus::Installed && (bool) $this->getAttribute('certification_is_closed');
    }

    /**
     * Get whether the device is with a kit, where it can be replaced by another one (H48).
     */
    public function canBeReassigned(): bool
    {
        return in_array($this->status, [GpsDeviceStatus::Dispatched, GpsDeviceStatus::Installed], true);
    }

    /**
     * Get whether the device is available in the warehouse: only then it can be dispatched, deactivated or moved to
     * another branch (H44).
     */
    public function isAvailable(): bool
    {
        return $this->status === GpsDeviceStatus::Available;
    }

    /**
     * Get whether the device is reserved in the warehouse: until it is released, it stays there (H53).
     */
    public function isReserved(): bool
    {
        return $this->status === GpsDeviceStatus::Reserved;
    }

    /**
     * Get whether the device reports to 24HM, judged by its last report saved (H42).
     */
    public function connectivity(): GpsConnectivity
    {
        if ($this->last_reported_at === null) {
            return GpsConnectivity::Unchecked;
        }

        return $this->last_reported_at->greaterThan(now()->subHours(GpsConnectivity::RECENT_HOURS))
            ? GpsConnectivity::Connected
            : GpsConnectivity::NoSignal;
    }
}
