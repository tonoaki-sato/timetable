<?php

namespace App\Services\SiteMap\Handlers;

use App\DTOs\SiteMap\SiteMapConeSummaryDTO;
use App\Enums\BarricadeType;
use App\Enums\ConeBarStyle;
use App\Enums\ConeColor;
use App\Enums\SiteMapType;
use App\Models\SiteMap;
use App\Models\SiteMapBarricade;
use App\Models\SiteMapCallout;
use App\Models\SiteMapCone;
use App\Models\SiteMapConeBar;
use App\Models\SiteMapPlacement;
use App\Repositories\Contracts\SiteMapCalloutRepositoryInterface;
use App\Repositories\Contracts\SiteMapConeRepositoryInterface;
use App\Repositories\Contracts\SiteMapPlacementRepositoryInterface;
use App\Repositories\Contracts\SiteMapRepositoryInterface;
use App\Services\SiteMap\Contracts\SiteMapTypeHandlerInterface;
use App\Services\SiteMap\SiteMapConeEquipmentPaletteResolver;
use App\Services\SiteMap\SiteMapConeEquipmentSyncService;
use App\Services\SiteMapPdf\CalloutSymbolRenderer;
use App\Services\SiteMapPdf\SiteMapConeSymbolRenderer;
use Dompdf\Adapter\CPDF;
use Illuminate\Database\Eloquent\Collection;
use Override;

class SiteMapConeHandler implements SiteMapTypeHandlerInterface
{
    public function __construct(
        protected SiteMapConeRepositoryInterface $coneRepository,
        protected SiteMapCalloutRepositoryInterface $calloutRepository,
        protected SiteMapRepositoryInterface $siteMapRepository,
        protected SiteMapPlacementRepositoryInterface $placementRepository,
        protected SiteMapConeEquipmentPaletteResolver $paletteResolver,
        protected SiteMapConeEquipmentSyncService $equipmentSyncService,
        protected SiteMapConeSymbolRenderer $symbolRenderer,
        protected CalloutSymbolRenderer $calloutSymbolRenderer,
    ) {}

    #[Override]
    public function type(): SiteMapType
    {
        return SiteMapType::Cone;
    }

    /**
     * @param  Collection<int, SiteMapCone>  $cones
     * @param  Collection<int, SiteMapConeBar>  $bars
     * @param  Collection<int, SiteMapBarricade>  $barricades
     * @param  Collection<int, SiteMapCallout>  $callouts
     */
    public function buildSummary(
        Collection $cones,
        Collection $bars,
        Collection $barricades,
        Collection $callouts,
    ): SiteMapConeSummaryDTO {
        $adjacency = [];
        foreach ($cones as $cone) {
            $adjacency[$cone->id] = [];
        }
        foreach ($bars as $bar) {
            if (isset($adjacency[$bar->start_cone_id], $adjacency[$bar->end_cone_id])) {
                $adjacency[$bar->start_cone_id][] = $bar->end_cone_id;
                $adjacency[$bar->end_cone_id][] = $bar->start_cone_id;
            }
        }

        $standaloneCount = 0;
        $linkedCount = 0;
        $linkedGroupsCount = 0;
        $visited = [];

        foreach ($cones as $cone) {
            $cid = $cone->id;
            if (isset($visited[$cid])) {
                continue;
            }

            if ($adjacency[$cid] === []) {
                $visited[$cid] = true;
                $standaloneCount++;

                continue;
            }

            $queue = [$cid];
            $visited[$cid] = true;
            $componentSize = 0;

            while ($queue !== []) {
                $curr = array_shift($queue);
                $componentSize++;
                foreach ($adjacency[$curr] as $next) {
                    if (! isset($visited[$next])) {
                        $visited[$next] = true;
                        $queue[] = $next;
                    }
                }
            }

            if ($componentSize >= 2) {
                $linkedGroupsCount++;
                $linkedCount += $componentSize;
            } else {
                $standaloneCount += $componentSize;
            }
        }

        $colorBreakdown = [];
        foreach (ConeColor::cases() as $case) {
            $colorBreakdown[$case->value] = 0;
        }
        foreach ($cones as $cone) {
            $key = $cone->color->value;
            $colorBreakdown[$key] = ($colorBreakdown[$key] ?? 0) + 1;
        }

        $barStyleBreakdown = [];
        foreach (ConeBarStyle::cases() as $case) {
            $barStyleBreakdown[$case->value] = 0;
        }
        foreach ($bars as $bar) {
            $key = $bar->bar_style->value;
            $barStyleBreakdown[$key] = ($barStyleBreakdown[$key] ?? 0) + 1;
        }

        $conesCount = $cones->count();
        $weightsCount = $cones->whereNotNull('weight_equipment_id')->count();
        if ($weightsCount === 0 && $conesCount > 0) {
            $weightsCount = $conesCount;
        }

        return new SiteMapConeSummaryDTO(
            conesCount: $conesCount,
            standaloneConesCount: $standaloneCount,
            linkedConesCount: $linkedCount,
            linkedGroupsCount: $linkedGroupsCount,
            weightsCount: $weightsCount,
            barsCount: $bars->count(),
            barricadesTypeACount: $barricades->where('barricade_type', BarricadeType::TypeA->value)->count(),
            barricadesResinPipeCount: $barricades->where('barricade_type', BarricadeType::ResinPipe->value)->count(),
            calloutsCount: $callouts->count(),
            colorBreakdown: $colorBreakdown,
            barStyleBreakdown: $barStyleBreakdown,
        );
    }

