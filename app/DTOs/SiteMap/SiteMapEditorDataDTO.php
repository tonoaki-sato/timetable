<?php

namespace App\DTOs\SiteMap;

use App\Models\Area;
use App\Models\BoothFacilityMaster;
use App\Models\SiteBaseMap;
use App\Models\SiteMapPlacement;
use Illuminate\Database\Eloquent\Collection;

readonly class SiteMapEditorDataDTO
{
    /**
     * @param  Collection<int, SiteBaseMap>  $availableBaseMaps
     * @param  array<string, array<string, mixed>>  $shapesMeta
     * @param  Collection<int, SiteMapPlacement>  $placements
     * @param  array<int, array<string, mixed>>  $serializedPlacements
     * @param  Collection<int, BoothFacilityMaster>  $masters
     * @param  Collection<int, Area>  $areas
     * @param  array<int, array<string, mixed>>  $mastersMeta
     */
    public function __construct(
        public SiteBaseMap $siteBaseMap,
        public Collection $availableBaseMaps,
        public array $shapesMeta,
        public Collection $placements,
        public array $serializedPlacements,
        public Collection $masters,
        public Collection $areas,
        public array $mastersMeta,
    ) {}
}
