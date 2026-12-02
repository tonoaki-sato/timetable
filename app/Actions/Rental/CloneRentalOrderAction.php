<?php

namespace App\Actions\Rental;

use App\Enums\RentalOrderStatus;
use App\Models\FestivalEdition;
use App\Models\RentalOrderLine;
use App\Repositories\Contracts\RentalOrderRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CloneRentalOrderAction
{
    public function __construct(
        protected RentalOrderRepositoryInterface $rentalOrderRepository,
    ) {}

    /**
     * 過去回次のレンタル数量・料金プランを対象回次へコピー
     *
     * @param  'current_master'|'keep_source'  $priceMode
     * @return array{equipment_count: int, expense_count: int}
     *
     * @throws ValidationException
     */
    public function execute(
        FestivalEdition $targetEdition,
        FestivalEdition $sourceEdition,
        string $priceMode = 'current_master',
        bool $includeExpenses = true,
        bool $overwrite = false,
        ?int $userId = null,
    ): array {
        if ($targetEdition->id === $sourceEdition->id) {
            throw ValidationException::withMessages([
                'source_edition_id' => ['コピー元とコピー先に同じ開催回次は指定できません。'],
            ]);
        }

        $sourceOrder = $this->rentalOrderRepository->findByEdition($sourceEdition);
        if ($sourceOrder === null || $sourceOrder->lines->isEmpty()) {
            throw ValidationException::withMessages([
                'source_edition_id' => ['指定した過去回次にはコピー可能なレンタル明細がありません。'],
            ]);
        }

        return DB::transaction(function () use (
            $targetEdition,
            $sourceOrder,
            $priceMode,
            $includeExpenses,
            $overwrite,
            $userId
        ): array {
            $targetOrder = $this->rentalOrderRepository->firstOrCreateForEdition($targetEdition, $userId);

            if ($targetOrder->lines->isNotEmpty() && ! $overwrite) {
                throw ValidationException::withMessages([
                    'overwrite' => ['対象回次には既に明細が存在します。上書きコピーする場合はチェックを入れて実行してください。'],
                ]);
            }

            $targetOrder->lines()->delete();

            $this->rentalOrderRepository->updateOrder($targetOrder, [
                'vendor_name' => $sourceOrder->vendor_name,
                'status' => RentalOrderStatus::Draft->value,
                'tax_rate' => $sourceOrder->tax_rate,
                'notes' => $sourceOrder->notes,
                'updated_by' => $userId,
            ]);

            $equipmentCount = 0;
            $expenseCount = 0;

            /** @var RentalOrderLine $srcLine */
            foreach ($sourceOrder->lines as $srcLine) {
                if ($srcLine->isEquipment()) {
                    $appliedPrice = $priceMode === 'current_master'
                        ? (int) ($srcLine->equipment?->latestRentalPrice?->unit_price ?? $srcLine->unit_price)
                        : (int) $srcLine->unit_price;

                    $this->rentalOrderRepository->createLine($targetOrder, [
                        'line_type' => $srcLine->line_type,
                        'equipment_id' => $srcLine->equipment_id,
                        'name' => $srcLine->name,
                        'unit' => $srcLine->unit,
                        'quantity' => (int) $srcLine->quantity,
                        // ござ市分は新回次の申込確定後に同期するため0で初期化
                        'goza_quantity' => 0,
                        'unit_price' => max(0, $appliedPrice),
                        'notes' => $srcLine->notes,
                        'display_order' => $srcLine->display_order,
                    ]);
                    $equipmentCount++;
                } elseif ($includeExpenses) {
                    $this->rentalOrderRepository->createLine($targetOrder, [
                        'line_type' => $srcLine->line_type,
                        'equipment_id' => null,
                        'name' => $srcLine->name,
                        'unit' => $srcLine->unit,
                        'quantity' => (int) $srcLine->quantity,
                        'goza_quantity' => 0,
                        'unit_price' => (int) $srcLine->unit_price,
                        'notes' => $srcLine->notes,
                        'display_order' => $srcLine->display_order,
                    ]);
                    $expenseCount++;
                }
            }

            return [
                'equipment_count' => $equipmentCount,
                'expense_count' => $expenseCount,
            ];
        });
    }
}
