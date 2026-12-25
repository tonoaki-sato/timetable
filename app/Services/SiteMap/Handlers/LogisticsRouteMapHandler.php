<?php

namespace App\Services\SiteMap\Handlers;

use App\Enums\LogisticsDayPhase;
use App\Enums\LogisticsPointType;
use App\Enums\LogisticsRouteDirection;
use App\Enums\SiteMapType;
use App\Models\Equipment;
use App\Models\FestivalEditionEquipment;
use App\Models\Location;
use App\Models\SiteMap;
use App\Models\SiteMapCallout;
use App\Models\SiteMapLogisticsPoint;
use App\Models\SiteMapLogisticsRoute;
use App\Models\SiteMapPlacement;
use App\Repositories\Contracts\SiteMapCalloutRepositoryInterface;
use App\Repositories\Contracts\SiteMapLogisticsRepositoryInterface;
use App\Repositories\Contracts\SiteMapPlacementRepositoryInterface;
use App\Repositories\Contracts\SiteMapRepositoryInterface;
use App\Services\SiteMap\Contracts\SiteMapTypeHandlerInterface;
use App\Services\SiteMapPdf\CalloutSymbolRenderer;
use App\Services\SiteMapPdf\LogisticsRouteSymbolRenderer;
use App\Services\SiteMapPdf\SiteMapConeSymbolRenderer;
use Dompdf\Adapter\CPDF;
use Illuminate\Database\Eloquent\Collection;
use Override;

class LogisticsRouteMapHandler implements SiteMapTypeHandlerInterface
{
    public function __construct(
        protected SiteMapLogisticsRepositoryInterface $logisticsRepository,
        protected SiteMapCalloutRepositoryInterface $calloutRepository,
        protected SiteMapRepositoryInterface $siteMapRepository,
        protected SiteMapPlacementRepositoryInterface $placementRepository,
        protected LogisticsRouteSymbolRenderer $symbolRenderer,
        protected SiteMapConeSymbolRenderer $coneSymbolRenderer,
        protected CalloutSymbolRenderer $calloutSymbolRenderer,
    ) {}

    #[Override]
    public function type(): SiteMapType
    {
        return SiteMapType::LogisticsRoute;
    }

