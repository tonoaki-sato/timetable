<?php

namespace App\Repositories\Contracts;

use App\Models\BoothFacilityMaster;
use App\Models\GozaApplication;
use App\Models\GozaDayCheckin;
use App\Models\GozaDayItemSale;
use App\Models\GozaRentalItem;
use Illuminate\Support\Collection;

interface GozaDayCheckinRepositoryInterface
{
    /**
     * 開催回次の承認済み申込一覧（受付・チェックシート用Eager Load済み）を取得
     *
     * @return Collection<int, GozaApplication>
     */
    public function getApprovedApplicationsForEdition(int $editionId): Collection;

    /**
     * 対象開催回次・開催日のござ市区分ブースマスターを vendor_id キーで取得
     *
     * @return Collection<int, Collection<int, BoothFacilityMaster>>
     */
    public function getBoothMastersByVendorForDay(int $editionId, ?int $dayNumber): Collection;

    /**
     * 対象開催回次でござ市区分ブースマスターが1件以上存在する vendor_id 一覧を取得
     *
     * @return array<int, int>
     */
    public function getAllGozaVendorIdsInEdition(int $editionId): array;

    /**
     * 有効な当日販売消耗品（consumable）マスター一覧を取得
     *
     * @return Collection<int, GozaRentalItem>
     */
    public function getActiveConsumableItems(): Collection;

    /**
     * 指定運行日の当日追加販売明細一覧を取得
     *
     * @return Collection<int, GozaDayItemSale>
     */
    public function getItemSalesForTimetable(int $timetableId): Collection;

    /**
     * 他日程の当日受付レコード一覧を取得
     *
     * @param  array<int, int>  $applicationIds
     * @return Collection<int, GozaDayCheckin>
     */
    public function getCheckinsByApplicationIdsForOtherDays(array $applicationIds, int $excludeTimetableId): Collection;

    /**
     * 指定運行日・申込IDの当日受付レコードを upsert
     *
     * @param  array<string, mixed>  $attributes
     */
    public function upsertCheckinForTimetable(int $timetableId, int $applicationId, array $attributes): GozaDayCheckin;

    /**
     * 指定運行日の当日追加販売明細を一括同期（既存行の品目不変時は単価スナップショットを維持）
     *
     * @param  array<int, array{
     *   id?: int|null,
     *   goza_application_id?: int|null,
     *   goza_rental_item_id: int,
     *   quantity: int,
     *   notes?: string|null
     * }>  $salesPayloads
     */
    public function syncItemSalesForTimetable(int $timetableId, array $salesPayloads): void;
}
