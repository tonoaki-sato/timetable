<?php

namespace App\Repositories\Contracts;

use App\Models\Area;
use App\Models\FestivalEdition;
use Illuminate\Database\Eloquent\Collection;

interface AreaRepositoryInterface
{
    /**
     * 全エリアを登録件数・利用運行数・関連拠点付きで表示順に取得
     *
     * @return Collection<int, Area>
     */
    public function getAllWithCountsAndLocation(): Collection;

    /**
     * 有効なエリア一覧を表示順に取得
     *
     * @return Collection<int, Area>
     */
    public function getActiveOrdered(): Collection;

    /**
     * 指定開催年次で選択対象となるエリア一覧を取得
     * （有効な全エリア＋当該開催年次のブース・設備マスターで使用中の無効エリア）
     *
     * @return Collection<int, Area>
     */
    public function getForFestivalEdition(FestivalEdition $edition, bool $withScopedMasters = false): Collection;

    /**
     * IDによるエリア取得
     */
    public function findById(int $id): ?Area;

    /**
     * 最大表示順を取得
     */
    public function getMaxDisplayOrder(): int;

    /**
     * エリアを新規作成
     *
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Area;

    /**
     * エリアを更新
     *
     * @param  array<string, mixed>  $attributes
     */
    public function update(Area $area, array $attributes): Area;

    /**
     * エリアを削除
     */
    public function delete(Area $area): bool;

    /**
     * エリアを参照しているブース・設備マスター件数を取得
     */
    public function countMasters(Area $area): int;

    /**
     * エリアの表示順を一括更新
     *
     * @param  array<int, int>  $areaIds
     */
    public function reorder(array $areaIds): void;
}
