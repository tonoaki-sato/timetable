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
     * 対象開催回次の全ござ市区分ブースマスターを vendor_id キーで取得（日程フィルタなし）
     *
     * @return Collection<int, Collection<int, BoothFacilityMaster>>
     */
    public function getBoothMastersByVendorForEdition(int $editionId): Collection;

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
     * 指定開催回次の当日追加販売明細一覧を取得（販売日・ID昇順）
     *
     * @return Collection<int, GozaDayItemSale>
     */
    public function getItemSalesForEdition(int $editionId): Collection;

    /**
     * 指定申込IDの当日受付レコードを upsert（1申込1レコード）
     *
     * @param  array<string, mixed>  $attributes
     */
    public function upsertCheckinForApplication(int $applicationId, array $attributes): GozaDayCheckin;

    /**
     * 指定開催回次の当日追加販売明細を一括同期（既存行の品目不変時は単価スナップショットを維持）
     *
     * @param  array<int, array{
     *   id?: int|null,
     *   sale_day?: int|string|null,
     *   goza_application_id?: int|null,
     *   goza_rental_item_id: int,
     *   quantity: int,
     *   notes?: string|null
     * }>  $salesPayloads
     */
    public function syncItemSalesForEdition(int $editionId, array $salesPayloads): void;
}
