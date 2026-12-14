<?php

namespace App\Models;

use Database\Factories\VesselFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * A vessel of the catalog (H57), known only by its name. SIGLA 1.0 sends it with each gate out request, and the
 * assignment registers it when it is not in the catalog yet.
 *
 * @property int $id
 * @property string $name
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Collection<int, VesselCall> $calls
 */
#[Fillable(['name'])]
class Vessel extends Model
{
    /** @use HasFactory<VesselFactory> */
    use HasFactory, SoftDeletes;

    /**
     * Write a name as the catalog keeps it: without spaces at the sides, with a single space between words and in
     * capitals, so `Maersk  Jalan` and `MAERSK JALAN` are the same vessel (criterion 2).
     */
    public static function normalizeName(string $name): string
    {
        return mb_strtoupper((string) preg_replace('/\s+/u', ' ', trim($name)));
    }

    /**
     * Get the calls of the vessel, one per voyage (H58).
     *
     * @return HasMany<VesselCall, $this>
     */
    public function calls(): HasMany
    {
        return $this->hasMany(VesselCall::class);
    }
}
