<?php

namespace App\Models;

use Database\Factories\ShippingReportSectionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * A section of the report the shipping line asks for (H61), named as the shipping line writes it in its file
 * («Damper1 Superior»). It is a column of the GWF report (H59) and takes from the kit of each assignment one device of
 * its type: the devices of a type, by serial number from the lowest, go to the sections of that type in their order.
 * It is not a section of the inspection (H11).
 *
 * @property int $id
 * @property string $name
 * @property int $security_device_type_id
 * @property int|null $sort_order Its place among the active ones, from 1; null when it is deactivated.
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read SecurityDeviceType $securityDeviceType
 */
#[Fillable(['name', 'security_device_type_id', 'sort_order'])]
class ShippingReportSection extends Model
{
    /** @use HasFactory<ShippingReportSectionFactory> */
    use HasFactory, SoftDeletes;

    /**
     * Get the type of device the section takes from the kit, even if it was deactivated afterwards.
     *
     * @return BelongsTo<SecurityDeviceType, $this>
     */
    public function securityDeviceType(): BelongsTo
    {
        return $this->belongsTo(SecurityDeviceType::class)->withTrashed();
    }
}
