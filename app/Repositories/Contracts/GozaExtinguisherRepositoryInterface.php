<?php

namespace App\Repositories\Contracts;

use App\Models\GozaExtinguisherAllocation;
use App\Models\LayoutItem;
use App\Models\Timetable;
use Illuminate\Database\Eloquent\Collection;

interface GozaExtinguisherRepositoryInterface
{
    /**
     * 指定運行日の消火器割当一覧を取得
     *
     * @return Collection<int, GozaExtinguisherAllocation>
     */
    public function getForTimetable(Timetable $timetable): Collection;

    /**
     * 指定運行日の全ブース配置（消火器算定・配置制約チェック用）を取得
     *
     * @return Collection<int, LayoutItem>
     */
    public function getBoothItemsForTimetable(Timetable $timetable): Collection;

    /**
     * 算定計画で対象運行日の消火器割当を全置換（トランザクション）
     *
     * @param  array<int, array{extinguisher_code: string, allocation_type: string, layout_item_ids: array<int, int>, notes?: ?string}>  $planItems
     * @return Collection<int, GozaExtinguisherAllocation>
     */
    public function replaceAllocationsForTimetable(Timetable $timetable, array $planItems): Collection;

    /**
     * 消火器割当を新規作成し対象ブースを紐づける
     *
     * @param  array<int, int>  $layoutItemIds
     */
    public function createAllocationWithItems(
        Timetable $timetable,
        string $extinguisherCode,
        string $allocationType,
        array $layoutItemIds,
        ?string $notes = null,
    ): GozaExtinguisherAllocation;

    /**
     * 消火器割当を更新
     *
     * @param  array<string, mixed>  $data
     */
    public function updateAllocation(GozaExtinguisherAllocation $allocation, array $data): GozaExtinguisherAllocation;

    /**
     * 消火器割当を削除（紐づくブースの extinguisher_allocation_id は null クリア）
     */
    public function deleteAllocation(GozaExtinguisherAllocation $allocation): void;

    /**
     * 指定ブース群を指定割当へ紐づける
     *
     * @param  array<int, int>  $layoutItemIds
     */
    public function attachLayoutItems(GozaExtinguisherAllocation $allocation, array $layoutItemIds): void;

    /**
     * 指定運行日の全消火器コードを最小ブースコード順に EX-01, EX-02... へ再採番する
     */
    public function renumberForTimetable(Timetable $timetable): void;
}
