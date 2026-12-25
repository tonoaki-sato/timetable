<?php

namespace App\Repositories\Eloquent;

use App\Enums\RentalOrderStatus;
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
                'status' => RentalOrderStatus::Draft->value,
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
    public function getMaxLineDisplayOrder(RentalOrder $order, ?string $lineType = null): int
    {
        $query = $order->lines();
        if ($lineType !== null) {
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
}
