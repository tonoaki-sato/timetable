<?php

namespace App\Repositories\Contracts;

use App\Models\EditionLane;
use App\Models\EditionLaneStaff;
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
     * 回次共通の計画配置メンバー（assignment_phase = planned, target_date = NULL）を同期
     * 既存の mobility_type / notes を保持し、当日配置や特定日配置は変更しない
     *
     * @param  array<int, int>  $staffIds
     */
    public function syncPlannedCommonMembers(EditionLane $editionLane, array $staffIds): void;

    /**
     * 同一班・同一スタッフ・同一対象日の配置レコードを検索
     */
    public function findStaffAssignment(int $editionLaneId, int $staffId, ?string $targetDate): ?EditionLaneStaff;

    /**
     * 班所属メンバー配置レコードを作成
     *
     * @param  array<string, mixed>  $attributes
     */
    public function createStaffAssignment(array $attributes): EditionLaneStaff;

    /**
     * 班所属メンバー配置レコードを更新
     *
     * @param  array<string, mixed>  $attributes
     */
    public function updateStaffAssignment(EditionLaneStaff $assignment, array $attributes): bool;

    /**
     * 班所属メンバー配置レコードを削除
     */
    public function deleteStaffAssignment(EditionLaneStaff $assignment): bool;
}
