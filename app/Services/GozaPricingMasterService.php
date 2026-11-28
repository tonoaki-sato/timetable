<?php

namespace App\Services;

use App\Models\Equipment;
use App\Models\GozaFeeMaster;
use App\Models\GozaPricingSetting;
use App\Models\GozaRentalItem;
use App\Repositories\Contracts\GozaMasterRepositoryInterface;
use Illuminate\Validation\ValidationException;

class GozaPricingMasterService
{
    public function __construct(
        protected GozaMasterRepositoryInterface $gozaMasterRepository
    ) {}

    /**
     * 現行料金・貸出単価マスター画面の表示用データを取得
     *
     * @return array<string, mixed>
     */
    public function getIndexViewData(): array
    {
        return [
            'feeMasters' => $this->gozaMasterRepository->getAllFeeMasters(),
            'rentalItems' => $this->gozaMasterRepository->getAllRentalItems(),
            'eligibleEquipments' => $this->gozaMasterRepository->getGozaRentalEligibleEquipments(),
            'pricingSettings' => $this->gozaMasterRepository->getAllPricingSettings(),
        ];
    }

    /**
     * 現行出店料マスターを更新
     *
     * @param  array<string, mixed>  $data
     */
    public function updateFeeMaster(GozaFeeMaster $feeMaster, array $data): GozaFeeMaster
    {
        return $this->gozaMasterRepository->updateFeeMaster($feeMaster, $data);
    }

    /**
     * ござ市貸出品を新規登録（パイプテント・パイプテント用三方幕は厳密拒否）
     *
     * @param  array<string, mixed>  $data
     */
    public function createRentalItem(array $data): GozaRentalItem
    {
        $this->assertAllowedGozaEquipment((int) $data['equipment_id']);
        $bundledId = isset($data['bundled_rental_item_id']) && $data['bundled_rental_item_id'] !== ''
            ? (int) $data['bundled_rental_item_id']
            : null;
        $this->assertValidBundledRentalItem($bundledId);
        $data['bundled_rental_item_id'] = $bundledId;

        if (! isset($data['display_order'])) {
            $maxOrder = (int) $this->gozaMasterRepository->getAllRentalItems()->max('display_order');
            $data['display_order'] = $maxOrder + 10;
        }

        return $this->gozaMasterRepository->createRentalItem($data);
    }

    /**
     * ござ市貸出品を更新（パイプテント・パイプテント用三方幕は厳密拒否）
     *
     * @param  array<string, mixed>  $data
     */
    public function updateRentalItem(GozaRentalItem $rentalItem, array $data): GozaRentalItem
    {
        $this->assertAllowedGozaEquipment((int) $data['equipment_id']);
        $bundledId = isset($data['bundled_rental_item_id']) && $data['bundled_rental_item_id'] !== ''
            ? (int) $data['bundled_rental_item_id']
            : null;
        $this->assertValidBundledRentalItem($bundledId, $rentalItem->id);
        $data['bundled_rental_item_id'] = $bundledId;

        return $this->gozaMasterRepository->updateRentalItem($rentalItem, $data);
    }

    /**
     * ござ市貸出品を削除（申込履歴から参照されている場合は拒否）
     */
    public function deleteRentalItem(GozaRentalItem $rentalItem): bool
    {
        if ($rentalItem->applicationEquipments()->exists()) {
            throw ValidationException::withMessages([
                'rental_item' => ['この貸出品は既に申込明細から参照されているため削除できません。受付停止（無効化）へ切り替えてください。'],
            ]);
        }

        return $this->gozaMasterRepository->deleteRentalItem($rentalItem);
    }

    /**
     * その他随時改定設定を更新
     *
     * @param  array<string, mixed>  $data
     */
    public function updatePricingSetting(GozaPricingSetting $setting, array $data): GozaPricingSetting
    {
        return $this->gozaMasterRepository->updatePricingSetting($setting, $data);
    }

    /**
     * パイプテント・パイプテント用三方幕がござ市貸出品として登録されないことを検証
     *
     * @throws ValidationException
     */
    protected function assertAllowedGozaEquipment(int $equipmentId): void
    {
        $equipment = Equipment::find($equipmentId);
        if ($equipment === null || ! $equipment->category_enum->isAllowedForGozaRental()) {
            throw ValidationException::withMessages([
                'equipment_id' => ['パイプテントおよびパイプテント用横幕・三方幕はござ市出店者への貸出対象外のため登録できません。'],
            ]);
        }
    }

    /**
     * 基本セット付属貸出品の自己参照・循環参照を防止
     *
     * @throws ValidationException
     */
    protected function assertValidBundledRentalItem(?int $bundledRentalItemId, ?int $selfId = null): void
    {
        if ($bundledRentalItemId === null) {
            return;
        }

        if ($selfId !== null && $bundledRentalItemId === $selfId) {
            throw ValidationException::withMessages([
                'bundled_rental_item_id' => ['基本セット付属貸出品に自分自身は指定できません。'],
            ]);
        }

        $target = GozaRentalItem::find($bundledRentalItemId);
        if ($target === null) {
            throw ValidationException::withMessages([
                'bundled_rental_item_id' => ['指定された基本セット付属貸出品が見つかりません。'],
            ]);
        }

        if ($selfId !== null && $target->bundled_rental_item_id === $selfId) {
            throw ValidationException::withMessages([
                'bundled_rental_item_id' => ['基本セット付属貸出品の循環参照となるため指定できません。'],
            ]);
        }
    }
}
