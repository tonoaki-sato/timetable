<?php

namespace App\Repositories\Contracts;

use App\Models\EditionLane;
use App\Models\FestivalEdition;
use Illuminate\Database\Eloquent\Collection;

interface EditionLaneRepositoryInterface
{
    /**
     * 指定開催回次の担当班体制一覧をマスター表示順で取得
     *
     * @return Collection<int, EditionLane>
     */
    public function getForEdition(FestivalEdition $edition): Collection;

    /**
     * 指定開催回次の担当班体制一覧を詳細リレーション付きで取得
     *
     * @return Collection<int, EditionLane>
     */
    public function getForEditionWithDetails(FestivalEdition $edition): Collection;

    /**
     * 指定開催回次の印刷用担当班体制一覧を取得
     *
     * @return Collection<int, EditionLane>
     */
    public function getForEditionPrint(FestivalEdition $edition): Collection;

    /**
     * 開催回次内の指定IDの編成を取得
     */
    public function findForEditionById(FestivalEdition $edition, int $editionLaneId): ?EditionLane;

    /**
     * 開催回次内の指定担当班マスターIDの編成を取得
     */
    public function findForEditionByLaneId(FestivalEdition $edition, int $laneId): ?EditionLane;

    /**
     * 指定開催回次に担当班体制を作成
     *
     * @param  array<string, mixed>  $attributes
     */
    public function create(FestivalEdition $edition, array $attributes): EditionLane;

    /**
     * 担当班体制を更新
     *
     * @param  array<string, mixed>  $attributes
     */
    public function update(EditionLane $editionLane, array $attributes): bool;

    /**
     * 担当班体制を削除
     */
    public function delete(EditionLane $editionLane): bool;

    /**
     * 固定スタッフを同期
     *
     * @param  array<int, int>  $staffIds
     */
    public function syncFixedStaff(EditionLane $editionLane, array $staffIds): void;

    /**
     * 既存を保持したまま固定スタッフを追加
     *
     * @param  array<int, int>  $staffIds
     */
    public function syncFixedStaffWithoutDetaching(EditionLane $editionLane, array $staffIds): void;

    /**
     * 固定スタッフを解除
     */
    public function detachFixedStaff(EditionLane $editionLane, int $staffId): void;
}
