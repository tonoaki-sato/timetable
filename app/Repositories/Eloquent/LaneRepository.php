<?php

namespace App\Repositories\Eloquent;

use App\Models\FestivalEdition;
use App\Models\Lane;
use App\Repositories\Contracts\LaneRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Override;

class LaneRepository implements LaneRepositoryInterface
{
    /**
     * 一覧・モーダル表示用の標準リレーション
     *
     * @var array<int|string, mixed>
     */
    private const array DETAIL_RELATIONS = [
        'parentLane',
        'childLanes',
        'editionLanes.festivalEdition',
    ];

    #[Override]
    public function getAllWithDetails(): Collection
    {
        return Lane::query()
            ->with([
                'parentLane',
                'childLanes',
                'editionLanes.festivalEdition',
                'taskGroups' => function ($query): void {
                    $query->withCount('tasks')->ordered();
                },
            ])
            ->withCount(['childLanes', 'editionLanes', 'taskGroups', 'tasks'])
            ->ordered()
            ->get();
    }

    #[Override]
    public function getActiveOrdered(): Collection
    {
        return Lane::active()->ordered()->get();
    }

    #[Override]
    public function getActiveOrderedWithParent(): Collection
    {
        return Lane::active()->with('parentLane')->ordered()->get();
    }

    #[Override]
    public function findByIdsWithParent(array $ids): Collection
    {
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if ($cleanIds === []) {
            return new Collection;
        }

        return Lane::query()
            ->with('parentLane')
            ->whereIn('id', $cleanIds)
            ->ordered()
            ->get();
    }

    #[Override]
    public function getParentCandidates(?int $excludeLaneId = null): Collection
    {
        return Lane::parentCandidates($excludeLaneId)->get();
    }

    #[Override]
    public function getAvailableForEdition(FestivalEdition $edition): Collection
    {
        return Lane::active()
            ->with('parentLane')
            ->whereDoesntHave('editionLanes', function ($query) use ($edition): void {
                $query->where('festival_edition_id', $edition->id);
            })
            ->ordered()
            ->get();
    }

    #[Override]
    public function findById(int $id): ?Lane
    {
        return Lane::find($id);
    }

    #[Override]
    public function findByNameOrCleanName(string $name, string $cleanName): ?Lane
    {
        return Lane::query()
            ->where(function ($query) use ($name, $cleanName): void {
                $query->where('name', $name)->orWhere('name', $cleanName);
            })
            ->first();
    }

    #[Override]
    public function getMaxDisplayOrder(): int
    {
        return (int) (Lane::max('display_order') ?? 0);
    }

    #[Override]
    public function create(array $attributes): Lane
    {
        $lane = Lane::create($attributes);

        return $this->refreshWithDetails($lane);
    }

    #[Override]
    public function update(Lane $lane, array $attributes): Lane
    {
        $lane->update($attributes);

        return $this->refreshWithDetails($lane);
    }

    #[Override]
    public function delete(Lane $lane): bool
    {
        return (bool) $lane->delete();
    }

    #[Override]
    public function countEditionLanes(Lane $lane): int
    {
        return $lane->editionLanes()->count();
    }

    #[Override]
    public function countChildLanes(Lane $lane): int
    {
        return $lane->childLanes()->count();
    }

    #[Override]
    public function reorder(array $laneIds): void
    {
        $cleanIds = array_values(array_unique(array_map('intval', $laneIds)));
        if ($cleanIds === []) {
            return;
        }

        $cases = [];
        $order = 10;
        foreach ($cleanIds as $id) {
            $cases[] = "WHEN {$id} THEN {$order}";
            $order += 10;
        }
        $caseSql = 'CASE id '.implode(' ', $cases).' ELSE display_order END';

        DB::transaction(function () use ($cleanIds, $caseSql): void {
            Lane::whereIn('id', $cleanIds)->update([
                'display_order' => DB::raw($caseSql),
            ]);
        });
    }

    private function refreshWithDetails(Lane $lane): Lane
    {
        return $lane->fresh(array_merge(self::DETAIL_RELATIONS, [
            'taskGroups' => function ($query): void {
                $query->withCount('tasks')->ordered();
            },
        ]))?->loadCount(['childLanes', 'editionLanes', 'taskGroups', 'tasks']) ?? $lane;
    }
}
