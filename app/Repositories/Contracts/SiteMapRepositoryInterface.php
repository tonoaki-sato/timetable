<?php

namespace App\Repositories\Contracts;

use App\DTOs\SiteMap\SiteMapFilterDTO;
use App\Enums\SiteMapType;
use App\Models\FestivalEdition;
use App\Models\SiteBaseMap;
use App\Models\SiteMap;
use Illuminate\Database\Eloquent\Collection;

interface SiteMapRepositoryInterface
{
    /**
     * フィルター条件に基づいて統合白地図一覧を取得
     *
     * @return Collection<int, SiteMap>
     */
    public function listFiltered(SiteMapFilterDTO $filter): Collection;

    /**
     * IDで統合白地図を取得（リレーション付き）
     */
    public function findWithRelations(int $id): ?SiteMap;

    /**
     * 統合白地図を新規作成
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): SiteMap;

    /**
     * 統合白地図を更新
     *
     * @param  array<string, mixed>  $data
     */
    public function update(SiteMap $siteMap, array $data): SiteMap;

    /**
     * 統合白地図を削除
     */
    public function delete(SiteMap $siteMap): bool;

    /**
     * 指定開催年次・種別の最新図面を1件取得
     */
    public function findLatestForEditionAndType(int $festivalEditionId, SiteMapType $type): ?SiteMap;

    /**
     * 指定開催年次・種別の全図面一覧を取得
     *
     * @return Collection<int, SiteMap>
     */
    public function getForEditionAndType(FestivalEdition $edition, SiteMapType $type): Collection;

    /**
     * 指定ベース白地図を使用している統合図面件数を取得
     */
    public function countUsingBaseMap(SiteBaseMap $siteBaseMap): int;
}
