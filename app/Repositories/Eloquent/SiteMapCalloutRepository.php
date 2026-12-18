<?php

namespace App\Repositories\Eloquent;

use App\Models\ConeMapBarricade;
use App\Models\ConeMapCone;
use App\Models\SiteMap;
use App\Models\SiteMapCallout;
use App\Models\SiteMapLogisticsPoint;
use App\Models\SiteMapLogisticsRoute;
use App\Models\SiteMapPlacement;
use App\Repositories\Contracts\SiteMapCalloutRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Override;

class SiteMapCalloutRepository implements SiteMapCalloutRepositoryInterface
{
    #[Override]
    public function listForSiteMap(SiteMap $siteMap): Collection
    {
        return SiteMapCallout::query()
            ->where('site_map_id', $siteMap->id)
            ->orderBy('id')
            ->get();
    }

    #[Override]
    public function findForSiteMap(SiteMap $siteMap, int $id): ?SiteMapCallout
    {
        return SiteMapCallout::query()
            ->where('site_map_id', $siteMap->id)
            ->find($id);
    }

    #[Override]
    public function save(SiteMapCallout $callout): SiteMapCallout
    {
        $callout->save();

        return $callout;
    }

    #[Override]
    public function delete(SiteMapCallout $callout): bool
    {
        return (bool) $callout->delete();
    }

    #[Override]
    public function clearForSiteMap(SiteMap $siteMap): int
    {
        return (int) SiteMapCallout::query()
            ->where('site_map_id', $siteMap->id)
            ->delete();
    }

    #[Override]
    public function syncAnchorByTargetPlacement(SiteMapPlacement $placement): void
    {
        SiteMapCallout::query()
            ->where('target_placement_id', $placement->id)
            ->where('show_leader', true)
            ->update([
                'anchor_x' => round((float) $placement->pos_x + ((float) $placement->width / 2), 2),
                'anchor_y' => round((float) $placement->pos_y + ((float) $placement->height / 2), 2),
            ]);
    }

    #[Override]
    public function syncAnchorByTargetCone(ConeMapCone $cone): void
    {
        SiteMapCallout::query()
            ->where('target_cone_id', $cone->id)
            ->where('show_leader', true)
            ->update([
                'anchor_x' => $cone->pos_x,
                'anchor_y' => $cone->pos_y,
            ]);
    }

    #[Override]
    public function syncAnchorByTargetBarricade(ConeMapBarricade $barricade): void
    {
        SiteMapCallout::query()
            ->where('target_barricade_id', $barricade->id)
            ->where('show_leader', true)
            ->update([
                'anchor_x' => $barricade->pos_x,
                'anchor_y' => $barricade->pos_y,
            ]);
    }

    #[Override]
    public function syncAnchorByTargetPoint(SiteMapLogisticsPoint $point): void
    {
        SiteMapCallout::query()
            ->where('target_point_id', $point->id)
            ->where('show_leader', true)
            ->update([
                'anchor_x' => $point->pos_x,
                'anchor_y' => $point->pos_y,
            ]);
    }

    #[Override]
    public function syncAnchorByTargetRoute(SiteMapLogisticsRoute $route): void
    {
        $waypoints = is_array($route->waypoints) ? $route->waypoints : [];
        if ($waypoints === []) {
            return;
        }

        $first = $waypoints[0] ?? null;
        if (! is_array($first) || ! isset($first['x'], $first['y'])) {
            return;
        }

        SiteMapCallout::query()
            ->where('target_route_id', $route->id)
            ->where('show_leader', true)
            ->update([
                'anchor_x' => (float) $first['x'],
                'anchor_y' => (float) $first['y'],
            ]);
    }
}
