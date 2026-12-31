<?php

namespace App\Repositories\Eloquent;

use App\Enums\RentalLineType;
use App\Models\FestivalEdition;
use App\Models\RentalOrder;
use App\Models\RentalOrderLine;
use App\Repositories\Contracts\RentalOrderRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Override;

class RentalOrderRepository implements RentalOrderRepositoryInterface
{
    #[Override]
    public function findByEdition(FestivalEdition $edition): ?RentalOrder
    {
        return RentalOrder::query()
            ->where('festival_edition_id', $edition->id)
            ->with([
                'updater',
                'lines' => fn ($q) => $q->ordered(),
                'lines.equipment.latestRentalPrice',
                'lines.equipment.rentalPrices' => fn ($q) => $q->with('creator')->latestFirst()->limit(20),
            ])
            ->first();
    }

    #[Override]
    public function firstOrCreateForEdition(FestivalEdition $edition, ?int $userId = null): RentalOrder
    {
        $order = RentalOrder::query()->firstOrCreate(
            ['festival_edition_id' => $edition->id],
            [
                'vendor_name' => (string) config('festival.default_rental_vendor', ''),
                'tax_rate' => 10.0,
                'updated_by' => $userId,
            ]
        );

        return $order->load([
            'updater',
            'lines' => fn ($q) => $q->ordered(),
            'lines.equipment.latestRentalPrice',
            'lines.equipment.rentalPrices' => fn ($q) => $q->with('creator')->latestFirst()->limit(20),
        ]);
    }

    #[Override]
    public function updateOrder(RentalOrder $order, array $attributes): bool
    {
        return $order->update($attributes);
    }

    #[Override]
    public function getCloneSourceEditions(int $excludeEditionId): Collection
    {
        return FestivalEdition::query()
            ->where('id', '!=', $excludeEditionId)
            ->whereHas('rentalOrder.lines')
            ->orderedDesc()
            ->get();
    }

    #[Override]
    public function getMaxLineDisplayOrder(RentalOrder $order, array|string|null $lineType = null): int
    {
        $query = $order->lines();
        if (is_array($lineType)) {
            $query->whereIn('line_type', $lineType);
        } elseif ($lineType !== null) {
            $query->where('line_type', $lineType);
        }

        return (int) ($query->max('display_order') ?? 0);
    }

    #[Override]
    public function createLine(RentalOrder $order, array $attributes): RentalOrderLine
    {
        return $order->lines()->create($attributes);
    }

    #[Override]
    public function updateLine(RentalOrderLine $line, array $attributes): bool
    {
        return $line->update($attributes);
    }

    #[Override]
    public function deleteLine(RentalOrderLine $line): bool
    {
        return (bool) $line->delete();
    }

    #[Override]
    public function reorderLines(RentalOrder $order, array $orderedLineIds, string $group): int
    {
        $query = $order->lines()->reorder()->ordered();
        if ($group === 'equipment') {
            $query->where('line_type', RentalLineType::Equipment->value);
        } else {
            $query->whereIn('line_type', [
                RentalLineType::Expense->value,
                RentalLineType::Overhead->value,
                RentalLineType::Discount->value,
            ]);
        }

        $targetLines = $query->get()->keyBy('id');
        $displayOrder = 0;
        $updated = 0;
        $handledIds = [];

        foreach ($orderedLineIds as $rawId) {
            $lineId = (int) $rawId;
            /** @var RentalOrderLine|null $line */
            $line = $targetLines->get($lineId);
            if ($line === null || isset($handledIds[$lineId])) {
                continue;
            }

            $displayOrder += 10;
            $handledIds[$lineId] = true;
            if ((int) $line->display_order !== $displayOrder) {
                $line->update(['display_order' => $displayOrder]);
                $updated++;
            }
        }

        foreach ($targetLines as $lineId => $line) {
            if (isset($handledIds[$lineId])) {
                continue;
            }

            $displayOrder += 10;
            if ((int) $line->display_order !== $displayOrder) {
                $line->update(['display_order' => $displayOrder]);
                $updated++;
            }
        }

        return $updated;
    }
}
