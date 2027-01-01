<?php

namespace App\Models;

use App\Enums\RentalBreakdownAggregationMode;
use App\Enums\RentalBreakdownDisplayMode;
use Database\Factories\RentalBreakdownGroupFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * レンタル料内訳表グループモデル（1階層・シンプル構成）
 *
 * @property int $id
 * @property int $festival_edition_id
 * @property string|null $sub_label
 * @property string $name
 * @property string $display_mode
 * @property string $aggregation_mode
 * @property bool $show_summary_column
 * @property bool $auto_include_goza
 * @property int $display_order
 * @property bool $is_visible
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'festival_edition_id',
    'sub_label',
    'name',
    'display_mode',
    'aggregation_mode',
    'show_summary_column',
    'auto_include_goza',
    'display_order',
    'is_visible',
])]
class RentalBreakdownGroup extends Model
{
    /** @use HasFactory<RentalBreakdownGroupFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'festival_edition_id' => 'integer',
            'show_summary_column' => 'boolean',
            'auto_include_goza' => 'boolean',
            'display_order' => 'integer',
            'is_visible' => 'boolean',
        ];
    }

    public function getDisplayModeEnumAttribute(): RentalBreakdownDisplayMode
    {
        return RentalBreakdownDisplayMode::tryFrom((string) $this->display_mode) ?? RentalBreakdownDisplayMode::Expand;
    }

    public function getAggregationModeEnumAttribute(): RentalBreakdownAggregationMode
    {
        return RentalBreakdownAggregationMode::tryFrom((string) $this->aggregation_mode) ?? RentalBreakdownAggregationMode::Sum;
    }

    /**
     * @return BelongsTo<FestivalEdition, $this>
     */
    public function festivalEdition(): BelongsTo
    {
        return $this->belongsTo(FestivalEdition::class, 'festival_edition_id');
    }

    /**
     * @return BelongsToMany<BoothFacilityMaster, $this>
     */
    public function boothFacilityMasters(): BelongsToMany
    {
        return $this->belongsToMany(
            BoothFacilityMaster::class,
            'rental_breakdown_group_masters',
            'rental_breakdown_group_id',
            'booth_facility_master_id'
        )
            ->withPivot([
                'display_order',
                'is_visible',
                'custom_header_top',
                'custom_header_bottom',
            ])
            ->withTimestamps()
            ->orderBy('rental_breakdown_group_masters.display_order')
            ->orderBy('booth_facility_masters.id');
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('display_order')->orderBy('id');
    }
}
