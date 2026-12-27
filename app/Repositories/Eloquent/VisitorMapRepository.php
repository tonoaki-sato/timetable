<?php

namespace App\Repositories\Eloquent;

use App\Models\VisitorMap;
use App\Models\VisitorMapCategory;
use App\Models\VisitorMapFacility;
use App\Models\VisitorMapSpot;
use App\Repositories\Contracts\VisitorMapRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Override;

class VisitorMapRepository implements VisitorMapRepositoryInterface
{
    #[Override]
    public function getFilteredWithCounts(?int $festivalEditionId = null, ?string $status = null): Collection
    {
        $query = VisitorMap::query()
            ->with(['festivalEdition', 'creator'])
            ->withCount(['spots'])
            ->orderByDesc('updated_at')
            ->orderByDesc('id');

        if ($festivalEditionId !== null) {
            $query->where('festival_edition_id', $festivalEditionId);
        }

        if ($status !== null && $status !== '') {
            $query->where('status', $status);
        }

        return $query->get();
    }

    #[Override]
    public function findById(int $id): ?VisitorMap
    {
        return VisitorMap::find($id);
    }

    #[Override]
    public function loadEditorAggregate(VisitorMap $visitorMap): VisitorMap
    {
        return $visitorMap->load([
            'festivalEdition',
            'categories' => fn ($q) => $q->orderBy('display_order')->orderBy('id'),
            'spots' => fn ($q) => $q->with(['category', 'boothFacilityMaster', 'siteMapPlacement'])->orderBy('pin_number')->orderBy('display_order')->orderBy('id'),
            'facilities' => fn ($q) => $q->with(['boothFacilityMaster', 'siteMapPlacement'])->orderBy('id'),
        ]);
    }

    #[Override]
    public function createMap(array $attributes): VisitorMap
    {
        return VisitorMap::create($attributes);
    }

    #[Override]
    public function updateMap(VisitorMap $visitorMap, array $attributes): VisitorMap
    {
        $visitorMap->update($attributes);

        return $visitorMap->refresh();
    }

    #[Override]
    public function deleteMap(VisitorMap $visitorMap): void
    {
        $visitorMap->delete();
    }

    #[Override]
    public function createCategory(VisitorMap $visitorMap, array $attributes): VisitorMapCategory
    {
        $attributes['visitor_map_id'] = $visitorMap->id;

        return VisitorMapCategory::create($attributes);
    }

    #[Override]
    public function updateCategory(VisitorMapCategory $category, array $attributes): VisitorMapCategory
    {
        $category->update($attributes);

        return $category->refresh();
    }

    #[Override]
    public function deleteCategory(VisitorMapCategory $category): void
    {
        $category->delete();
    }

    #[Override]
    public function createSpot(VisitorMap $visitorMap, array $attributes): VisitorMapSpot
    {
        $attributes['visitor_map_id'] = $visitorMap->id;

        return VisitorMapSpot::create($attributes);
    }

    #[Override]
    public function updateSpot(VisitorMapSpot $spot, array $attributes): VisitorMapSpot
    {
        $spot->update($attributes);

        return $spot->refresh();
    }

    #[Override]
    public function deleteSpot(VisitorMapSpot $spot): void
    {
        $spot->delete();
    }

    #[Override]
    public function swapSpotPositions(VisitorMapSpot $first, VisitorMapSpot $second): void
    {
        DB::transaction(function () use ($first, $second): void {
            $firstSection = $first->map_section;
            $firstPinX = $first->pin_x;
            $firstPinY = $first->pin_y;
            $firstLabelX = $first->label_x;
            $firstLabelY = $first->label_y;

            $first->update([
                'map_section' => $second->map_section,
                'pin_x' => $second->pin_x,
                'pin_y' => $second->pin_y,
                'label_x' => $second->label_x,
                'label_y' => $second->label_y,
            ]);

            $second->update([
                'map_section' => $firstSection,
                'pin_x' => $firstPinX,
                'pin_y' => $firstPinY,
                'label_x' => $firstLabelX,
                'label_y' => $firstLabelY,
            ]);
        });
    }

    #[Override]
    public function applySpotNumbers(VisitorMap $visitorMap, array $assignments): void
    {
        if ($assignments === []) {
            return;
        }

        DB::transaction(function () use ($visitorMap, $assignments): void {
            $ids = array_values(array_unique(array_map(
                static fn (array $entry): int => (int) $entry['id'],
                $assignments
            )));
            $spots = $visitorMap->spots()->whereIn('id', $ids)->get()->keyBy('id');

            foreach ($assignments as $entry) {
                $spot = $spots->get((int) $entry['id']);
                if (! $spot instanceof VisitorMapSpot) {
                    continue;
                }

                $newPin = (int) $entry['pin_number'];
                $newOrder = (int) $entry['display_order'];

                if ((int) $spot->pin_number !== $newPin || (int) $spot->display_order !== $newOrder) {
                    $spot->update([
                        'pin_number' => $newPin,
                        'display_order' => $newOrder,
                    ]);
                }
            }
        });
    }

    #[Override]
    public function getNextPinNumber(VisitorMap $visitorMap): int
    {
        $max = $visitorMap->spots()->max('pin_number');

        return is_numeric($max) ? ((int) $max + 1) : 1;
    }

    #[Override]
    public function createFacility(VisitorMap $visitorMap, array $attributes): VisitorMapFacility
    {
        $attributes['visitor_map_id'] = $visitorMap->id;

        return VisitorMapFacility::create($attributes);
    }

    #[Override]
    public function updateFacility(VisitorMapFacility $facility, array $attributes): VisitorMapFacility
    {
        $facility->update($attributes);

        return $facility->refresh();
    }

    #[Override]
    public function deleteFacility(VisitorMapFacility $facility): void
    {
        $facility->delete();
    }

    #[Override]
    public function isAssetPathUsed(string $relativePath, ?int $ignoreMapId = null): bool
    {
        $query = VisitorMap::query()->where(function ($q) use ($relativePath): void {
            $q->where('custom_base_map_path', $relativePath)
                ->orWhere('custom_south_base_map_path', $relativePath)
                ->orWhere('north_emblem_path', $relativePath)
                ->orWhere('south_emblem_path', $relativePath);
        });

        if ($ignoreMapId !== null) {
            $query->where('id', '!=', $ignoreMapId);
        }

        return $query->exists();
    }
}
