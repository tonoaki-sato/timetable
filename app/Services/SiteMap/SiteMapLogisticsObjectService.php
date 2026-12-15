<?php

namespace App\Services\SiteMap;

use App\Enums\ConeCalloutColor;
use App\Enums\LogisticsDayPhase;
use App\Enums\LogisticsPointType;
use App\Enums\LogisticsRouteDirection;
use App\Enums\SiteMapType;
use App\Models\FestivalEditionEquipment;
use App\Models\SiteMap;
use App\Models\SiteMapLogisticsCallout;
use App\Models\SiteMapLogisticsPoint;
use App\Models\SiteMapLogisticsRoute;
use App\Repositories\Contracts\SiteMapLogisticsRepositoryInterface;
use App\Services\SiteMap\Handlers\LogisticsRouteMapHandler;
use DomainException;
use Illuminate\Support\Facades\DB;

class SiteMapLogisticsObjectService
{
    public function __construct(
        protected SiteMapLogisticsRepositoryInterface $repository,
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
        $callouts = $this->repository->getCallouts($siteMap);
        $requiredEquipments = $this->handler->getEditionRequiredEquipments((int) $siteMap->festival_edition_id);

        return [
            'routes' => $routes->map(fn (SiteMapLogisticsRoute $r): array => $this->handler->serializeRoute($r))->values()->all(),
            'points' => $points->map(fn (SiteMapLogisticsPoint $p): array => $this->handler->serializePoint($p))->values()->all(),
            'callouts' => $callouts->map(fn (SiteMapLogisticsCallout $c): array => $this->handler->serializeCallout($c))->values()->all(),
            'edition_equipments' => $requiredEquipments,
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
                'direction' => $direction->value,
                'title' => trim((string) $data['title']),
                'from_point_id' => $fromPointId,
                'to_point_id' => $toPointId,
                'color_hex' => (string) ($data['color_hex'] ?? $direction->defaultColorHex()),
                'stroke_style' => (string) ($data['stroke_style'] ?? 'solid'),
                'stroke_width' => round((float) ($data['stroke_width'] ?? 2.4), 2),
                'waypoints' => $this->normalizeWaypoints($data['waypoints'] ?? []),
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
            foreach (['start_time', 'end_time', 'timing_note', 'notes'] as $nullableKey) {
                if (array_key_exists($nullableKey, $data)) {
                    $route->{$nullableKey} = $this->nullableTrim($data[$nullableKey]);
                }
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
                $this->repository->syncCalloutAnchorsForRoute($saved);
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

        $allowedEquipmentIds = FestivalEditionEquipment::query()
            ->where('festival_edition_id', $siteMap->festival_edition_id)
            ->where('required_quantity', '>', 0)
            ->pluck('equipment_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->flip()
            ->all();

        return DB::transaction(function () use ($siteMap, $route, $equipments, $userId, $allowedEquipmentIds): SiteMapLogisticsRoute {
            $items = [];
            foreach ($equipments as $row) {
                $eqId = (int) ($row['equipment_id'] ?? 0);
                $qty = (int) ($row['quantity'] ?? 0);
                if ($eqId <= 0 || $qty <= 0) {
                    continue;
                }
                if (! isset($allowedEquipmentIds[$eqId])) {
                    throw new DomainException('年次資機材必要数に未登録（必要数0）の機材は経路へ割り当てられません。');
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
     */
    public function updatePoint(SiteMap $siteMap, SiteMapLogisticsPoint $point, array $data, ?int $userId = null): SiteMapLogisticsPoint
    {
        $this->assertLogisticsMap($siteMap);
        if ((int) $point->site_map_id !== (int) $siteMap->id) {
            throw new DomainException('指定された拠点ポイントはこの図面に属していません。');
        }

        return DB::transaction(function () use ($siteMap, $point, $data, $userId): SiteMapLogisticsPoint {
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
            if ($posChanged) {
                $this->repository->syncCalloutAnchorsForPoint($saved);
            }
            $this->touchUpdatedBy($siteMap, $userId);

            return $saved;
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

    /**
     * @param  array<string, mixed>  $data
     */
    public function createCallout(SiteMap $siteMap, array $data, ?int $userId = null): SiteMapLogisticsCallout
    {
        $this->assertLogisticsMap($siteMap);

        return DB::transaction(function () use ($siteMap, $data, $userId): SiteMapLogisticsCallout {
            $targetRouteId = ! empty($data['target_route_id']) ? (int) $data['target_route_id'] : null;
            $targetPointId = ! empty($data['target_point_id']) ? (int) $data['target_point_id'] : null;

            $anchorX = isset($data['anchor_x']) ? (float) $data['anchor_x'] : 0.0;
            $anchorY = isset($data['anchor_y']) ? (float) $data['anchor_y'] : 0.0;

            if ($targetRouteId !== null) {
                $route = $this->repository->findRoute($siteMap, $targetRouteId);
                if (! $route) {
                    throw new DomainException('紐づけ対象の移動経路が存在しません。');
                }
                $firstWp = is_array($route->waypoints) ? ($route->waypoints[0] ?? null) : null;
                if (! isset($data['anchor_x']) && is_array($firstWp) && isset($firstWp['x'])) {
                    $anchorX = (float) $firstWp['x'];
                }
                if (! isset($data['anchor_y']) && is_array($firstWp) && isset($firstWp['y'])) {
                    $anchorY = (float) $firstWp['y'];
                }
                $targetPointId = null;
            } elseif ($targetPointId !== null) {
                $point = $this->repository->findPoint($siteMap, $targetPointId);
                if (! $point) {
                    throw new DomainException('紐づけ対象の拠点ポイントが存在しません。');
                }
                if (! isset($data['anchor_x'])) {
                    $anchorX = (float) $point->pos_x;
                }
                if (! isset($data['anchor_y'])) {
                    $anchorY = (float) $point->pos_y;
                }
            }

            $callout = new SiteMapLogisticsCallout([
                'site_map_id' => $siteMap->id,
                'target_route_id' => $targetRouteId,
                'target_point_id' => $targetPointId,
                'anchor_x' => round($anchorX, 2),
                'anchor_y' => round($anchorY, 2),
                'box_x' => round((float) ($data['box_x'] ?? ($anchorX + 16.0)), 2),
                'box_y' => round((float) ($data['box_y'] ?? ($anchorY - 34.0)), 2),
                'box_width' => round((float) ($data['box_width'] ?? 80.0), 2),
                'box_height' => round((float) ($data['box_height'] ?? 28.0), 2),
                'title' => $this->nullableTrim($data['title'] ?? null),
                'body' => (string) $data['body'],
                'color_theme' => (string) ($data['color_theme'] ?? ConeCalloutColor::Blue->value),
                'font_size' => isset($data['font_size']) && $data['font_size'] !== '' ? (float) $data['font_size'] : null,
            ]);

            $saved = $this->repository->saveCallout($callout);
            $this->touchUpdatedBy($siteMap, $userId);

            return $saved;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateCallout(SiteMap $siteMap, SiteMapLogisticsCallout $callout, array $data, ?int $userId = null): SiteMapLogisticsCallout
    {
        $this->assertLogisticsMap($siteMap);
        if ((int) $callout->site_map_id !== (int) $siteMap->id) {
            throw new DomainException('指定された吹き出しはこの図面に属していません。');
        }

        return DB::transaction(function () use ($siteMap, $callout, $data, $userId): SiteMapLogisticsCallout {
            if (array_key_exists('target_route_id', $data)) {
                if (! empty($data['target_route_id'])) {
                    $route = $this->repository->findRoute($siteMap, (int) $data['target_route_id']);
                    if (! $route) {
                        throw new DomainException('紐づけ対象の移動経路が存在しません。');
                    }
                    $callout->target_route_id = $route->id;
                    $callout->target_point_id = null;
                } else {
                    $callout->target_route_id = null;
                }
            }
            if (array_key_exists('target_point_id', $data)) {
                if (! empty($data['target_point_id'])) {
                    $point = $this->repository->findPoint($siteMap, (int) $data['target_point_id']);
                    if (! $point) {
                        throw new DomainException('紐づけ対象の拠点ポイントが存在しません。');
                    }
                    $callout->target_point_id = $point->id;
                    $callout->target_route_id = null;
                } else {
                    $callout->target_point_id = null;
                }
            }

            foreach (['anchor_x', 'anchor_y', 'box_x', 'box_y', 'box_width', 'box_height'] as $coordKey) {
                if (array_key_exists($coordKey, $data) && $data[$coordKey] !== null) {
                    $callout->{$coordKey} = round((float) $data[$coordKey], 2);
                }
            }
            if (array_key_exists('title', $data)) {
                $callout->title = $this->nullableTrim($data['title']);
            }
            if (array_key_exists('body', $data) && $data['body'] !== null) {
                $callout->body = (string) $data['body'];
            }
            if (isset($data['color_theme'])) {
                $callout->color_theme = (string) $data['color_theme'];
            }
            if (array_key_exists('font_size', $data)) {
                $callout->font_size = $data['font_size'] !== null && $data['font_size'] !== '' ? (float) $data['font_size'] : null;
            }

            $saved = $this->repository->saveCallout($callout);
            $this->touchUpdatedBy($siteMap, $userId);

            return $saved;
        });
    }

    public function deleteCallout(SiteMap $siteMap, SiteMapLogisticsCallout $callout, ?int $userId = null): void
    {
        $this->assertLogisticsMap($siteMap);
        if ((int) $callout->site_map_id !== (int) $siteMap->id) {
            throw new DomainException('指定された吹き出しはこの図面に属していません。');
        }

        DB::transaction(function () use ($siteMap, $callout, $userId): void {
            $this->repository->deleteCallout($callout);
            $this->touchUpdatedBy($siteMap, $userId);
        });
    }

    public function clearAll(SiteMap $siteMap, ?int $userId = null): void
    {
        $this->assertLogisticsMap($siteMap);

        DB::transaction(function () use ($siteMap, $userId): void {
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
