<?php

namespace App\Repositories\Contracts;

use App\Models\SiteMap;
use App\Models\SiteMapBarricade;
use App\Models\SiteMapCone;
use App\Models\SiteMapConeBar;
use Illuminate\Database\Eloquent\Collection;

interface SiteMapConeRepositoryInterface
{
    /**
     * @return Collection<int, SiteMapCone>
     */
    public function getCones(SiteMap $siteMap): Collection;

    /**
     * @param  array<int, int>  $ids
     * @return Collection<int, SiteMapCone>
     */
    public function findConesByIds(SiteMap $siteMap, array $ids): Collection;

    public function findConeById(SiteMap $siteMap, int $id): ?SiteMapCone;

    public function saveCone(SiteMapCone $cone): SiteMapCone;

    public function deleteCone(SiteMapCone $cone): bool;

    /**
     * @return Collection<int, SiteMapConeBar>
     */
    public function getBars(SiteMap $siteMap): Collection;

    /**
     * 指定コーンに接続されているバー一覧を取得
     *
     * @return Collection<int, SiteMapConeBar>
     */
    public function getBarsForCone(SiteMapCone $cone): Collection;

    public function saveBar(SiteMapConeBar $bar): SiteMapConeBar;

    public function deleteBar(SiteMapConeBar $bar): bool;

    public function deleteBarsForCone(SiteMapCone $cone): int;

    /**
     * @return Collection<int, SiteMapBarricade>
     */
    public function getBarricades(SiteMap $siteMap): Collection;

    /**
     * @param  array<int, int>  $ids
     * @return Collection<int, SiteMapBarricade>
     */
    public function findBarricadesByIds(SiteMap $siteMap, array $ids): Collection;

    public function findBarricadeById(SiteMap $siteMap, int $id): ?SiteMapBarricade;

    public function saveBarricade(SiteMapBarricade $barricade): SiteMapBarricade;

    public function deleteBarricade(SiteMapBarricade $barricade): bool;

    /**
     * 図面上の全カラーコーン・バリケード関連配置をクリア
     */
    public function clearAll(SiteMap $siteMap): void;
}