    /**
     * 同一年次の最新ブース・設備配置図から参考配置を取得
     *
     * @return Collection<int, SiteMapPlacement>
     */
    public function getReferenceBoothPlacements(SiteMap $siteMap): Collection
    {
        $boothMap = $this->siteMapRepository->findLatestForEditionAndType(
            (int) $siteMap->festival_edition_id,
            SiteMapType::BoothFacility
        );

        if ($boothMap === null) {
            return new Collection;
        }

        return $this->placementRepository->getForSiteMap($boothMap);
    }

    #[Override]
    public function buildEditorPayload(SiteMap $siteMap): array
    {
        $siteMap->loadMissing(['festivalEdition', 'siteBaseMap']);
        $edition = $siteMap->festivalEdition;

        $cones = $this->coneRepository->getCones($siteMap);
        $bars = $this->coneRepository->getBars($siteMap);
        $barricades = $this->coneRepository->getBarricades($siteMap);
        $callouts = $this->calloutRepository->listForSiteMap($siteMap);
        $boothPlacements = $this->getReferenceBoothPlacements($siteMap);
        $summary = $this->buildSummary($cones, $bars, $barricades, $callouts);
        $palette = $edition !== null ? $this->paletteResolver->buildPaletteMetadata($edition) : [];

        return [
            'cones' => $cones->values()->all(),
            'bars' => $bars->values()->all(),
            'barricades' => $barricades->values()->all(),
            'callouts' => $callouts->map(static fn (SiteMapCallout $c): array => $c->presenter()->toApiArray())->values()->all(),
            'booth_placements' => $boothPlacements->map(static fn (SiteMapPlacement $p): array => [
                'id' => $p->id,
                'pos_x' => (float) $p->pos_x,
                'pos_y' => (float) $p->pos_y,
                'width' => (float) $p->width,
                'height' => (float) $p->height,
                'rotation' => (int) $p->rotation,
                'display_text' => $p->presenter()->displayText(),
                'color_theme' => $p->presenter()->colorTheme(),
            ])->values()->all(),
            'summary' => $summary->toArray(),
            'equipment_palette' => $palette,
            'endpoints' => [
                'data' => route('site-maps.cone.data', $siteMap),
                'clear' => route('site-maps.cone.clear', $siteMap),
                'cones_store' => route('site-maps.cones.store', $siteMap),
                'cones_bulk' => route('site-maps.cones.bulk-update', $siteMap),
                'cones_base' => url('/site-maps/'.$siteMap->id.'/cones'),
                'cone_lines_store' => route('site-maps.cone-lines.store', $siteMap),
                'bars_store' => route('site-maps.cone-bars.store', $siteMap),
                'bars_base' => url('/site-maps/'.$siteMap->id.'/cone-bars'),
                'barricades_store' => route('site-maps.cone-barricades.store', $siteMap),
                'barricades_bulk' => route('site-maps.cone-barricades.bulk-update', $siteMap),
                'barricades_base' => url('/site-maps/'.$siteMap->id.'/cone-barricades'),
                'callouts_store' => route('site-maps.callouts.store', $siteMap),
                'callouts_base' => url('/site-maps/'.$siteMap->id.'/callouts'),
            ],
        ];
    }

