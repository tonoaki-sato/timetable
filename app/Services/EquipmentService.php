<?php

namespace App\Services;

use App\DTOs\EquipmentFilterDTO;
use App\Models\Equipment;
use App\Models\EquipmentRentalPrice;
use App\Repositories\Contracts\EquipmentRepositoryInterface;
use App\Repositories\Contracts\LocationRepositoryInterface;
use App\Repositories\Contracts\StaffRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EquipmentService
{
    public function __construct(
        protected EquipmentRepositoryInterface $equipmentRepository,
        protected LocationRepositoryInterface $locationRepository,
        protected StaffRepositoryInterface $staffRepository,
    ) {}

    /**
     * 資機材一覧画面の表示用データを取得
     *
     * @return array<string, mixed>
     */
    public function getIndexViewData(EquipmentFilterDTO $filter, int $perPage = EquipmentFilterDTO::PER_PAGE): array
    {
        $equipments = $this->equipmentRepository->getPaginated($filter, $perPage);
        $counts = $this->equipmentRepository->getCountsByType();
        $locations = $this->locationRepository->getActiveWithTypeOrdered();
        $staffList = $this->staffRepository->getActiveStaffMinimal();

        return [
            'equipments' => $equipments,
            'locations' => $locations,
            'staffList' => $staffList,
            'typeFilter' => $filter->type,
            'keyword' => $filter->keyword,
            'totalCount' => $counts['total'],
            'committeeCount' => $counts['committee'],
            'rentalCount' => $counts['rental'],
            'personalCount' => $counts['personal'],
        ];
    }

    /**
     * 資機材の新規登録（レンタル単価履歴の記録を含む）
     *
     * @param  array<string, mixed>  $data
     */
    public function createEquipment(array $data, ?int $userId = null): Equipment
    {
        $pricePayload = $this->extractRentalPricePayload($data);

        if ($userId !== null && empty($data['created_by'])) {
            $data['created_by'] = $userId;
        }

        return DB::transaction(function () use ($data, $pricePayload, $userId): Equipment {
            $equipment = $this->equipmentRepository->create($data);
            $this->recordRentalPriceIfChanged($equipment, $pricePayload, $userId, isNew: true);

            return $equipment;
        });
    }

    /**
     * 資機材情報の更新（レンタル単価が改定された場合は履歴を記録）
     *
     * @param  array<string, mixed>  $data
     */
    public function updateEquipment(Equipment $equipment, array $data, ?int $userId = null): bool
    {
        $pricePayload = $this->extractRentalPricePayload($data);

        return DB::transaction(function () use ($equipment, $data, $pricePayload, $userId): bool {
            $updated = $this->equipmentRepository->update($equipment, $data);
            $equipment->refresh();
            $this->recordRentalPriceIfChanged($equipment, $pricePayload, $userId, isNew: false);

            return $updated;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{unit_price: ?int, revised_at: ?string, note: ?string}
     */
    protected function extractRentalPricePayload(array &$data): array
    {
        $unitPrice = array_key_exists('rental_unit_price', $data) && $data['rental_unit_price'] !== null && $data['rental_unit_price'] !== ''
            ? (int) $data['rental_unit_price']
            : null;
        $revisedAt = isset($data['rental_price_revised_at']) && trim((string) $data['rental_price_revised_at']) !== ''
            ? trim((string) $data['rental_price_revised_at'])
            : null;
        $note = isset($data['rental_price_revision_note']) && trim((string) $data['rental_price_revision_note']) !== ''
            ? trim((string) $data['rental_price_revision_note'])
            : null;

        unset($data['rental_unit_price'], $data['rental_price_revised_at'], $data['rental_price_revision_note']);

        return [
            'unit_price' => $unitPrice,
            'revised_at' => $revisedAt,
            'note' => $note,
        ];
    }

    /**
     * @param  array{unit_price: ?int, revised_at: ?string, note: ?string}  $pricePayload
     */
    protected function recordRentalPriceIfChanged(
        Equipment $equipment,
        array $pricePayload,
        ?int $userId,
        bool $isNew
    ): void {
        if (! $equipment->isRental() || $pricePayload['unit_price'] === null) {
            return;
        }

        $unitPrice = $pricePayload['unit_price'];
        $revisedAt = $pricePayload['revised_at'] ?? now()->toDateString();
        $note = $pricePayload['note'];

        if (! $isNew) {
            /** @var EquipmentRentalPrice|null $latest */
            $latest = $equipment->latestRentalPrice()->first();
            if ($latest !== null) {
                $samePrice = (int) $latest->unit_price === $unitPrice;
                $sameDate = $latest->revised_at?->format('Y-m-d') === $revisedAt;
                $sameNote = ($latest->note ?? null) === $note;

                if ($samePrice && $sameDate && $sameNote) {
                    return;
                }
            }
        }

        $equipment->rentalPrices()->create([
            'unit_price' => $unitPrice,
            'revised_at' => $revisedAt,
            'note' => $note,
            'created_by' => $userId,
        ]);
    }

    /**
     * 資機材の削除（現場配置・ござ市貸出品・年次管理・システム算定連動対象は削除保護）
     *
     * @throws ValidationException
     */
    public function deleteEquipment(Equipment $equipment): bool
    {
        if (in_array((string) $equipment->code, Equipment::systemCalculationCodes(), true)) {
            throw ValidationException::withMessages([
                'equipment' => ['カラーコーン配置図と連動する標準資機材のため削除できません。'],
            ]);
        }

        if ($equipment->boothFacilityMasterEquipments()->exists()) {
            throw ValidationException::withMessages([
                'equipment' => ['この資機材はブース・設備マスターで使用中のため削除できません。先にマスターから紐づけを解除してください。'],
            ]);
        }

        if ($equipment->gozaRentalItems()->exists()) {
            throw ValidationException::withMessages([
                'equipment' => ['この資機材はござ市貸出品マスターで参照中のため削除できません。'],
            ]);
        }

        if ($equipment->editionEquipments()->exists()) {
            throw ValidationException::withMessages([
                'equipment' => ['この資機材は開催年次別の数量・在庫データに登録されているため削除できません。'],
            ]);
        }

        return $this->equipmentRepository->delete($equipment);
    }
}
