<?php

namespace App\Repositories\Contracts;

use App\Models\GozaFeeMaster;
use App\Models\GozaItem;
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
     * 現行ござ市貸出品マスター一覧を取得
     *
     * @return Collection<int, GozaItem>
     */
    public function getAllRentalItems(): Collection;

    /**
     * 貸出品を新規登録
     *
     * @param  array<string, mixed>  $data
     */
    public function createRentalItem(array $data): GozaItem;

    /**
     * 貸出品を更新
     *
     * @param  array<string, mixed>  $data
     */
    public function updateRentalItem(GozaItem $rentalItem, array $data): GozaItem;

    /**
     * 貸出品を削除
     */
    public function deleteRentalItem(GozaItem $rentalItem): bool;
}
