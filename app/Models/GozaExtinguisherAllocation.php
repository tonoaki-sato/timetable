<?php

namespace App\Models;

use App\Enums\Goza\GozaExtinguisherAllocationType;
use App\Enums\Goza\GozaExtinguisherStatus;
use Database\Factories\GozaExtinguisherAllocationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'timetable_id',
    'extinguisher_code',
    'allocation_type',
    'distribution_status',
    'distributed_at',
    'collected_at',
    'notes',
])]
class GozaExtinguisherAllocation extends Model
{
    /** @use HasFactory<GozaExtinguisherAllocationFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'timetable_id' => 'integer',
            'distributed_at' => 'datetime',
            'collected_at' => 'datetime',
        ];
    }

    public function getAllocationTypeEnumAttribute(): GozaExtinguisherAllocationType
    {
        return GozaExtinguisherAllocationType::tryFrom((string) $this->allocation_type) ?? GozaExtinguisherAllocationType::Single;
    }

    public function getDistributionStatusEnumAttribute(): GozaExtinguisherStatus
    {
        return GozaExtinguisherStatus::tryFrom((string) $this->distribution_status) ?? GozaExtinguisherStatus::Planned;
    }

    public function timetable(): BelongsTo
    {
        return $this->belongsTo(Timetable::class, 'timetable_id');
    }

    public function layoutItems(): HasMany
    {
        return $this->hasMany(LayoutItem::class, 'extinguisher_allocation_id')->orderBy('code');
    }
}
