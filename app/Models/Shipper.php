<?php

namespace App\Models;

use Database\Factories\ShipperFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * The owner of the cargo, client of the shipping line (H60), identified by its RUC like the carriers (H21). SIGLA 1.0
 * sends it with each gate out request, and the assignment registers it when it is not in the catalog yet.
 *
 * @property int $id
 * @property string $identity_id
 * @property string $document_number
 * @property string $business_name
 * @property string|null $address
 * @property string|null $email
 * @property string|null $phone
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Identity $identity
 */
#[Fillable(['identity_id', 'document_number', 'business_name', 'address', 'email', 'phone'])]
class Shipper extends Model
{
    /** @use HasFactory<ShipperFactory> */
    use HasFactory, SoftDeletes;

    /**
     * Get the document type of the shipper, always a RUC.
     *
     * @return BelongsTo<Identity, $this>
     */
    public function identity(): BelongsTo
    {
        return $this->belongsTo(Identity::class);
    }
}
