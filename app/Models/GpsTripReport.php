<?php

namespace App\Models;

use App\Concerns\BelongsToBranch;
use App\Enums\GpsTripReportStatus;
use App\Services\Monitoring\MonitoringPoint;
use Database\Factories\GpsTripReportFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * What the monitoring platform reported of a GPS lock in a trip, from its installation in a unit to its removal (H50):
 * its positions and its events. It is asked in the background, a day at a time, and what comes is kept in the draft
 * until the last day, so that asking again only replaces what was saved when it ends well.
 *
 * @phpstan-import-type StoredPoint from MonitoringPoint
 *
 * @phpstan-type Draft array{code: string, from: string, positions: list<StoredPoint>, events: list<StoredPoint>}
 *
 * @property int $id
 * @property int $branch_id
 * @property int $certification_id
 * @property int $gps_device_assignment_id
 * @property int $installation_movement_id
 * @property int $removal_movement_id
 * @property GpsTripReportStatus $status
 * @property int $request_number
 * @property Carbon|null $requested_at
 * @property Carbon|null $fetched_at
 * @property string|null $failure
 * @property list<StoredPoint>|null $positions
 * @property list<StoredPoint>|null $events
 * @property Draft|null $draft
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Branch $branch
 * @property-read Certification $certification
 * @property-read GpsDeviceAssignment $assignment
 * @property-read GpsDeviceMovement $installation
 * @property-read GpsDeviceMovement $removal
 */
#[Fillable(['branch_id', 'certification_id', 'gps_device_assignment_id', 'installation_movement_id', 'removal_movement_id', 'status', 'request_number', 'requested_at', 'fetched_at', 'failure', 'positions', 'events', 'draft'])]
class GpsTripReport extends Model
{
    /** @use HasFactory<GpsTripReportFactory> */
    use BelongsToBranch, HasFactory;

    /**
     * After these minutes without progress a request is given up, so that it can be asked again.
     */
    public const int STALLED_MINUTES = 15;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => GpsTripReportStatus::class,
            'request_number' => 'integer',
            'requested_at' => 'datetime',
            'fetched_at' => 'datetime',
            'positions' => 'array',
            'events' => 'array',
            'draft' => 'array',
        ];
    }

    /**
     * Get the certification of the unit the lock travelled with.
     *
     * @return BelongsTo<Certification, $this>
     */
    public function certification(): BelongsTo
    {
        return $this->belongsTo(Certification::class);
    }

    /**
     * Get the assignment of the lock to its kit.
     *
     * @return BelongsTo<GpsDeviceAssignment, $this>
     */
    public function assignment(): BelongsTo
    {
        return $this->belongsTo(GpsDeviceAssignment::class, 'gps_device_assignment_id');
    }

    /**
     * Get the movement that started the trip.
     *
     * @return BelongsTo<GpsDeviceMovement, $this>
     */
    public function installation(): BelongsTo
    {
        return $this->belongsTo(GpsDeviceMovement::class, 'installation_movement_id');
    }

    /**
     * Get the movement that ended the trip.
     *
     * @return BelongsTo<GpsDeviceMovement, $this>
     */
    public function removal(): BelongsTo
    {
        return $this->belongsTo(GpsDeviceMovement::class, 'removal_movement_id');
    }

    /**
     * Get whether the monitoring platform is being asked now.
     */
    public function isInProgress(): bool
    {
        return $this->status === GpsTripReportStatus::Pending
            && $this->updated_at !== null
            && $this->updated_at->greaterThan(now()->subMinutes(self::STALLED_MINUTES));
    }

    /**
     * Get whether it has something saved.
     */
    public function hasPoints(): bool
    {
        return ($this->positions ?? []) !== [] || ($this->events ?? []) !== [];
    }

    /**
     * Leave it failed, with the reason shown on screen. What it had saved is kept.
     */
    public function fail(string $reason): void
    {
        $this->update(['status' => GpsTripReportStatus::Failed, 'failure' => mb_substr($reason, 0, 255), 'draft' => null]);
    }

    /**
     * Get the branch a new GPS trip report takes without a session (T144): the branch of its certification.
     */
    protected function inheritedBranchId(): ?int
    {
        return $this->certification->branch_id;
    }
}
