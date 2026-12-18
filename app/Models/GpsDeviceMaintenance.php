<?php

namespace App\Models;

use App\Concerns\BelongsToBranch;
use Database\Factories\GpsDeviceMaintenanceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A time a GPS lock spent in maintenance: when it left and why, when it was expected and when it came back (H47). Its
 * dates are days in Lima. It is open until the lock comes back.
 *
 * @property int $id
 * @property int $branch_id
 * @property int $gps_device_id
 * @property int|null $provider_id
 * @property Carbon $departed_on
 * @property Carbon|null $expected_return_on
 * @property string $reason
 * @property int $departed_by
 * @property Carbon|null $returned_on
 * @property string|null $return_notes
 * @property int|null $returned_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Branch $branch
 * @property-read GpsDevice $gpsDevice
 * @property-read Provider|null $provider
 * @property-read User $departureUser
 * @property-read User|null $returnUser
 */
#[Fillable(['branch_id', 'gps_device_id', 'provider_id', 'departed_on', 'expected_return_on', 'reason', 'departed_by', 'returned_on', 'return_notes', 'returned_by'])]
class GpsDeviceMaintenance extends Model
{
    /** @use HasFactory<GpsDeviceMaintenanceFactory> */
    use BelongsToBranch, HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'departed_on' => 'date',
            'expected_return_on' => 'date',
            'returned_on' => 'date',
        ];
    }

    /**
     * Get the device in maintenance, even if it was deactivated afterwards.
     *
     * @return BelongsTo<GpsDevice, $this>
     */
    public function gpsDevice(): BelongsTo
    {
        return $this->belongsTo(GpsDevice::class)->withTrashed();
    }

    /**
     * Get the provider that does the maintenance, even if it was deactivated afterwards.
     *
     * @return BelongsTo<Provider, $this>
     */
    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class)->withTrashed();
    }

    /**
     * Get the user who registered the departure, even if they were deactivated afterwards.
     *
     * @return BelongsTo<User, $this>
     */
    public function departureUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'departed_by')->withTrashed();
    }

    /**
     * Get the user who registered the return, even if they were deactivated afterwards.
     *
     * @return BelongsTo<User, $this>
     */
    public function returnUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'returned_by')->withTrashed();
    }

    /**
     * Get whether the expected day passed and the lock did not come back (criterion 5).
     */
    public function isOverdue(): bool
    {
        return $this->returned_on === null
            && $this->expected_return_on !== null
            && $this->expected_return_on->toDateString() < self::today();
    }

    /**
     * Get the day it is in Lima.
     */
    public static function today(): string
    {
        return now()->timezone(config('app.display_timezone'))->toDateString();
    }

    /**
     * Get the branch a new maintenance takes without a session (T144): the branch of its GPS lock.
     */
    protected function inheritedBranchId(): ?int
    {
        return $this->gpsDevice->branch_id;
    }
}
