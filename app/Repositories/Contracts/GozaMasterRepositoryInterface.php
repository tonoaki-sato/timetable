<?php

namespace App\Repositories\Contracts;

use App\Models\Equipment;
use App\Models\GozaFeeMaster;
use App\Models\GozaPricingSetting;
use App\Models\GozaRentalItem;
use Illuminate\Database\Eloquent\Collection;

interface GozaMasterRepositoryInterface
{
    /**
     * 現行出店料マスター一覧を取得
     *
     * @return Collection<int, GozaFeeMaster>
     */
    public function getAllFeeMasters(): Collection;

    /**
     * 現行出店料マスターを更新
     *
     * @param  array<string, mixed>  $data
     */
    public function updateFeeMaster(GozaFeeMaster $feeMaster, array $data): GozaFeeMaster;

    /**
     * 現行ござ市貸出品マスター一覧を取得（資機材・保管場所含む）
     *
     * @return Collection<int, GozaRentalItem>
     */
    public function getAllRentalItems(): Collection;

    /**
     * ござ市貸出品マスターに登録可能な資機材一覧を取得（パイプテント・パイプテント用三方幕除外）
     *
     * @return Collection<int, Equipment>
     */
    public function getGozaRentalEligibleEquipments(): Collection;

    /**
     * 貸出品を新規登録
     *
     * @param  array<string, mixed>  $data
     */
    public function createRentalItem(array $data): GozaRentalItem;

    /**
     * 貸出品を更新
     *
     * @param  array<string, mixed>  $data
     */
    public function updateRentalItem(GozaRentalItem $rentalItem, array $data): GozaRentalItem;

    /**
     * 貸出品を削除
     */
    public function deleteRentalItem(GozaRentalItem $rentalItem): bool;

    /**
     * その他随時改定設定一覧を取得
     *
     * @return Collection<int, GozaPricingSetting>
     */
    public function getAllPricingSettings(): Collection;

    /**
     * その他随時改定設定を更新
     *
     * @param  array<string, mixed>  $data
     */
    public function updatePricingSetting(GozaPricingSetting $setting, array $data): GozaPricingSetting;
}
