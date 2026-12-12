<?php

namespace App\Repositories\Contracts;

use App\Models\SiteBaseMap;
use App\Models\SiteMapPlacement;
use App\Models\Timetable;
use Illuminate\Database\Eloquent\Collection;

interface SiteMapPlacementRepositoryInterface
{
    /**
     * 運行情報・白地図に紐づく全配置オブジェクトを取得
     *
     * @return Collection<int, SiteMapPlacement>
     */
    public function getForTimetableAndBaseMap(Timetable $timetable, SiteBaseMap $siteBaseMap): Collection;

    /**
     * 指定ID群に一致する白地図配置オブジェクトを一括取得
     *
     * @param  array<int, int>  $ids
     * @return Collection<int, SiteMapPlacement>
     */
    public function findByIds(Timetable $timetable, SiteBaseMap $siteBaseMap, array $ids): Collection;

    /**
     * 配置オブジェクトを保存
     */
    public function save(SiteMapPlacement $placement, bool $withRelations = true): SiteMapPlacement;

    /**
     * 配置オブジェクトを削除
     */
    public function delete(SiteMapPlacement $placement): bool;

    /**
     * 運行情報・白地図上の全配置オブジェクトを一括削除
     */
    public function clear(Timetable $timetable, SiteBaseMap $siteBaseMap): bool;

    /**
     * 指定白地図に紐づく配置オブジェクト件数を取得
     */
    public function countUsingBaseMap(SiteBaseMap $siteBaseMap): int;

    /**
     * 指定白地図・ブース設備マスターの組み合わせが既に配置されているか判定
     */
    public function existsForBaseMapAndMaster(int $siteBaseMapId, int $masterId): bool;
}
