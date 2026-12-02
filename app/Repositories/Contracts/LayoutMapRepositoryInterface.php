<?php

namespace App\Repositories\Contracts;

use App\DTOs\LayoutItemFilterDTO;
use App\Models\LayoutItem;
use App\Models\LayoutMap;
use App\Models\Timetable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface LayoutMapRepositoryInterface
{
    /**
     * タイムテーブルに紐づく現場配置図面を取得（なければ作成）
     */
    public function getOrCreateForTimetable(Timetable $timetable): LayoutMap;

    /**
     * 図面詳細を取得
     */
    public function findWithDetails(int $id): ?LayoutMap;

    /**
     * 図面内の配置アイテム集計値（区分別・エリア×形態別・マップ配置件数）を DB 側で集計して取得
     *
     * @return array{
     *   total_booths: int,
     *   total_facilities: int,
     *   total_items: int,
     *   placed_count: int,
     *   unplaced_count: int,
     *   booth_categories: array<string, int>,
     *   facility_categories: array<string, int>,
     *   area_totals: array<int, int>,
     *   area_booth_types: array<int, array<string, int>>
     * }
     */
    public function getSummaryAggregates(int $mapId, ?int $timetableId = null, ?int $siteBaseMapId = null): array;

    /**
     * 配置アイテム一覧をページネーション取得（絞り込み・検索・ソート対応）
     */
    public function paginateItems(
        LayoutMap $map,
        LayoutItemFilterDTO $filter,
        ?int $timetableId = null,
        ?int $siteBaseMapId = null,
    ): LengthAwarePaginator;

    /**
     * 配置アイテムを新規登録
     *
     * @param  array<string, mixed>  $data
     */
    public function storeItem(LayoutMap $map, array $data): LayoutItem;

    /**
     * 配置アイテムを更新
     *
     * @param  array<string, mixed>  $data
     */
    public function updateItem(LayoutItem $item, array $data): LayoutItem;

    /**
     * 配置アイテムを削除
     */
    public function deleteItem(LayoutItem $item): void;

    /**
     * グローバル検索用のクイック検索
     *
     * @return Collection<int, LayoutItem>
     */
    public function searchQuick(string $keyword, ?int $timetableId = null, int $limit = 5): Collection;
}
