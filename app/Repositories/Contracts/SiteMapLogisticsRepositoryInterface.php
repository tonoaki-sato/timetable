<?php

namespace App\Repositories\Contracts;

use App\Models\SiteMap;
use App\Models\SiteMapLogisticsCallout;
use App\Models\SiteMapLogisticsPoint;
use App\Models\SiteMapLogisticsRoute;
use Illuminate\Database\Eloquent\Collection;

interface SiteMapLogisticsRepositoryInterface
{
    /**
     * @return Collection<int, SiteMapLogisticsRoute>
     */
    public function getRoutes(SiteMap $siteMap): Collection;

    public function findRoute(SiteMap $siteMap, int $id): ?SiteMapLogisticsRoute;

    public function saveRoute(SiteMapLogisticsRoute $route): SiteMapLogisticsRoute;

    public function deleteRoute(SiteMapLogisticsRoute $route): bool;

    public function getNextStepNumber(SiteMap $siteMap): int;

    /**
     * @param  list<int>  $orderedIds
     */
    public function reorderRoutes(SiteMap $siteMap, array $orderedIds): void;

    public function normalizeStepNumbers(SiteMap $siteMap): void;

    /**
     * @param  list<array{equipment_id: int, quantity: int, notes: ?string}>  $items
     */
    public function syncRouteEquipments(SiteMapLogisticsRoute $route, array $items): SiteMapLogisticsRoute;

    /**
     * @return Collection<int, SiteMapLogisticsPoint>
     */
    public function getPoints(SiteMap $siteMap): Collection;

    public function findPoint(SiteMap $siteMap, int $id): ?SiteMapLogisticsPoint;

    public function savePoint(SiteMapLogisticsPoint $point): SiteMapLogisticsPoint;

    public function deletePoint(SiteMapLogisticsPoint $point): bool;

    /**
     * @return Collection<int, SiteMapLogisticsCallout>
     */
    public function getCallouts(SiteMap $siteMap): Collection;

    public function findCallout(SiteMap $siteMap, int $id): ?SiteMapLogisticsCallout;

    public function saveCallout(SiteMapLogisticsCallout $callout): SiteMapLogisticsCallout;

    public function deleteCallout(SiteMapLogisticsCallout $callout): bool;

    public function syncCalloutAnchorsForPoint(SiteMapLogisticsPoint $point): void;

    public function syncCalloutAnchorsForRoute(SiteMapLogisticsRoute $route): void;

    public function clearAll(SiteMap $siteMap): void;
}
