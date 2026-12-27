<?php

namespace App\Models;

use App\Enums\VisitorMap\VisitorMapSection;
use App\Enums\VisitorMap\VisitorSpotToiletType;
use App\Presenters\VisitorMapSpotPresenter;
use Database\Factories\VisitorMapSpotFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'visitor_map_id',
    'visitor_map_category_id',
    'map_section',
    'booth_facility_master_id',
    'site_map_placement_id',
    'pin_number',
    'booth_code',
    'name',
    'sub_category',
    'description',
    'is_cancelled',
    'show_on_map',
    'show_in_card_list',
    'toilet_type',
    'has_nursing_room',
    'pin_x',
    'pin_y',
    'label_text',
    'label_x',
    'label_y',
    'show_leader_line',
    'display_order',
    'notes',
])]
class VisitorMapSpot extends Model
{
    /** @use HasFactory<VisitorMapSpotFactory> */
    use HasFactory;

    protected ?VisitorMapSpotPresenter $presenterInstance = null;

    public function presenter(): VisitorMapSpotPresenter
    {
        return $this->presenterInstance ??= new VisitorMapSpotPresenter($this);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'visitor_map_id' => 'integer',
            'visitor_map_category_id' => 'integer',
            'map_section' => VisitorMapSection::class,
            'booth_facility_master_id' => 'integer',
            'site_map_placement_id' => 'integer',
            'pin_number' => 'integer',
            'is_cancelled' => 'boolean',
            'show_on_map' => 'boolean',
            'show_in_card_list' => 'boolean',
            'toilet_type' => VisitorSpotToiletType::class,
            'has_nursing_room' => 'boolean',
            'pin_x' => 'float',
            'pin_y' => 'float',
            'label_x' => 'float',
            'label_y' => 'float',
            'show_leader_line' => 'boolean',
            'display_order' => 'integer',
        ];
    }

    public function visitorMap(): BelongsTo
    {
        return $this->belongsTo(VisitorMap::class, 'visitor_map_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(VisitorMapCategory::class, 'visitor_map_category_id');
    }

    public function boothFacilityMaster(): BelongsTo
    {
        return $this->belongsTo(BoothFacilityMaster::class, 'booth_facility_master_id');
    }

    public function siteMapPlacement(): BelongsTo
    {
        return $this->belongsTo(SiteMapPlacement::class, 'site_map_placement_id');
    }
}
