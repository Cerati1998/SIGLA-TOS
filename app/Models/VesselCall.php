<?php

namespace App\Models;

use App\Concerns\BelongsToBranch;
use Database\Factories\VesselCallFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A vessel call (H58): the arrival of a vessel on a voyage, with its ETA. On screen it is always «anuncio de nave», so it
 * is not mistaken for the announcement of device lots (H37). The assignment registers it without an ETA when the
 * request brings a vessel and a voyage that are not announced yet.
 *
 * @property int $id
 * @property int $branch_id
 * @property int $vessel_id
 * @property string $voyage
 * @property Carbon|null $eta
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Branch $branch
 * @property-read Vessel $vessel
 * @property-read Collection<int, Certification> $certifications
 */
#[Fillable(['branch_id', 'vessel_id', 'voyage', 'eta'])]
class VesselCall extends Model
{
    /** @use HasFactory<VesselCallFactory> */
    use BelongsToBranch, HasFactory;

    /**
     * Write a voyage as it is kept: without spaces and in capitals, so `643 N` and `643N` are the same voyage
     * (criterion 3).
     */
    public static function normalizeVoyage(string $voyage): string
    {
        return mb_strtoupper((string) preg_replace('/\s+/u', '', $voyage));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'eta' => 'date',
        ];
    }

    /**
     * Get the vessel, even if it was deactivated afterwards.
     *
     * @return BelongsTo<Vessel, $this>
     */
    public function vessel(): BelongsTo
    {
        return $this->belongsTo(Vessel::class)->withTrashed();
    }

    /**
     * Get the certifications linked to the call when they were assigned.
     *
     * @return HasMany<Certification, $this>
     */
    public function certifications(): HasMany
    {
        return $this->hasMany(Certification::class);
    }
}
