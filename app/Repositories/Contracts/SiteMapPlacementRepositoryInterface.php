<?php

namespace App\Repositories\Contracts;

use App\Models\SiteMap;
use App\Models\SiteMapPlacement;
use Illuminate\Database\Eloquent\Collection;

interface SiteMapPlacementRepositoryInterface
{
    /**
     * 図面に紐づく全配置オブジェクトを取得
     *
     * @return Collection<int, SiteMapPlacement>
     */
    public function getForSiteMap(SiteMap $siteMap): Collection;

    /**
     * 指定ID群に一致する配置オブジェクトを一括取得
     *
     * @param  array<int, int>  $ids
     * @return Collection<int, SiteMapPlacement>
     */
    public function findByIds(SiteMap $siteMap, array $ids): Collection;

    /**
     * 図面内の特定配置オブジェクトを取得
     */
    public function findForSiteMap(SiteMap $siteMap, int $placementId): ?SiteMapPlacement;

    /**
     * 図面・ブース設備マスターの配置を取得
     */
    public function findForSiteMapAndMaster(SiteMap $siteMap, int $masterId): ?SiteMapPlacement;

    /**
     * 配置オブジェクトを保存
     */
    public function save(SiteMapPlacement $placement, bool $withRelations = true): SiteMapPlacement;

    /**
     * 配置オブジェクトを削除
     */
    public function delete(SiteMapPlacement $placement): bool;

    /**
     * 図面上の全配置オブジェクトを一括削除
     */
    public function clearForSiteMap(SiteMap $siteMap): bool;

    /**
     * 指定図面・ブース設備マスターの組み合わせが既に配置されているか判定
     */
    public function existsForSiteMapAndMaster(int $siteMapId, int $masterId): bool;
}
