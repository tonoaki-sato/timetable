<?php

namespace App\Repositories\Eloquent;

use App\Enums\Goza\GozaExtinguisherStatus;
use App\Enums\LayoutItemType;
use App\Models\GozaExtinguisherAllocation;
use App\Models\LayoutItem;
use App\Models\LayoutMap;
use App\Models\Timetable;
use App\Repositories\Contracts\GozaExtinguisherRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Override;

class GozaExtinguisherRepository implements GozaExtinguisherRepositoryInterface
{
    #[Override]
    public function getForTimetable(Timetable $timetable): Collection
    {
        return GozaExtinguisherAllocation::query()
            ->where('timetable_id', $timetable->id)
            ->with([
                'layoutItems' => function ($query): void {
                    $query->with(['area', 'vendor', 'gozaApplication.lines'])->orderBy('code');
                },
            ])
            ->orderBy('extinguisher_code')
            ->orderBy('id')
            ->get();
    }

    #[Override]
    public function getBoothItemsForTimetable(Timetable $timetable): Collection
    {
        $mapIds = LayoutMap::query()
            ->where('timetable_id', $timetable->id)
            ->pluck('id');

        if ($mapIds->isEmpty()) {
            return new Collection;
        }

        return LayoutItem::query()
            ->whereIn('layout_map_id', $mapIds)
            ->where('item_type', LayoutItemType::Booth->value)
            ->with([
                'area',
                'vendor.relations',
                'vendor.inverseRelations',
                'gozaApplication.equipments.rentalItem.equipment',
                'gozaApplication.lines',
                'extinguisherAllocation',
            ])
            ->orderBy('code')
            ->orderBy('id')
            ->get();
    }

    #[Override]
    public function replaceAllocationsForTimetable(Timetable $timetable, array $planItems): Collection
    {
        return DB::transaction(function () use ($timetable, $planItems): Collection {
            $mapIds = LayoutMap::query()
                ->where('timetable_id', $timetable->id)
                ->pluck('id');

            if ($mapIds->isNotEmpty()) {
                LayoutItem::query()
                    ->whereIn('layout_map_id', $mapIds)
                    ->whereNotNull('extinguisher_allocation_id')
                    ->update(['extinguisher_allocation_id' => null]);
            }

            GozaExtinguisherAllocation::query()
                ->where('timetable_id', $timetable->id)
                ->delete();

            foreach ($planItems as $plan) {
                $allocation = GozaExtinguisherAllocation::create([
                    'timetable_id' => $timetable->id,
                    'extinguisher_code' => $plan['extinguisher_code'],
                    'allocation_type' => $plan['allocation_type'],
                    'distribution_status' => GozaExtinguisherStatus::Planned->value,
                    'notes' => $plan['notes'] ?? null,
                ]);

                if (! empty($plan['layout_item_ids'])) {
                    LayoutItem::query()
                        ->whereIn('id', $plan['layout_item_ids'])
                        ->update(['extinguisher_allocation_id' => $allocation->id]);
                }
            }

            return $this->getForTimetable($timetable);
        });
    }

    #[Override]
    public function createAllocationWithItems(
        Timetable $timetable,
        string $extinguisherCode,
        string $allocationType,
        array $layoutItemIds,
        ?string $notes = null,
    ): GozaExtinguisherAllocation {
        return DB::transaction(function () use ($timetable, $extinguisherCode, $allocationType, $layoutItemIds, $notes): GozaExtinguisherAllocation {
            $allocation = GozaExtinguisherAllocation::create([
                'timetable_id' => $timetable->id,
                'extinguisher_code' => $extinguisherCode,
                'allocation_type' => $allocationType,
                'distribution_status' => GozaExtinguisherStatus::Planned->value,
                'notes' => $notes,
            ]);

            if ($layoutItemIds !== []) {
                LayoutItem::query()
                    ->whereIn('id', $layoutItemIds)
                    ->update(['extinguisher_allocation_id' => $allocation->id]);
            }

            return $allocation->fresh(['layoutItems.area', 'layoutItems.vendor']);
        });
    }

    #[Override]
    public function updateAllocation(GozaExtinguisherAllocation $allocation, array $data): GozaExtinguisherAllocation
    {
        $allocation->update($data);

        return $allocation->fresh(['layoutItems.area', 'layoutItems.vendor']);
    }

    #[Override]
    public function deleteAllocation(GozaExtinguisherAllocation $allocation): void
    {
        DB::transaction(function () use ($allocation): void {
            LayoutItem::query()
                ->where('extinguisher_allocation_id', $allocation->id)
                ->update(['extinguisher_allocation_id' => null]);

            $allocation->delete();
        });
    }

    #[Override]
    public function attachLayoutItems(GozaExtinguisherAllocation $allocation, array $layoutItemIds): void
    {
        if ($layoutItemIds === []) {
            return;
        }

        LayoutItem::query()
            ->whereIn('id', $layoutItemIds)
            ->update(['extinguisher_allocation_id' => $allocation->id]);
    }

    #[Override]
    public function renumberForTimetable(Timetable $timetable): void
    {
        DB::transaction(function () use ($timetable): void {
            $allocations = GozaExtinguisherAllocation::query()
                ->where('timetable_id', $timetable->id)
                ->with(['layoutItems' => fn ($q) => $q->orderBy('code')])
                ->get()
                ->sortBy(function (GozaExtinguisherAllocation $allocation): string {
                    $firstCode = $allocation->layoutItems->first()?->code ?? 'ZZZZ';

                    return sprintf('%s-%08d', $firstCode, $allocation->id);
                })
                ->values();

            if ($allocations->isEmpty()) {
                return;
            }

            // unique(timetable_id, extinguisher_code) 衝突防止のため2パスで更新
            foreach ($allocations as $allocation) {
                $allocation->update([
                    'extinguisher_code' => 'TMP-'.$allocation->id,
                ]);
            }

            foreach ($allocations as $index => $allocation) {
                $allocation->update([
                    'extinguisher_code' => sprintf('EX-%02d', $index + 1),
                ]);
            }
        });
    }
}
