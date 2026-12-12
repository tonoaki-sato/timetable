<?php

namespace App\Models;

use App\Enums\VisitorMap\VisitorFacilityKind;
use App\Enums\VisitorMap\VisitorMapSection;
use Database\Factories\VisitorMapFacilityFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'visitor_map_id',
    'map_section',
    'booth_facility_master_id',
    'site_map_placement_id',
    'facility_kind',
    'label',
    'pos_x',
    'pos_y',
    'scale',
    'rotation',
    'color_hex',
    'show_in_legend',
])]
class VisitorMapFacility extends Model
{
    /** @use HasFactory<VisitorMapFacilityFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'visitor_map_id' => 'integer',
            'map_section' => VisitorMapSection::class,
            'booth_facility_master_id' => 'integer',
            'site_map_placement_id' => 'integer',
            'facility_kind' => VisitorFacilityKind::class,
            'pos_x' => 'float',
            'pos_y' => 'float',
            'scale' => 'float',
            'rotation' => 'integer',
            'show_in_legend' => 'boolean',
        ];
    }

    public function visitorMap(): BelongsTo
    {
        return $this->belongsTo(VisitorMap::class, 'visitor_map_id');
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
