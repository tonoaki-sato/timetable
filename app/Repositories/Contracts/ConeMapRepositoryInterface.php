<?php

namespace App\Repositories\Contracts;

use App\Models\ConeMapBar;
use App\Models\ConeMapBarricade;
use App\Models\ConeMapCallout;
use App\Models\ConeMapCone;
use App\Models\SiteMap;
use Illuminate\Database\Eloquent\Collection;

interface ConeMapRepositoryInterface
{
    /**
     * @return Collection<int, ConeMapCone>
     */
    public function getCones(SiteMap $siteMap): Collection;

    /**
     * @param  array<int, int>  $ids
     * @return Collection<int, ConeMapCone>
     */
    public function findConesByIds(SiteMap $siteMap, array $ids): Collection;

    public function findConeById(SiteMap $siteMap, int $id): ?ConeMapCone;

    public function saveCone(ConeMapCone $cone): ConeMapCone;

    public function deleteCone(ConeMapCone $cone): bool;

    /**
     * @return Collection<int, ConeMapBar>
     */
    public function getBars(SiteMap $siteMap): Collection;

    public function findBarById(SiteMap $siteMap, int $id): ?ConeMapBar;

    /**
     * 指定コーンに接続されているバー一覧を取得
     *
     * @return Collection<int, ConeMapBar>
     */
    public function getBarsForCone(ConeMapCone $cone): Collection;

    public function saveBar(ConeMapBar $bar): ConeMapBar;

    public function deleteBar(ConeMapBar $bar): bool;

    public function deleteBarsForCone(ConeMapCone $cone): int;

    /**
     * @return Collection<int, ConeMapBarricade>
     */
    public function getBarricades(SiteMap $siteMap): Collection;

    /**
     * @param  array<int, int>  $ids
     * @return Collection<int, ConeMapBarricade>
     */
    public function findBarricadesByIds(SiteMap $siteMap, array $ids): Collection;

    public function findBarricadeById(SiteMap $siteMap, int $id): ?ConeMapBarricade;

    public function saveBarricade(ConeMapBarricade $barricade): ConeMapBarricade;

    public function deleteBarricade(ConeMapBarricade $barricade): bool;

    /**
     * @return Collection<int, ConeMapCallout>
     */
    public function getCallouts(SiteMap $siteMap): Collection;

    public function findCalloutById(SiteMap $siteMap, int $id): ?ConeMapCallout;

    public function saveCallout(ConeMapCallout $callout): ConeMapCallout;

    public function deleteCallout(ConeMapCallout $callout): bool;

    /**
     * コーンに紐づく吹き出しのアンカー座標を同期更新
     */
    public function syncCalloutAnchorsForCone(ConeMapCone $cone): void;

    /**
     * バリケードに紐づく吹き出しのアンカー座標を同期更新
     */
    public function syncCalloutAnchorsForBarricade(ConeMapBarricade $barricade): void;

    /**
     * 図面上の全カラーコーン・バリケード関連配置をクリア
     */
    public function clearAll(SiteMap $siteMap): void;
}