    #[Override]
    public function buildPreviewPayload(SiteMap $siteMap): array
    {
        $siteMap->loadMissing(['festivalEdition', 'siteBaseMap']);
        $cones = $this->coneRepository->getCones($siteMap);
        $bars = $this->coneRepository->getBars($siteMap);
        $barricades = $this->coneRepository->getBarricades($siteMap);
        $callouts = $this->calloutRepository->listForSiteMap($siteMap);
        $summary = $this->buildSummary($cones, $bars, $barricades, $callouts);

        return [
            'cones' => $cones->values()->all(),
            'bars' => $bars->values()->all(),
            'barricades' => $barricades->values()->all(),
            'callouts' => $callouts->map(static fn (SiteMapCallout $c): array => $c->presenter()->toApiArray())->values()->all(),
            'summary' => $summary->toArray(),
        ];
    }

    #[Override]
    public function renderPdfLayer(CPDF $canvas, string $font, SiteMap $siteMap, array $options = []): void
    {
        $siteMap->loadMissing(['festivalEdition', 'siteBaseMap']);
        $siteBaseMap = $siteMap->siteBaseMap;
        $scaleRatio = max(0.1, (float) ($siteBaseMap?->scale_ratio ?? 7.0866));

        $enhanced = array_key_exists('enhanced', $options) ? (bool) $options['enhanced'] : true;
        $showBooths = array_key_exists('show_booths', $options) ? (bool) $options['show_booths'] : false;

        $cones = $this->coneRepository->getCones($siteMap);
        $bars = $this->coneRepository->getBars($siteMap);
        $barricades = $this->coneRepository->getBarricades($siteMap);
        $callouts = $this->calloutRepository->listForSiteMap($siteMap);
        $summary = $this->buildSummary($cones, $bars, $barricades, $callouts);

        if ($showBooths) {
            $boothPlacements = $this->getReferenceBoothPlacements($siteMap);
            if ($boothPlacements->isNotEmpty()) {
                $this->symbolRenderer->drawBoothReferenceLayer($canvas, $boothPlacements);
            }
        }

        $conesById = $cones->keyBy('id');
        foreach ($bars as $bar) {
            $startCone = $conesById->get($bar->start_cone_id);
            $endCone = $conesById->get($bar->end_cone_id);
            if ($startCone && $endCone) {
                $this->symbolRenderer->drawConeBar($canvas, $bar, $startCone, $endCone, $scaleRatio, $enhanced);
            }
        }

        foreach ($barricades as $barricade) {
            $this->symbolRenderer->drawBarricade($canvas, $font, $barricade, $scaleRatio, $enhanced);
        }

        foreach ($cones as $cone) {
            $this->symbolRenderer->drawCone($canvas, $font, $cone, $scaleRatio, $enhanced);
        }

        foreach ($callouts as $callout) {
            $this->calloutSymbolRenderer->drawCallout($canvas, $font, $callout);
        }

        $this->symbolRenderer->drawLegendBox($canvas, $font, $siteMap, $summary, $enhanced);
    }

    #[Override]
    public function onAfterDelete(SiteMap $siteMap, ?int $userId = null): void
    {
        $siteMap->loadMissing('festivalEdition');
        if ($siteMap->festivalEdition !== null) {
            $extraIds = array_values(array_unique(array_filter(array_merge(
                $siteMap->relationLoaded('siteMapCones')
                    ? $siteMap->siteMapCones->flatMap(static fn (SiteMapCone $c): array => [$c->equipment_id, $c->weight_equipment_id])->all()
                    : [],
                $siteMap->relationLoaded('siteMapConeBars')
                    ? $siteMap->siteMapConeBars->pluck('equipment_id')->all()
                    : [],
                $siteMap->relationLoaded('siteMapBarricades')
                    ? $siteMap->siteMapBarricades->pluck('equipment_id')->all()
                    : []
            ))));

            $this->equipmentSyncService->syncRequiredQuantitiesForEdition($siteMap->festivalEdition, $userId, $extraIds);
        }
    }
}
