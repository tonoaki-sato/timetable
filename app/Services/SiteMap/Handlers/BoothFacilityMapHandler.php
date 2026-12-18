<?php

namespace App\Services\SiteMap\Handlers;

use App\Enums\ParticipationDay;
use App\Enums\SiteMapShape;
use App\Enums\SiteMapType;
use App\Models\BoothFacilityMaster;
use App\Models\SiteMap;
use App\Models\SiteMapCallout;
use App\Models\SiteMapPlacement;
use App\Repositories\Contracts\AreaRepositoryInterface;
use App\Repositories\Contracts\BoothFacilityMasterRepositoryInterface;
use App\Repositories\Contracts\SiteMapCalloutRepositoryInterface;
use App\Repositories\Contracts\SiteMapPlacementRepositoryInterface;
use App\Services\SiteMap\Contracts\SiteMapTypeHandlerInterface;
use App\Services\SiteMapPdf\CalloutSymbolRenderer;
use App\Services\SiteMapPdf\PlacementSymbolRenderer;
use Dompdf\Adapter\CPDF;
use Override;

class BoothFacilityMapHandler implements SiteMapTypeHandlerInterface
{
    public function __construct(
        protected SiteMapPlacementRepositoryInterface $placementRepository,
        protected BoothFacilityMasterRepositoryInterface $masterRepository,
        protected AreaRepositoryInterface $areaRepository,
        protected SiteMapCalloutRepositoryInterface $calloutRepository,
        protected PlacementSymbolRenderer $symbolRenderer,
        protected CalloutSymbolRenderer $calloutSymbolRenderer,
    ) {}

    #[Override]
    public function type(): SiteMapType
    {
        return SiteMapType::BoothFacility;
    }

    #[Override]
    public function buildEditorPayload(SiteMap $siteMap): array
    {
        $siteMap->loadMissing(['festivalEdition', 'siteBaseMap']);
        $edition = $siteMap->festivalEdition;

        $placements = $this->placementRepository->getForSiteMap($siteMap);
        $callouts = $this->calloutRepository->listForSiteMap($siteMap);
        $masters = $edition !== null
            ? $this->masterRepository->getForFestivalEdition($edition->id)
            : collect();
        $areas = $this->areaRepository->getActiveOrdered();

        $serializedPlacements = $placements
            ->map(static fn (SiteMapPlacement $placement): array => $placement->presenter()->toApiArray())
            ->values()
            ->all();

        $mastersMeta = $masters
            ->map(static fn (BoothFacilityMaster $master): array => $master->presenter()->toEditorMeta())
            ->values()
            ->all();

        $participationDayOptions = array_map(
            static fn (ParticipationDay $day): array => [
                'value' => $day->value,
                'label' => $day->label(),
                'icon' => $day->icon(),
                'badge' => $day->badgeClasses(),
            ],
            ParticipationDay::cases()
        );

        $areaOptions = $areas->map(static fn ($area): array => [
            'id' => (int) $area->id,
            'name' => (string) $area->name,
        ])->values()->all();

        return [
            'shapes_meta' => SiteMapShape::allMetadataByKey(),
            'placements' => $serializedPlacements,
            'callouts' => $callouts
                ->map(static fn (SiteMapCallout $callout): array => $callout->presenter()->toApiArray())
                ->values()
                ->all(),
            'masters_meta' => $mastersMeta,
            'participation_days' => $participationDayOptions,
            'areas' => $areaOptions,
            'endpoints' => [
                'placements_index' => route('site-maps.booth-placements.index', $siteMap),
                'placements_store' => route('site-maps.booth-placements.store', $siteMap),
                'placements_bulk_update' => route('site-maps.booth-placements.bulk-update', $siteMap),
                'placements_clear' => route('site-maps.booth-placements.clear', $siteMap),
                'placement_base' => url('/site-maps/'.$siteMap->id.'/booth-placements'),
                'callouts_store' => route('site-maps.callouts.store', $siteMap),
                'callouts_base' => url('/site-maps/'.$siteMap->id.'/callouts'),
            ],
        ];
    }

    #[Override]
    public function buildPreviewPayload(SiteMap $siteMap): array
    {
        $siteMap->loadMissing(['festivalEdition', 'siteBaseMap']);
        $placements = $this->placementRepository->getForSiteMap($siteMap);
        $callouts = $this->calloutRepository->listForSiteMap($siteMap);

        $serialized = $placements
            ->map(static fn (SiteMapPlacement $placement): array => $placement->presenter()->toApiArray())
            ->values()
            ->all();

        $boothCount = 0;
        $facilityCount = 0;
        $waterCount = 0;
        foreach ($placements as $p) {
            if ($p->presenter()->effectiveShape() === SiteMapShape::WaterSupply) {
                $waterCount++;
            }
            if ($p->boothFacilityMaster?->isFacility()) {
                $facilityCount++;
            } else {
                $boothCount++;
            }
        }

        return [
            'shapes_meta' => SiteMapShape::allMetadataByKey(),
            'placements' => $serialized,
            'callouts' => $callouts
                ->map(static fn (SiteMapCallout $callout): array => $callout->presenter()->toApiArray())
                ->values()
                ->all(),
            'summary' => [
                'total_placements' => $placements->count(),
                'booth_count' => $boothCount,
                'facility_count' => $facilityCount,
                'water_supply_count' => $waterCount,
                'callouts_count' => $callouts->count(),
            ],
        ];
    }

    #[Override]
    public function renderPdfLayer(CPDF $canvas, string $font, SiteMap $siteMap, array $options = []): void
    {
        $siteMap->loadMissing('siteBaseMap');
        $siteBaseMap = $siteMap->siteBaseMap;
        $placements = $this->placementRepository->getForSiteMap($siteMap);
        $callouts = $this->calloutRepository->listForSiteMap($siteMap);

        // 給水20m衛生サークルレイヤー（最背面）
        foreach ($placements as $placement) {
            if ($placement->presenter()->hasHygieneCircle() && $placement->show_hygiene_circle) {
                $this->symbolRenderer->drawWaterHygieneCircle($canvas, $placement, $siteBaseMap);
            }
        }

        // 配置オブジェクトレイヤー（zIndex 順）
        $sorted = $placements->sortBy(static fn (SiteMapPlacement $p): array => [$p->presenter()->zIndex(), $p->id]);
        foreach ($sorted as $placement) {
            $this->symbolRenderer->drawPlacementNode($canvas, $font, $placement);
        }

        // 吹き出し・独立メモレイヤー（最前面）
        foreach ($callouts as $callout) {
            $this->calloutSymbolRenderer->drawCallout($canvas, $font, $callout);
        }
    }

    #[Override]
    public function onAfterDelete(SiteMap $siteMap, ?int $userId = null): void
    {
        // ブース・設備配置図の削除後は特別な後処理不要
    }
}
