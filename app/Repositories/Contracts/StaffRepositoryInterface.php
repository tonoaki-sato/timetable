<?php

namespace App\Repositories\Contracts;

use App\Models\EditionSection;
use App\Models\Staff;
use Illuminate\Database\Eloquent\Collection;

interface StaffRepositoryInterface
{
    /**
     * IDによるスタッフ取得
     */
    public function findById(int $id): ?Staff;

    /**
     * IDによるスタッフ取得（存在しない場合は例外）
     */
    public function findOrFail(int $id): Staff;

    /**
     * 複数IDによるスタッフ一括取得
     *
     * @param  array<int, int>  $ids
     * @return Collection<int, Staff>
     */
    public function findByIds(array $ids): Collection;

    /**
     * スタッフ一覧の全件取得（ソート対応）
     *
     * @return Collection<int, Staff>
     */
    public function getAllSorted(?string $sort = null, ?string $direction = null): Collection;

    /**
     * スタッフ一覧の取得（検索・絞り込み・全件取得・フリガナ順または指定ソート順）
     *
     * @return Collection<int, Staff>
     */
    public function getFiltered(
        ?string $search = null,
        ?bool $status = null,
        ?string $staffAttribute = null,
        ?string $sort = null,
        ?string $direction = null,
        ?int $festivalEditionId = null,
    ): Collection;

    /**
     * 稼働可能な全スタッフの取得（アサイン選択用・フリガナ順）
     *
     * @return Collection<int, Staff>
     */
    public function getActiveStaffList(): Collection;

    /**
     * 稼働可能なスタッフを所属・氏名順で取得
     *
     * @return Collection<int, Staff>
     */
    public function getActiveOrderedByAffiliation(): Collection;

    /**
     * 稼働可能なスタッフを指定IDリスト（省略時は全員）で取得（フリガナ順）
     *
     * @param  array<int, int>|null  $ids
     * @return Collection<int, Staff>
     */
    public function getActiveByIds(?array $ids = null, ?int $festivalEditionId = null): Collection;

    /**
     * スタッフ総数を取得（無効含む）
     */
    public function getTotalCount(): int;

    /**
     * 有効なスタッフ総数を取得
     */
    public function getActiveCount(): int;

    /**
     * 有効な班長・専属（固定）スタッフ数を取得
     */
    public function getActiveLeaderCount(): int;

    /**
     * スタッフ新規登録
     *
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Staff;

    /**
     * スタッフ情報更新
     *
     * @param  array<string, mixed>  $attributes
     */
    public function update(Staff $staff, array $attributes): bool;

    /**
     * スタッフ削除
     */
    public function delete(Staff $staff): bool;

    /**
     * グローバル検索用のクイック検索
     *
     * @return Collection<int, Staff>
     */
    public function searchQuick(string $keyword, int $limit = 5): Collection;

    /**
     * アクセストークンによるスタッフ取得
     */
    public function findByAccessToken(string $token): ?Staff;

    /**
     * 正規化比較により、氏名またはフリガナが既存スタッフと一致する重複疑いがあるか判定（停止中含む）
     */
    public function hasPotentialDuplicate(string $name, ?string $kana = null): bool;

    /**
     * 全スタッフをID順でチャンク処理（CSVエクスポート用）
     */
    public function chunkAllOrderedById(int $chunkSize, callable $callback): bool;

    /**
     * マイタイムテーブル画面用に所属班・一時応援派遣関連をロードし、班長を務める開催回次別担当班体制一覧を取得
     *
     * @return Collection<int, EditionSection>
     */
    public function loadShiftRelationsAndGetLedEditionSections(Staff $staff): Collection;

    /**
     * 稼働可能なスタッフを最小列（id, name, kana, staff_attribute）でフリガナ順取得
     *
     * @return Collection<int, Staff>
     */
    public function getActiveStaffMinimal(): Collection;

    /**
     * トークン一括ローテーション対象スタッフを取得（id昇順）
     *
     * @param  list<int>|null  $staffIds
     * @return Collection<int, Staff>
     */
    public function getForTokenRotation(bool $onlyActive = false, ?array $staffIds = null): Collection;

    /**
     * 指定アクセストークンが既存スタッフに使用されているか確認
     */
    public function existsByAccessToken(string $token): bool;
}
