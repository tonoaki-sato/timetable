<?php

namespace App\Repositories\Contracts;

use App\Models\EditionSection;
use App\Models\EditionSectionStaff;
use App\Models\FestivalEdition;
use Illuminate\Database\Eloquent\Collection;

interface EditionSectionRepositoryInterface
{
    /**
     * 指定開催回次の担当班体制一覧をマスター表示順で取得
     *
     * @return Collection<int, EditionSection>
     */
    public function getForEdition(FestivalEdition $edition): Collection;

    /**
     * 指定開催回次の担当班体制一覧を詳細リレーション付きで取得
     *
     * @return Collection<int, EditionSection>
     */
    public function getForEditionWithDetails(FestivalEdition $edition): Collection;

    /**
     * 指定開催回次の印刷用担当班体制一覧を取得
     *
     * @return Collection<int, EditionSection>
     */
    public function getForEditionPrint(FestivalEdition $edition): Collection;

    /**
     * 開催回次内の指定IDの編成を取得
     */
    public function findForEditionById(FestivalEdition $edition, int $editionSectionId): ?EditionSection;

    /**
     * 開催回次内の指定担当班マスターIDの編成を取得
     */
    public function findForEditionBySectionId(FestivalEdition $edition, int $sectionId): ?EditionSection;

    /**
     * 指定開催回次に担当班体制を作成
     *
     * @param  array<string, mixed>  $attributes
     */
    public function create(FestivalEdition $edition, array $attributes): EditionSection;

    /**
     * 担当班体制を更新
     *
     * @param  array<string, mixed>  $attributes
     */
    public function update(EditionSection $editionSection, array $attributes): bool;

    /**
     * 担当班体制を削除
     */
    public function delete(EditionSection $editionSection): bool;

    /**
     * 回次共通の計画配置（is_day_of = false, target_date = NULL）の班長・メンバーを同期
     * 班長とメンバーの両方に含まれたIDは班長を優先し、既存の is_fixed / notes を保持する
     * 当日追加配置や特定日配置は変更しない
     *
     * @param  array<int, int>  $leaderStaffIds
     * @param  array<int, int>  $memberStaffIds
     */
    public function syncPlannedCommonAssignments(EditionSection $editionSection, array $leaderStaffIds, array $memberStaffIds): void;

    /**
     * 同一班・同一スタッフ・同一対象日の配置レコードを検索
     */
    public function findStaffAssignment(int $editionSectionId, int $staffId, ?string $targetDate): ?EditionSectionStaff;

    /**
     * 班所属メンバー配置レコードを作成
     *
     * @param  array<string, mixed>  $attributes
     */
    public function createStaffAssignment(array $attributes): EditionSectionStaff;

    /**
     * 班所属メンバー配置レコードを更新
     *
     * @param  array<string, mixed>  $attributes
     */
    public function updateStaffAssignment(EditionSectionStaff $assignment, array $attributes): bool;

    /**
     * 班所属メンバー配置レコードを削除
     */
    public function deleteStaffAssignment(EditionSectionStaff $assignment): bool;
}
