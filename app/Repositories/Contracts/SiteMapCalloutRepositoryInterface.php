<?php

namespace App\Repositories\Contracts;

use App\Models\SiteMap;
use App\Models\SiteMapBarricade;
use App\Models\SiteMapCallout;
use App\Models\SiteMapCone;
use App\Models\SiteMapLogisticsPoint;
use App\Models\SiteMapLogisticsRoute;
use App\Models\SiteMapPlacement;
use Illuminate\Database\Eloquent\Collection;

interface SiteMapCalloutRepositoryInterface
{
    /**
     * 図面内の吹き出し・独立メモ一覧を取得
     *
     * @return Collection<int, SiteMapCallout>
     */
    public function listForSiteMap(SiteMap $siteMap): Collection;

    public function findForSiteMap(SiteMap $siteMap, int $id): ?SiteMapCallout;

    public function save(SiteMapCallout $callout): SiteMapCallout;

    public function delete(SiteMapCallout $callout): bool;

    public function clearForSiteMap(SiteMap $siteMap): int;

    public function syncAnchorByTargetPlacement(SiteMapPlacement $placement): void;

    public function syncAnchorByTargetCone(SiteMapCone $cone): void;

    public function syncAnchorByTargetBarricade(SiteMapBarricade $barricade): void;

    public function syncAnchorByTargetPoint(SiteMapLogisticsPoint $point): void;

    public function syncAnchorByTargetRoute(SiteMapLogisticsRoute $route): void;
}
