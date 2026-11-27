<?php

namespace App\Models;

use App\Enums\Goza\GozaVendorRelationType;
use Database\Factories\VendorRelationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'vendor_id',
    'related_vendor_id',
    'relation_type',
    'reason',
])]
class VendorRelation extends Model
{
    /** @use HasFactory<VendorRelationFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'vendor_id' => 'integer',
            'related_vendor_id' => 'integer',
        ];
    }

    public function getRelationTypeEnumAttribute(): GozaVendorRelationType
    {
        return GozaVendorRelationType::tryFrom((string) $this->relation_type) ?? GozaVendorRelationType::Avoid;
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendor_id');
    }

    public function relatedVendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'related_vendor_id');
    }
}
