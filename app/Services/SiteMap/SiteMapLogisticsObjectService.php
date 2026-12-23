<?php

namespace App\Services\SiteMap;

use App\Enums\LogisticsDayPhase;
use App\Enums\LogisticsPointType;
use App\Enums\LogisticsRouteDirection;
use App\Enums\SiteMapType;
use App\Models\SiteMap;
use App\Models\SiteMapCallout;
use App\Models\SiteMapLogisticsPoint;
use App\Models\SiteMapLogisticsRoute;
use App\Repositories\Contracts\SiteMapCalloutRepositoryInterface;
use App\Repositories\Contracts\SiteMapLogisticsRepositoryInterface;
use App\Services\SiteMap\Handlers\LogisticsRouteMapHandler;
use DomainException;
use Illuminate\Support\Facades\DB;

class SiteMapLogisticsObjectService
{
    public function __construct(
        protected SiteMapLogisticsRepositoryInterface $repository,
        protected SiteMapCalloutRepositoryInterface $calloutRepository,
        protected LogisticsRouteMapHandler $handler,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function getMapData(SiteMap $siteMap): array
    {
        $this->assertLogisticsMap($siteMap);

        $routes = $this->repository->getRoutes($siteMap);
        $points = $this->repository->getPoints($siteMap);
        $callouts = $this->calloutRepository->listForSiteMap($siteMap);
        $requiredEquipments = $this->handler->getEditionRequiredEquipments((int) $siteMap->festival_edition_id);
        $allEquipments = $this->handler->getAllMasterEquipments((int) $siteMap->festival_edition_id);

        return [
            'routes' => $routes->map(fn (SiteMapLogisticsRoute $r): array => $this->handler->serializeRoute($r))->values()->all(),
            'points' => $points->map(fn (SiteMapLogisticsPoint $p): array => $this->handler->serializePoint($p))->values()->all(),
            'callouts' => $callouts->map(static fn (SiteMapCallout $c): array => $c->presenter()->toApiArray())->values()->all(),
            'edition_equipments' => $requiredEquipments,
            'all_equipments' => $allEquipments,
            'has_edition_equipments' => $requiredEquipments !== [],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createRoute(SiteMap $siteMap, array $data, ?int $userId = null): SiteMapLogisticsRoute
    {
        $this->assertLogisticsMap($siteMap);

        return DB::transaction(function () use ($siteMap, $data, $userId): SiteMapLogisticsRoute {
            $direction = LogisticsRouteDirection::tryFrom((string) ($data['direction'] ?? ''))
                ?? LogisticsRouteDirection::CarryIn;
            $dayPhase = LogisticsDayPhase::tryFrom((string) ($data['day_phase'] ?? ''))
                ?? LogisticsDayPhase::Day1Morning;

            $fromPointId = ! empty($data['from_point_id']) ? (int) $data['from_point_id'] : null;
            $toPointId = ! empty($data['to_point_id']) ? (int) $data['to_point_id'] : null;
            $this->validatePointBelongsToMap($siteMap, $fromPointId);
            $this->validatePointBelongsToMap($siteMap, $toPointId);

            $stepNumber = isset($data['step_number']) && (int) $data['step_number'] > 0
                ? (int) $data['step_number']
                : $this->repository->getNextStepNumber($siteMap);

            $route = new SiteMapLogisticsRoute([
                'site_map_id' => $siteMap->id,
                'step_number' => $stepNumber,
                'day_phase' => $dayPhase->value,
                'start_time' => $this->nullableTrim($data['start_time'] ?? null),
                'end_time' => $this->nullableTrim($data['end_time'] ?? null),
                'timing_note' => $this->nullableTrim($data['timing_note'] ?? null),
                'operator_label' => $this->nullableTrim($data['operator_label'] ?? null),
                'direction' => $direction->value,
                'title' => trim((string) $data['title']),
                'from_point_id' => $fromPointId,
                'to_point_id' => $toPointId,
                'color_hex' => (string) ($data['color_hex'] ?? $direction->defaultColorHex()),
                'stroke_style' => (string) ($data['stroke_style'] ?? 'solid'),
                'stroke_width' => round((float) ($data['stroke_width'] ?? 2.4), 2),
                'waypoints' => $this->normalizeWaypoints($data['waypoints'] ?? []),
                'label_pos_x' => isset($data['label_pos_x']) && $data['label_pos_x'] !== null ? round((float) $data['label_pos_x'], 2) : null,
                'label_pos_y' => isset($data['label_pos_y']) && $data['label_pos_y'] !== null ? round((float) $data['label_pos_y'], 2) : null,
                'notes' => $this->nullableTrim($data['notes'] ?? null),
            ]);

            $saved = $this->repository->saveRoute($route);
            $this->touchUpdatedBy($siteMap, $userId);

            return $saved;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateRoute(SiteMap $siteMap, SiteMapLogisticsRoute $route, array $data, ?int $userId = null): SiteMapLogisticsRoute
    {
        $this->assertLogisticsMap($siteMap);
        if ((int) $route->site_map_id !== (int) $siteMap->id) {
            throw new DomainException('指定された移動経路はこの図面に属していません。');
        }

        return DB::transaction(function () use ($siteMap, $route, $data, $userId): SiteMapLogisticsRoute {
            if (array_key_exists('step_number', $data) && $data['step_number'] !== null) {
                $route->step_number = max(1, (int) $data['step_number']);
            }
            if (isset($data['day_phase'])) {
                $route->day_phase = (string) $data['day_phase'];
            }
            foreach (['start_time', 'end_time', 'timing_note', 'operator_label', 'notes'] as $nullableKey) {
                if (array_key_exists($nullableKey, $data)) {
                    $route->{$nullableKey} = $this->nullableTrim($data[$nullableKey]);
                }
            }
            if (array_key_exists('label_pos_x', $data)) {
                $route->label_pos_x = $data['label_pos_x'] !== null ? round((float) $data['label_pos_x'], 2) : null;
            }
            if (array_key_exists('label_pos_y', $data)) {
                $route->label_pos_y = $data['label_pos_y'] !== null ? round((float) $data['label_pos_y'], 2) : null;
            }
            if (isset($data['direction'])) {
                $route->direction = (string) $data['direction'];
            }
            if (isset($data['title'])) {
                $route->title = trim((string) $data['title']);
            }
            if (array_key_exists('from_point_id', $data)) {
                $fromId = ! empty($data['from_point_id']) ? (int) $data['from_point_id'] : null;
                $this->validatePointBelongsToMap($siteMap, $fromId);
                $route->from_point_id = $fromId;
            }
            if (array_key_exists('to_point_id', $data)) {
                $toId = ! empty($data['to_point_id']) ? (int) $data['to_point_id'] : null;
                $this->validatePointBelongsToMap($siteMap, $toId);
                $route->to_point_id = $toId;
            }
            if (isset($data['color_hex'])) {
                $route->color_hex = (string) $data['color_hex'];
            }
            if (isset($data['stroke_style'])) {
                $route->stroke_style = (string) $data['stroke_style'];
            }
            if (array_key_exists('stroke_width', $data) && $data['stroke_width'] !== null) {
                $route->stroke_width = round((float) $data['stroke_width'], 2);
            }
            $waypointsChanged = false;
            if (isset($data['waypoints'])) {
                $route->waypoints = $this->normalizeWaypoints($data['waypoints']);
                $waypointsChanged = true;
            }

            $saved = $this->repository->saveRoute($route);
            if ($waypointsChanged) {
                $this->calloutRepository->syncAnchorByTargetRoute($saved);
            }
            $this->touchUpdatedBy($siteMap, $userId);

            return $saved;
        });
    }

    public function deleteRoute(SiteMap $siteMap, SiteMapLogisticsRoute $route, ?int $userId = null): void
    {
        $this->assertLogisticsMap($siteMap);
        if ((int) $route->site_map_id !== (int) $siteMap->id) {
            throw new DomainException('指定された移動経路はこの図面に属していません。');
        }

        DB::transaction(function () use ($siteMap, $route, $userId): void {
            $this->repository->deleteRoute($route);
            $this->repository->normalizeStepNumbers($siteMap);
            $this->touchUpdatedBy($siteMap, $userId);
        });
    }

    /**
     * @param  list<int>  $orderedIds
     * @return list<array<string, mixed>>
     */
    public function reorderRoutes(SiteMap $siteMap, array $orderedIds, ?int $userId = null): array
    {
        $this->assertLogisticsMap($siteMap);

        return DB::transaction(function () use ($siteMap, $orderedIds, $userId): array {
            $this->repository->reorderRoutes($siteMap, $orderedIds);
            $this->touchUpdatedBy($siteMap, $userId);

            return $this->repository->getRoutes($siteMap)
                ->map(fn (SiteMapLogisticsRoute $r): array => $this->handler->serializeRoute($r))
                ->values()
                ->all();
        });
    }

    /**
     * @param  list<array<string, mixed>>  $equipments
     */
    public function syncRouteEquipments(
        SiteMap $siteMap,
        SiteMapLogisticsRoute $route,
        array $equipments,
        ?int $userId = null
    ): SiteMapLogisticsRoute {
        $this->assertLogisticsMap($siteMap);
        if ((int) $route->site_map_id !== (int) $siteMap->id) {
            throw new DomainException('指定された移動経路はこの図面に属していません。');
        }

        return DB::transaction(function () use ($siteMap, $route, $equipments, $userId): SiteMapLogisticsRoute {
            $items = [];
            foreach ($equipments as $row) {
                $eqId = (int) ($row['equipment_id'] ?? 0);
                $qty = (int) ($row['quantity'] ?? 0);
                if ($eqId <= 0 || $qty <= 0) {
                    continue;
                }
                $items[] = [
                    'equipment_id' => $eqId,
                    'quantity' => $qty,
                    'notes' => $this->nullableTrim($row['notes'] ?? null),
                ];
            }

            $updated = $this->repository->syncRouteEquipments($route, $items);
            $this->touchUpdatedBy($siteMap, $userId);

            return $updated;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createPoint(SiteMap $siteMap, array $data, ?int $userId = null): SiteMapLogisticsPoint
    {
        $this->assertLogisticsMap($siteMap);

        return DB::transaction(function () use ($siteMap, $data, $userId): SiteMapLogisticsPoint {
            $typeEnum = LogisticsPointType::tryFrom((string) ($data['point_type'] ?? ''))
                ?? LogisticsPointType::Staging;

            $point = new SiteMapLogisticsPoint([
                'site_map_id' => $siteMap->id,
                'location_id' => ! empty($data['location_id']) ? (int) $data['location_id'] : null,
                'point_type' => $typeEnum->value,
                'label' => trim((string) $data['label']),
                'pos_x' => round((float) $data['pos_x'], 2),
                'pos_y' => round((float) $data['pos_y'], 2),
                'color_hex' => $this->nullableTrim($data['color_hex'] ?? null) ?? $typeEnum->defaultColorHex(),
                'notes' => $this->nullableTrim($data['notes'] ?? null),
                'display_order' => (int) ($data['display_order'] ?? 10),
            ]);

            $saved = $this->repository->savePoint($point);
            $this->touchUpdatedBy($siteMap, $userId);

            return $saved;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{point: SiteMapLogisticsPoint, affected_routes: list<SiteMapLogisticsRoute>}
     */
    public function updatePointWithRoutes(SiteMap $siteMap, SiteMapLogisticsPoint $point, array $data, ?int $userId = null): array
    {
        $this->assertLogisticsMap($siteMap);
        if ((int) $point->site_map_id !== (int) $siteMap->id) {
            throw new DomainException('指定された拠点ポイントはこの図面に属していません。');
        }

        return DB::transaction(function () use ($siteMap, $point, $data, $userId): array {
            $posChanged = false;

            if (array_key_exists('location_id', $data)) {
                $point->location_id = ! empty($data['location_id']) ? (int) $data['location_id'] : null;
            }
            if (isset($data['point_type'])) {
                $point->point_type = (string) $data['point_type'];
            }
            if (isset($data['label'])) {
                $point->label = trim((string) $data['label']);
            }
            if (array_key_exists('pos_x', $data) && $data['pos_x'] !== null) {
                $point->pos_x = round((float) $data['pos_x'], 2);
                $posChanged = true;
            }
            if (array_key_exists('pos_y', $data) && $data['pos_y'] !== null) {
                $point->pos_y = round((float) $data['pos_y'], 2);
                $posChanged = true;
            }
            if (array_key_exists('color_hex', $data)) {
                $point->color_hex = $this->nullableTrim($data['color_hex']);
            }
            if (array_key_exists('notes', $data)) {
                $point->notes = $this->nullableTrim($data['notes']);
            }
            if (array_key_exists('display_order', $data) && $data['display_order'] !== null) {
                $point->display_order = (int) $data['display_order'];
            }

            $saved = $this->repository->savePoint($point);
            $affectedRoutes = [];

            if ($posChanged) {
                $this->calloutRepository->syncAnchorByTargetPoint($saved);

                $newX = round((float) $saved->pos_x, 2);
                $newY = round((float) $saved->pos_y, 2);
                $connectedRoutes = $this->repository->getRoutes($siteMap)->filter(
                    static fn (SiteMapLogisticsRoute $r): bool => (int) $r->from_point_id === (int) $saved->id
                        || (int) $r->to_point_id === (int) $saved->id
                );

                foreach ($connectedRoutes as $connectedRoute) {
                    $waypoints = is_array($connectedRoute->waypoints) ? $connectedRoute->waypoints : [];
                    if (count($waypoints) < 2) {
                        continue;
                    }
                    $routeChanged = false;
                    if ((int) $connectedRoute->from_point_id === (int) $saved->id) {
                        $waypoints[0] = ['x' => $newX, 'y' => $newY];
                        $routeChanged = true;
                    }
                    if ((int) $connectedRoute->to_point_id === (int) $saved->id) {
                        $lastIdx = count($waypoints) - 1;
                        $waypoints[$lastIdx] = ['x' => $newX, 'y' => $newY];
                        $routeChanged = true;
                    }
                    if ($routeChanged) {
                        $connectedRoute->waypoints = $waypoints;
                        $savedRoute = $this->repository->saveRoute($connectedRoute);
                        $this->calloutRepository->syncAnchorByTargetRoute($savedRoute);
                        $affectedRoutes[] = $savedRoute;
                    }
                }
            }

            $this->touchUpdatedBy($siteMap, $userId);

            return [
                'point' => $saved,
                'affected_routes' => $affectedRoutes,
            ];
        });
    }

    public function deletePoint(SiteMap $siteMap, SiteMapLogisticsPoint $point, ?int $userId = null): void
    {
        $this->assertLogisticsMap($siteMap);
        if ((int) $point->site_map_id !== (int) $siteMap->id) {
            throw new DomainException('指定された拠点ポイントはこの図面に属していません。');
        }

        DB::transaction(function () use ($siteMap, $point, $userId): void {
            $this->repository->deletePoint($point);
            $this->touchUpdatedBy($siteMap, $userId);
        });
    }

    public function clearAll(SiteMap $siteMap, ?int $userId = null): void
    {
        $this->assertLogisticsMap($siteMap);

        DB::transaction(function () use ($siteMap, $userId): void {
            $this->calloutRepository->clearForSiteMap($siteMap);
            $this->repository->clearAll($siteMap);
            $this->touchUpdatedBy($siteMap, $userId);
        });
    }

    /**
     * @param  array<int, mixed>  $rawWaypoints
     * @return list<array{x: float, y: float}>
     */
    protected function normalizeWaypoints(array $rawWaypoints): array
    {
        $normalized = [];
        foreach ($rawWaypoints as $wp) {
            if (! is_array($wp) || ! isset($wp['x'], $wp['y'])) {
                continue;
            }
            $normalized[] = [
                'x' => round((float) $wp['x'], 2),
                'y' => round((float) $wp['y'], 2),
            ];
        }

        if (count($normalized) < 2) {
            throw new DomainException('移動経路には2点以上の座標が必要です。');
        }

        return $normalized;
    }

    protected function validatePointBelongsToMap(SiteMap $siteMap, ?int $pointId): void
    {
        if ($pointId === null) {
            return;
        }

        if ($this->repository->findPoint($siteMap, $pointId) === null) {
            throw new DomainException('指定された出発/到着ポイントはこの図面に属していません。');
        }
    }

    protected function nullableTrim(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $trimmed = trim((string) $value);

        return $trimmed !== '' ? $trimmed : null;
    }

    protected function touchUpdatedBy(SiteMap $siteMap, ?int $userId): void
    {
        if ($userId !== null) {
            $siteMap->update(['updated_by' => $userId]);
        } else {
            $siteMap->touch();
        }
    }

    protected function assertLogisticsMap(SiteMap $siteMap): void
    {
        if ($siteMap->mapTypeEnum() !== SiteMapType::LogisticsRoute) {
            throw new DomainException('この図面は搬入・搬出経路図ではありません。');
        }
    }
}
