<?php

namespace App\Repositories\Contracts;

use App\Models\FestivalEdition;
use App\Models\Lane;
use Illuminate\Database\Eloquent\Collection;

interface LaneRepositoryInterface
{
    /**
     * 全担当班マスターを親子階層・利用数・参照開催回次・タスクグループ一覧付きで表示順に取得
     *
     * @return Collection<int, Lane>
     */
    public function getAllWithDetails(): Collection;

    /**
     * 有効な担当班マスター一覧を表示順に取得
     *
     * @return Collection<int, Lane>
     */
    public function getActiveOrdered(): Collection;

    /**
     * 有効な担当班マスター一覧を親班情報付きで表示順に取得
     *
     * @return Collection<int, Lane>
     */
    public function getActiveOrderedWithParent(): Collection;

    /**
     * 指定ID群の担当班マスターを親班情報付きで表示順に取得
     *
     * @param  array<int, int>  $ids
     * @return Collection<int, Lane>
     */
    public function findByIdsWithParent(array $ids): Collection;

    /**
     * 親班候補（トップレベル・終日担当）を取得
     *
     * @return Collection<int, Lane>
     */
    public function getParentCandidates(?int $excludeLaneId = null): Collection;

    /**
     * 指定開催回次で未編成の有効な担当班マスター一覧を表示順に取得
     *
     * @return Collection<int, Lane>
     */
    public function getAvailableForEdition(FestivalEdition $edition): Collection;

    /**
     * IDによる担当班マスター取得
     */
    public function findById(int $id): ?Lane;

    /**
     * 名称（または「班」を除いた名称）から担当班マスターを取得
     */
    public function findByNameOrCleanName(string $name, string $cleanName): ?Lane;

    /**
     * 最大表示順を取得
     */
    public function getMaxDisplayOrder(): int;

    /**
     * 担当班マスターを新規作成
     *
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Lane;

    /**
     * 担当班マスターを更新
     *
     * @param  array<string, mixed>  $attributes
     */
    public function update(Lane $lane, array $attributes): Lane;

    /**
     * 担当班マスターを削除
     */
    public function delete(Lane $lane): bool;

    /**
     * 担当班マスターを参照している開催回次別編成件数を取得
     */
    public function countEditionLanes(Lane $lane): int;

    /**
     * 担当班マスター配下の子班件数を取得
     */
    public function countChildLanes(Lane $lane): int;

    /**
     * 担当班マスターの表示順を一括更新
     *
     * @param  array<int, int>  $laneIds
     */
    public function reorder(array $laneIds): void;
}
