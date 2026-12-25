<?php

namespace App\Repositories\Eloquent;

use App\DTOs\EquipmentFilterDTO;
use App\Models\Equipment;
use App\Repositories\Contracts\EquipmentRepositoryInterface;
use App\Support\TableQueryOptions;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Override;

class EquipmentRepository implements EquipmentRepositoryInterface
{
    #[Override]
    public function getPaginated(EquipmentFilterDTO $filter, int $perPage = EquipmentFilterDTO::PER_PAGE): LengthAwarePaginator
    {
        $query = Equipment::query()
            ->with([
                'storageLocation.type',
                'ownerStaff',
                'latestRentalPrice',
                'rentalPrices' => fn ($q) => $q->with('creator')->latestFirst()->limit(20),
            ])
            ->when($filter->type, fn ($q) => $q->where('equipments.type', $filter->type))
            ->when($filter->keyword, fn ($q) => $q->where(function ($sub) use ($filter): void {
                $sub->where('equipments.name', 'like', "%{$filter->keyword}%")
                    ->orWhere('equipments.specification', 'like', "%{$filter->keyword}%")
                    ->orWhere('equipments.description', 'like', "%{$filter->keyword}%")
                    ->orWhereHas('storageLocation', fn ($locQ) => $locQ->where('name', 'like', "%{$filter->keyword}%"))
                    ->orWhereHas('ownerStaff', fn ($staffQ) => $staffQ->where('name', 'like', "%{$filter->keyword}%"));
            }));

        $resolvedSort = TableQueryOptions::resolveSort(
            $filter->sort,
            $filter->direction,
            EquipmentFilterDTO::ALLOWED_SORT_COLUMNS,
            'type',
            'asc',
        );

        if ($resolvedSort['sort'] === 'type') {
            $query->orderBy('equipments.type', $resolvedSort['direction'])
                ->orderBy('equipments.name', 'asc')
                ->orderBy('equipments.id', 'asc');
        } elseif ($resolvedSort['sort'] === 'specification') {
            $query->orderByRaw("CASE WHEN equipments.specification IS NULL OR equipments.specification = '' THEN 1 ELSE 0 END ASC")
                ->orderBy('equipments.specification', $resolvedSort['direction'])
                ->orderBy('equipments.name', 'asc')
                ->orderBy('equipments.id', 'asc');
        } elseif ($resolvedSort['sort'] === 'storage_location_id') {
            $query->leftJoin('locations as storage_loc', 'equipments.storage_location_id', '=', 'storage_loc.id')
                ->select('equipments.*')
                ->orderByRaw('CASE WHEN storage_loc.name IS NULL THEN 1 ELSE 0 END ASC')
                ->orderBy('storage_loc.name', $resolvedSort['direction'])
                ->orderBy('equipments.id', 'asc');
        } elseif ($resolvedSort['sort'] === 'owner_staff_id') {
            $query->leftJoin('staff as owner_st', 'equipments.owner_staff_id', '=', 'owner_st.id')
                ->select('equipments.*')
                ->orderByRaw('CASE WHEN owner_st.name IS NULL THEN 1 ELSE 0 END ASC')
                ->orderBy('owner_st.name', $resolvedSort['direction'])
                ->orderBy('equipments.id', 'asc');
        } else {
            $query->orderBy('equipments.'.$resolvedSort['sort'], $resolvedSort['direction'])
                ->orderBy('equipments.id', 'asc');
        }

        return $query->paginate($perPage)->withQueryString();
    }

    #[Override]
    public function getCountsByType(): array
    {
        $counts = Equipment::query()
            ->selectRaw('type, COUNT(*) as aggregate_count')
            ->groupBy('type')
            ->pluck('aggregate_count', 'type');

        return [
            'total' => (int) $counts->sum(),
            'committee' => (int) ($counts['committee'] ?? 0),
            'rental' => (int) ($counts['rental'] ?? 0),
            'personal' => (int) ($counts['personal'] ?? 0),
        ];
    }

    #[Override]
    public function getTotalCount(): int
    {
        return Equipment::count();
    }

    #[Override]
    public function getAllOrdered(): Collection
    {
        return Equipment::with(['storageLocation', 'ownerStaff', 'latestRentalPrice'])->ordered()->get();
    }

    #[Override]
    public function getRentalOrdered(): Collection
    {
        return Equipment::rental()
            ->with([
                'latestRentalPrice',
                'rentalPrices' => fn ($q) => $q->with('creator')->latestFirst()->limit(20),
            ])
            ->ordered()
            ->get();
    }

    #[Override]
    public function searchQuick(string $keyword, int $limit = 5): Collection
    {
        return Equipment::query()
            ->with(['storageLocation', 'ownerStaff'])
            ->where(function ($q) use ($keyword): void {
                $q->where('name', 'like', "%{$keyword}%")
                    ->orWhere('specification', 'like', "%{$keyword}%")
                    ->orWhere('description', 'like', "%{$keyword}%")
                    ->orWhereHas('storageLocation', fn ($locQ) => $locQ->where('name', 'like', "%{$keyword}%"))
                    ->orWhereHas('ownerStaff', fn ($staffQ) => $staffQ->where('name', 'like', "%{$keyword}%"));
            })
            ->ordered()
            ->limit($limit)
            ->get();
    }

    #[Override]
    public function findByIdWithLatestRentalPrice(int $id): ?Equipment
    {
        return Equipment::with('latestRentalPrice')->find($id);
    }

    #[Override]
    public function create(array $attributes): Equipment
    {
        return Equipment::create($attributes);
    }

    #[Override]
    public function update(Equipment $equipment, array $attributes): bool
    {
        return $equipment->update($attributes);
    }

    #[Override]
    public function delete(Equipment $equipment): bool
    {
        return (bool) $equipment->delete();
    }
}
