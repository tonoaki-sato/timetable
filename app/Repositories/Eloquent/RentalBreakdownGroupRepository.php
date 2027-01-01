<?php

namespace App\Repositories\Eloquent;

use App\Models\RentalBreakdownGroup;
use App\Repositories\Contracts\RentalBreakdownGroupRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Override;

class RentalBreakdownGroupRepository implements RentalBreakdownGroupRepositoryInterface
{
    #[Override]
    public function getForEdition(int $festivalEditionId): Collection
    {
        return RentalBreakdownGroup::query()
            ->where('festival_edition_id', $festivalEditionId)
            ->with([
                'boothFacilityMasters' => static function ($query): void {
                    $query->with(['area', 'vendor', 'equipments.equipment']);
                },
            ])
            ->ordered()
            ->get();
    }

    #[Override]
    public function getAssignedMasterGroupMap(int $festivalEditionId, ?int $excludeGroupId = null): array
    {
        $query = DB::table('rental_breakdown_group_masters as rbgm')
            ->join('rental_breakdown_groups as rbg', 'rbg.id', '=', 'rbgm.rental_breakdown_group_id')
            ->where('rbg.festival_edition_id', $festivalEditionId)
            ->select([
                'rbgm.booth_facility_master_id',
                'rbg.id as group_id',
                'rbg.sub_label',
                'rbg.name',
            ]);

        if ($excludeGroupId !== null) {
            $query->where('rbg.id', '!=', $excludeGroupId);
        }

        $map = [];
        foreach ($query->get() as $row) {
            $sub = trim((string) ($row->sub_label ?? ''));
            $name = trim((string) ($row->name ?? ''));
            $label = $sub !== '' ? "{$sub} / {$name}" : $name;

            $map[(int) $row->booth_facility_master_id] = [
                'group_id' => (int) $row->group_id,
                'label' => $label,
            ];
        }

        return $map;
    }

    #[Override]
    public function existsAutoGozaGroup(int $festivalEditionId, ?int $excludeGroupId = null): bool
    {
        $query = RentalBreakdownGroup::query()
            ->where('festival_edition_id', $festivalEditionId)
            ->where('auto_include_goza', true);

        if ($excludeGroupId !== null) {
            $query->where('id', '!=', $excludeGroupId);
        }

        return $query->exists();
    }

    #[Override]
    public function create(array $attributes): RentalBreakdownGroup
    {
        return RentalBreakdownGroup::create($attributes);
    }

    #[Override]
    public function update(RentalBreakdownGroup $group, array $attributes): bool
    {
        return $group->update($attributes);
    }

    #[Override]
    public function delete(RentalBreakdownGroup $group): bool
    {
        return (bool) $group->delete();
    }

    #[Override]
    public function getMaxDisplayOrder(int $festivalEditionId): int
    {
        return (int) (RentalBreakdownGroup::query()
            ->where('festival_edition_id', $festivalEditionId)
            ->max('display_order') ?? 0);
    }

    #[Override]
    public function reorder(int $festivalEditionId, array $orderedGroupIds): int
    {
        $validIds = RentalBreakdownGroup::query()
            ->where('festival_edition_id', $festivalEditionId)
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        $validLookup = array_flip($validIds);
        $updated = 0;
        $order = 10;

        foreach ($orderedGroupIds as $rawId) {
            $groupId = (int) $rawId;
            if (! isset($validLookup[$groupId])) {
                continue;
            }

            RentalBreakdownGroup::query()
                ->where('id', $groupId)
                ->where('festival_edition_id', $festivalEditionId)
                ->update(['display_order' => $order]);

            $order += 10;
            $updated++;
        }

        return $updated;
    }

    #[Override]
    public function syncMasters(RentalBreakdownGroup $group, array $items): void
    {
        $syncData = [];
        $order = 10;

        foreach ($items as $item) {
            $masterId = (int) $item['booth_facility_master_id'];
            if (isset($syncData[$masterId])) {
                continue;
            }

            $syncData[$masterId] = [
                'display_order' => $order,
                'is_visible' => (bool) $item['is_visible'],
                'custom_header_top' => $item['custom_header_top'],
                'custom_header_bottom' => $item['custom_header_bottom'],
            ];
            $order += 10;
        }

        $group->boothFacilityMasters()->sync($syncData);
    }
}
