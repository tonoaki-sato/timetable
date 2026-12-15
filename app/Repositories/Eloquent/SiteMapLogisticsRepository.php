<?php

namespace App\Repositories\Eloquent;

use App\Models\SiteMap;
use App\Models\SiteMapLogisticsCallout;
use App\Models\SiteMapLogisticsPoint;
use App\Models\SiteMapLogisticsRoute;
use App\Repositories\Contracts\SiteMapLogisticsRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Override;

class SiteMapLogisticsRepository implements SiteMapLogisticsRepositoryInterface
{
    /**
     * @var list<string>
     */
    private const array ROUTE_RELATIONS = [
        'fromPoint',
        'toPoint',
        'equipments.equipment',
    ];

    #[Override]
    public function getRoutes(SiteMap $siteMap): Collection
    {
        return SiteMapLogisticsRoute::query()
            ->where('site_map_id', $siteMap->id)
            ->with(self::ROUTE_RELATIONS)
            ->orderBy('step_number')
            ->orderBy('id')
            ->get();
    }

    #[Override]
    public function findRoute(SiteMap $siteMap, int $id): ?SiteMapLogisticsRoute
    {
        return SiteMapLogisticsRoute::query()
            ->where('site_map_id', $siteMap->id)
            ->with(self::ROUTE_RELATIONS)
            ->find($id);
    }

    #[Override]
    public function saveRoute(SiteMapLogisticsRoute $route): SiteMapLogisticsRoute
    {
        $route->save();

        return $route->fresh(self::ROUTE_RELATIONS) ?? $route;
    }

    #[Override]
    public function deleteRoute(SiteMapLogisticsRoute $route): bool
    {
        return (bool) $route->delete();
    }

    #[Override]
    public function getNextStepNumber(SiteMap $siteMap): int
    {
        $max = SiteMapLogisticsRoute::query()
            ->where('site_map_id', $siteMap->id)
            ->max('step_number');

        return ((int) $max) + 1;
    }

    #[Override]
    public function reorderRoutes(SiteMap $siteMap, array $orderedIds): void
    {
        $routes = SiteMapLogisticsRoute::query()
            ->where('site_map_id', $siteMap->id)
            ->orderBy('step_number')
            ->orderBy('id')
            ->get()
            ->keyBy('id');

        $step = 1;
        $seen = [];

        foreach ($orderedIds as $routeId) {
            if (isset($routes[$routeId]) && ! isset($seen[$routeId])) {
                $routes[$routeId]->update(['step_number' => $step++]);
                $seen[$routeId] = true;
            }
        }

        foreach ($routes as $route) {
            if (! isset($seen[$route->id])) {
                $route->update(['step_number' => $step++]);
            }
        }
    }

    #[Override]
    public function normalizeStepNumbers(SiteMap $siteMap): void
    {
        $routes = SiteMapLogisticsRoute::query()
            ->where('site_map_id', $siteMap->id)
            ->orderBy('step_number')
            ->orderBy('id')
            ->get();

        $step = 1;
        foreach ($routes as $route) {
            if ((int) $route->step_number !== $step) {
                $route->update(['step_number' => $step]);
            }
            $step++;
        }
    }

    #[Override]
    public function syncRouteEquipments(SiteMapLogisticsRoute $route, array $items): SiteMapLogisticsRoute
    {
        $route->equipments()->delete();

        $merged = [];
        foreach ($items as $row) {
            $eqId = (int) $row['equipment_id'];
            $qty = (int) $row['quantity'];
            if ($eqId <= 0 || $qty <= 0) {
                continue;
            }

            if (isset($merged[$eqId])) {
                $merged[$eqId]['quantity'] += $qty;
                if ($row['notes'] !== null && $merged[$eqId]['notes'] === null) {
                    $merged[$eqId]['notes'] = $row['notes'];
                }
            } else {
                $merged[$eqId] = [
                    'equipment_id' => $eqId,
                    'quantity' => $qty,
                    'notes' => $row['notes'],
                ];
            }
        }

        foreach ($merged as $item) {
            $route->equipments()->create($item);
        }

        return $route->fresh(self::ROUTE_RELATIONS) ?? $route;
    }

    #[Override]
    public function getPoints(SiteMap $siteMap): Collection
    {
        return SiteMapLogisticsPoint::query()
            ->where('site_map_id', $siteMap->id)
            ->with('location')
            ->orderBy('display_order')
            ->orderBy('id')
            ->get();
    }

    #[Override]
    public function findPoint(SiteMap $siteMap, int $id): ?SiteMapLogisticsPoint
    {
        return SiteMapLogisticsPoint::query()
            ->where('site_map_id', $siteMap->id)
            ->with('location')
            ->find($id);
    }

    #[Override]
    public function savePoint(SiteMapLogisticsPoint $point): SiteMapLogisticsPoint
    {
        $point->save();

        return $point->fresh('location') ?? $point;
    }

    #[Override]
    public function deletePoint(SiteMapLogisticsPoint $point): bool
    {
        return (bool) $point->delete();
    }

    #[Override]
    public function getCallouts(SiteMap $siteMap): Collection
    {
        return SiteMapLogisticsCallout::query()
            ->where('site_map_id', $siteMap->id)
            ->orderBy('id')
            ->get();
    }

    #[Override]
    public function findCallout(SiteMap $siteMap, int $id): ?SiteMapLogisticsCallout
    {
        return SiteMapLogisticsCallout::query()
            ->where('site_map_id', $siteMap->id)
            ->find($id);
    }

    #[Override]
    public function saveCallout(SiteMapLogisticsCallout $callout): SiteMapLogisticsCallout
    {
        $callout->save();

        return $callout;
    }

    #[Override]
    public function deleteCallout(SiteMapLogisticsCallout $callout): bool
    {
        return (bool) $callout->delete();
    }

    #[Override]
    public function syncCalloutAnchorsForPoint(SiteMapLogisticsPoint $point): void
    {
        SiteMapLogisticsCallout::query()
            ->where('target_point_id', $point->id)
            ->update([
                'anchor_x' => $point->pos_x,
                'anchor_y' => $point->pos_y,
            ]);
    }

    #[Override]
    public function syncCalloutAnchorsForRoute(SiteMapLogisticsRoute $route): void
    {
        $waypoints = is_array($route->waypoints) ? $route->waypoints : [];
        if ($waypoints === []) {
            return;
        }

        $first = $waypoints[0] ?? null;
        if (! is_array($first) || ! isset($first['x'], $first['y'])) {
            return;
        }

        SiteMapLogisticsCallout::query()
            ->where('target_route_id', $route->id)
            ->update([
                'anchor_x' => (float) $first['x'],
                'anchor_y' => (float) $first['y'],
            ]);
    }

    #[Override]
    public function clearAll(SiteMap $siteMap): void
    {
        SiteMapLogisticsCallout::query()->where('site_map_id', $siteMap->id)->delete();
        SiteMapLogisticsRoute::query()->where('site_map_id', $siteMap->id)->delete();
        SiteMapLogisticsPoint::query()->where('site_map_id', $siteMap->id)->delete();
    }
}
