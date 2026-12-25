<?php

namespace App\Repositories\Contracts;

use App\Models\BoothFacilityMaster;
use App\Models\GozaApplication;
use App\Models\GozaDayCheckin;
use App\Models\GozaDayItemSale;
use App\Models\GozaItem;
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
     * 対象開催回次・開催日のござ市区分ブースマスターを vendor_id キーで取得（$dayNumber=null で全日程）
     *
     * @return Collection<int, Collection<int, BoothFacilityMaster>>
     */
    public function getBoothMastersByVendorForDay(int $editionId, ?int $dayNumber): Collection;

    /**
     * 有効な当日販売消耗品（consumable）マスター一覧を取得
     *
     * @return Collection<int, GozaItem>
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
     * 指定IDの当日販売消耗品（consumable）マスター一覧を取得
     *
     * @param  array<int, int>  $itemIds
     * @return Collection<int, GozaItem>
     */
    public function getConsumableItemsByIds(array $itemIds): Collection;

    /**
     * 指定開催回次の当日追加販売明細を永続化（検証・単価・小計計算済みの配列を同期）
     *
     * @param  array<int, array{
     *   id: int|null,
     *   sale_day: int,
     *   goza_application_id: int|null,
     *   goza_item_id: int,
     *   quantity: int,
     *   unit_price: int,
     *   subtotal_amount: int,
     *   notes: string|null
     * }>  $preparedRows
     */
    public function replaceItemSalesForEdition(int $editionId, array $preparedRows): void;
}
