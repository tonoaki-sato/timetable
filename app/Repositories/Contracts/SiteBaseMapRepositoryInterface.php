<?php

namespace App\Repositories\Contracts;

use App\Models\SiteBaseMap;
use App\Models\Timetable;
use Illuminate\Database\Eloquent\Collection;

interface SiteBaseMapRepositoryInterface
{
    /**
     * 運行情報数・配置数カウント付きで全白地図マスターを取得
     *
     * @return Collection<int, SiteBaseMap>
     */
    public function getAllWithCounts(): Collection;

    /**
     * 有効な白地図マスター一覧を取得（デフォルト優先）
     *
     * @return Collection<int, SiteBaseMap>
     */
    public function getActiveOrdered(): Collection;

    /**
     * IDで白地図マスターを取得
     */
    public function findById(int $id): ?SiteBaseMap;

    /**
     * 有効なデフォルト白地図マスターを取得（存在しない場合は標準白地図を作成）
     */
    public function getOrCreateDefault(): SiteBaseMap;

    /**
     * 運行情報で使用する白地図マスターを解決（未設定時はデフォルト白地図を取得・作成）
     */
    public function resolveForTimetable(Timetable $timetable): SiteBaseMap;

    /**
     * 運行情報で使用する白地図マスターを取得（存在しない場合は例外）
     */
    public function findForTimetableOrFail(Timetable $timetable): SiteBaseMap;

    /**
     * 白地図マスターを作成
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): SiteBaseMap;

    /**
     * 白地図マスターを更新
     *
     * @param  array<string, mixed>  $data
     */
    public function update(SiteBaseMap $siteBaseMap, array $data): SiteBaseMap;

    /**
     * 白地図マスターを削除
     */
    public function delete(SiteBaseMap $siteBaseMap): bool;

    /**
     * 指定ID以外の白地図マスターのデフォルトフラグを解除
     */
    public function clearDefaultFlagExcept(?int $exceptId = null): void;

    /**
     * 指定白地図を使用している運行情報件数を取得
     */
    public function countTimetablesUsing(SiteBaseMap $siteBaseMap): int;

    /**
     * デフォルト白地図が既に存在するか判定
     */
    public function hasDefault(): bool;

    /**
     * 指定ID以外の有効な代替白地図を1件取得
     */
    public function findFallbackActive(int $excludeId): ?SiteBaseMap;

    /**
     * 指定された相対ファイルパスが白地図マスターで使用中か判定
     */
    public function isAssetPathUsed(string $relativePath): bool;
}