    /**
     * 指定年次の festival_edition_equipments (required_quantity > 0) を取得
     *
     * @return list<array<string, mixed>>
     */
    public function getEditionRequiredEquipments(int $festivalEditionId): array
    {
        return FestivalEditionEquipment::query()
            ->with(['equipment.storageLocation', 'equipment.ownerStaff'])
            ->where('festival_edition_id', $festivalEditionId)
            ->where('required_quantity', '>', 0)
            ->orderBy('equipment_id')
            ->get()
            ->map(static function (FestivalEditionEquipment $row): array {
                $eq = $row->equipment;

                return [
                    'equipment_id' => (int) $row->equipment_id,
                    'code' => $eq?->code,
                    'name' => (string) ($eq?->name ?? '不明な機材'),
                    'specification' => $eq?->specification,
                    'unit' => (string) ($eq?->unit ?: '個'),
                    'type' => (string) ($eq?->type ?? 'committee'),
                    'storage_location_id' => $eq?->storage_location_id ? (int) $eq->storage_location_id : null,
                    'storage_location_name' => $eq?->storageLocation?->name,
                    'required_quantity' => (int) $row->required_quantity,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * 全機材マスター一覧（年次必要数と突き合わせ）を取得
     *
     * @return list<array<string, mixed>>
     */
    public function getAllMasterEquipments(int $festivalEditionId): array
    {
        $requiredMap = FestivalEditionEquipment::query()
            ->where('festival_edition_id', $festivalEditionId)
            ->pluck('required_quantity', 'equipment_id');

        return Equipment::query()
            ->with(['storageLocation'])
            ->ordered()
            ->get()
            ->map(static function (Equipment $eq) use ($requiredMap): array {
                return [
                    'equipment_id' => (int) $eq->id,
                    'code' => $eq->code,
                    'name' => (string) $eq->name,
                    'specification' => $eq->specification,
                    'unit' => (string) ($eq->unit ?: '個'),
                    'type' => (string) ($eq->type ?? 'committee'),
                    'storage_location_id' => $eq->storage_location_id ? (int) $eq->storage_location_id : null,
                    'storage_location_name' => $eq->storageLocation?->name,
                    'required_quantity' => (int) ($requiredMap[$eq->id] ?? 0),
                ];
            })
            ->values()
            ->all();
    }

    /**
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
        $editionId = (int) $siteMap->festival_edition_id;

        $routes = $this->logisticsRepository->getRoutes($siteMap);
        $points = $this->logisticsRepository->getPoints($siteMap);
        $callouts = $this->calloutRepository->listForSiteMap($siteMap);
        $requiredEquipments = $this->getEditionRequiredEquipments($editionId);
        $allEquipments = $this->getAllMasterEquipments($editionId);
        $boothPlacements = $this->getReferenceBoothPlacements($siteMap);
        $locations = Location::query()
            ->with(['type', 'schedules', 'storedEquipments'])
            ->where('is_active', true)
            ->orderBy('display_order')
            ->orderBy('id')
            ->get();

        $dayPhases = array_map(static fn (LogisticsDayPhase $case): array => [
            'value' => $case->value,
            'label' => $case->label(),
            'short_label' => $case->shortLabel(),
            'order' => $case->order(),
        ], LogisticsDayPhase::cases());

        $directions = array_map(static fn (LogisticsRouteDirection $case): array => [
            'value' => $case->value,
            'label' => $case->label(),
            'short_label' => $case->shortLabel(),
            'default_color_hex' => $case->defaultColorHex(),
        ], LogisticsRouteDirection::cases());

        $pointTypes = array_map(static fn (LogisticsPointType $case): array => [
            'value' => $case->value,
            'label' => $case->label(),
            'short_label' => $case->shortLabel(),
            'icon' => $case->icon(),
            'default_color_hex' => $case->defaultColorHex(),
        ], LogisticsPointType::cases());

        return [
            'routes' => $routes->map(fn (SiteMapLogisticsRoute $r): array => $this->serializeRoute($r))->values()->all(),
            'points' => $points->map(fn (SiteMapLogisticsPoint $p): array => $this->serializePoint($p))->values()->all(),
            'callouts' => $callouts->map(static fn (SiteMapCallout $c): array => $c->presenter()->toApiArray())->values()->all(),
            'edition_equipments' => $requiredEquipments,
            'all_equipments' => $allEquipments,
            'has_edition_equipments' => $requiredEquipments !== [],
            'equipment_requirements_url' => route('equipments.requirements.index', ['festival_edition_id' => $editionId]),
            'locations' => $locations->map(function (Location $loc): array {
                $typeName = (string) ($loc->type?->name ?? '');
                $suggestedPointType = match ($typeName) {
                    'storage' => LogisticsPointType::Storage->value,
                    'parking' => LogisticsPointType::Unloading->value,
                    'open_space', 'community_space' => LogisticsPointType::Staging->value,
                    default => LogisticsPointType::Destination->value,
                };
                $schedulesSummary = $loc->is_all_day
                    ? '終日利用可'
                    : $loc->schedules
                        ->map(static fn ($s): string => $s->start_at?->format('m/d H:i').'〜'.$s->end_at?->format('m/d H:i'))
                        ->implode(', ');

                return [
                    'id' => (int) $loc->id,
                    'name' => (string) $loc->name,
                    'type_name' => $typeName,
                    'type_label' => (string) ($loc->type?->label ?? '拠点'),
                    'suggested_point_type' => $suggestedPointType,
                    'notes' => $loc->notes,
                    'is_all_day' => (bool) $loc->is_all_day,
                    'schedules_summary' => $schedulesSummary !== '' ? $schedulesSummary : null,
                    'stored_equipment_ids' => $loc->storedEquipments->pluck('id')->map(static fn ($id): int => (int) $id)->values()->all(),
                ];
            })->values()->all(),
            'day_phases' => $dayPhases,
            'directions' => $directions,
            'point_types' => $pointTypes,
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
            'endpoints' => [
                'data' => route('site-maps.logistics.data', $siteMap),
                'clear' => route('site-maps.logistics.clear', $siteMap),
                'routes_store' => route('site-maps.logistics-routes.store', $siteMap),
                'routes_reorder' => route('site-maps.logistics-routes.reorder', $siteMap),
                'routes_base' => url('/site-maps/'.$siteMap->id.'/logistics-routes'),
                'points_store' => route('site-maps.logistics-points.store', $siteMap),
                'points_base' => url('/site-maps/'.$siteMap->id.'/logistics-points'),
                'callouts_store' => route('site-maps.callouts.store', $siteMap),
                'callouts_base' => url('/site-maps/'.$siteMap->id.'/callouts'),
            ],
        ];
    }

    #[Override]
    public function buildPreviewPayload(SiteMap $siteMap): array
    {
        $routes = $this->logisticsRepository->getRoutes($siteMap);
        $points = $this->logisticsRepository->getPoints($siteMap);
        $callouts = $this->calloutRepository->listForSiteMap($siteMap);

        return [
            'routes' => $routes->map(fn (SiteMapLogisticsRoute $r): array => $this->serializeRoute($r))->values()->all(),
            'points' => $points->map(fn (SiteMapLogisticsPoint $p): array => $this->serializePoint($p))->values()->all(),
            'callouts' => $callouts->map(static fn (SiteMapCallout $c): array => $c->presenter()->toApiArray())->values()->all(),
            'summary' => [
                'routes_count' => $routes->count(),
                'points_count' => $points->count(),
                'callouts_count' => $callouts->count(),
                'assigned_equipment_lines_count' => $routes->sum(static fn (SiteMapLogisticsRoute $r): int => $r->equipments->count()),
            ],
        ];
    }

    #[Override]
    public function renderPdfLayer(CPDF $canvas, string $font, SiteMap $siteMap, array $options = []): void
    {
        $siteMap->loadMissing(['festivalEdition', 'siteBaseMap']);
        $showBooths = array_key_exists('show_booths', $options) ? (bool) $options['show_booths'] : false;
        $showEqBadges = array_key_exists('show_eq_badges', $options) ? (bool) $options['show_eq_badges'] : true;
        $rawPhase = isset($options['phase']) ? (string) $options['phase'] : null;
        $phaseEnum = $rawPhase ? LogisticsDayPhase::tryFrom($rawPhase) : null;

        $routes = $this->logisticsRepository->getRoutes($siteMap);
        if ($phaseEnum !== null) {
            $routes = $routes->filter(static fn (SiteMapLogisticsRoute $r): bool => $r->day_phase === $phaseEnum->value)->values();
        }
        $points = $this->logisticsRepository->getPoints($siteMap);
        $callouts = $this->calloutRepository->listForSiteMap($siteMap);

        // 1. ブース参考レイヤー（任意）
        if ($showBooths) {
            $boothPlacements = $this->getReferenceBoothPlacements($siteMap);
            if ($boothPlacements->isNotEmpty()) {
                $this->coneSymbolRenderer->drawBoothReferenceLayer($canvas, $boothPlacements);
            }
        }

        // 2. 移動経路の折れ線・矢印
        foreach ($routes as $route) {
            $this->symbolRenderer->drawRouteLine($canvas, $route);
        }

        // 3. 拠点ポイントピン・ラベル
        foreach ($points as $point) {
            $this->symbolRenderer->drawPoint($canvas, $font, $point);
        }

        // 4. 移動経路の丸番号バッジ＆情報ボックス（機材サマリー含む）
        foreach ($routes as $route) {
            $this->symbolRenderer->drawRouteLabel($canvas, $font, $route, $showEqBadges);
        }

        // 5. 吹き出し・独立メモ
        foreach ($callouts as $callout) {
            $this->calloutSymbolRenderer->drawCallout($canvas, $font, $callout);
        }

        // 6. A3 1枚完結 凡例表
        $this->symbolRenderer->drawLegendBox($canvas, $font, $siteMap, $routes, $phaseEnum?->value);
    }

    #[Override]
    public function onAfterDelete(SiteMap $siteMap, ?int $userId = null): void
    {
        // 削除後の特別な同期処理不要
    }

    /**
     * @return array<string, mixed>
     */
    public function serializeRoute(SiteMapLogisticsRoute $route): array
    {
        $phaseEnum = $route->dayPhaseEnum();
        $dirEnum = $route->directionEnum();

        return [
            'id' => (int) $route->id,
            'site_map_id' => (int) $route->site_map_id,
            'step_number' => (int) $route->step_number,
            'day_phase' => $phaseEnum->value,
            'day_phase_label' => $phaseEnum->label(),
            'day_phase_short_label' => $phaseEnum->shortLabel(),
            'start_time' => $route->start_time,
            'end_time' => $route->end_time,
            'timing_note' => $route->timing_note,
            'operator_label' => $route->operator_label,
            'direction' => $dirEnum->value,
            'direction_label' => $dirEnum->label(),
            'direction_short_label' => $dirEnum->shortLabel(),
            'title' => (string) $route->title,
            'from_point_id' => $route->from_point_id,
            'to_point_id' => $route->to_point_id,
            'from_point_label' => $route->fromPoint?->label,
            'to_point_label' => $route->toPoint?->label,
            'from_point_type' => $route->fromPoint?->point_type,
            'to_point_type' => $route->toPoint?->point_type,
            'color_hex' => (string) $route->color_hex,
            'stroke_style' => (string) $route->stroke_style,
            'stroke_width' => (float) $route->stroke_width,
            'waypoints' => is_array($route->waypoints) ? $route->waypoints : [],
            'label_pos_x' => $route->label_pos_x !== null ? (float) $route->label_pos_x : null,
            'label_pos_y' => $route->label_pos_y !== null ? (float) $route->label_pos_y : null,
            'notes' => $route->notes,
            'equipments' => $route->equipments->map(static fn ($eq): array => [
                'id' => (int) $eq->id,
                'equipment_id' => (int) $eq->equipment_id,
                'equipment_name' => (string) ($eq->equipment?->name ?? '不明な機材'),
                'equipment_unit' => (string) ($eq->equipment?->unit ?: '個'),
                'quantity' => (int) $eq->quantity,
                'notes' => $eq->notes,
            ])->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function serializePoint(SiteMapLogisticsPoint $point): array
    {
        $typeEnum = $point->pointTypeEnum();

        return [
            'id' => (int) $point->id,
            'site_map_id' => (int) $point->site_map_id,
            'location_id' => $point->location_id,
            'location_name' => $point->location?->name,
            'point_type' => $typeEnum->value,
            'point_type_label' => $typeEnum->label(),
            'point_type_short_label' => $typeEnum->shortLabel(),
            'point_type_icon' => $typeEnum->icon(),
            'label' => (string) $point->label,
            'pos_x' => (float) $point->pos_x,
            'pos_y' => (float) $point->pos_y,
            'color_hex' => $point->color_hex ?: $typeEnum->defaultColorHex(),
            'notes' => $point->notes,
            'display_order' => (int) $point->display_order,
        ];
    }
}
