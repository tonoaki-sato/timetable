<?php

namespace App\Repositories\Eloquent;

use App\Models\EditionLane;
use App\Models\FestivalEdition;
use App\Repositories\Contracts\EditionLaneRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Override;

class EditionLaneRepository implements EditionLaneRepositoryInterface
{
    #[Override]
    public function getForEdition(FestivalEdition $edition): Collection
    {
        return EditionLane::query()
            ->select('edition_lanes.*')
            ->join('lanes', 'lanes.id', '=', 'edition_lanes.lane_id')
            ->where('edition_lanes.festival_edition_id', $edition->id)
            ->with([
                'festivalEdition',
                'lane.parentLane',
                'lane.childLanes',
                'leadStaff',
                'fixedStaff',
            ])
            ->orderBy('lanes.display_order', 'asc')
            ->orderBy('lanes.id', 'asc')
            ->get();
    }

    #[Override]
    public function getForEditionWithDetails(FestivalEdition $edition): Collection
    {
        return EditionLane::query()
            ->select('edition_lanes.*')
            ->join('lanes', 'lanes.id', '=', 'edition_lanes.lane_id')
            ->where('edition_lanes.festival_edition_id', $edition->id)
            ->with([
                'festivalEdition',
                'lane.parentLane',
                'lane.childLanes',
                'lane.taskGroups' => function ($query): void {
                    $query->withCount('tasks')->ordered();
                },
                'leadStaff',
                'fixedStaff',
            ])
            ->orderBy('lanes.display_order', 'asc')
            ->orderBy('lanes.id', 'asc')
            ->get();
    }

    #[Override]
    public function getForEditionPrint(FestivalEdition $edition): Collection
    {
        return $this->getForEdition($edition);
    }

    #[Override]
    public function findForEditionById(FestivalEdition $edition, int $editionLaneId): ?EditionLane
    {
        return EditionLane::query()
            ->where('festival_edition_id', $edition->id)
            ->where('id', $editionLaneId)
            ->with(['lane.parentLane', 'lane.childLanes', 'leadStaff', 'fixedStaff'])
            ->first();
    }

    #[Override]
    public function findForEditionByLaneId(FestivalEdition $edition, int $laneId): ?EditionLane
    {
        return EditionLane::query()
            ->where('festival_edition_id', $edition->id)
            ->where('lane_id', $laneId)
            ->with(['lane.parentLane', 'lane.childLanes', 'leadStaff', 'fixedStaff'])
            ->first();
    }

    #[Override]
    public function create(FestivalEdition $edition, array $attributes): EditionLane
    {
        $attributes['festival_edition_id'] = $edition->id;

        return EditionLane::create($attributes);
    }

    #[Override]
    public function update(EditionLane $editionLane, array $attributes): bool
    {
        return $editionLane->update($attributes);
    }

    #[Override]
    public function delete(EditionLane $editionLane): bool
    {
        $editionLane->fixedStaff()->detach();

        return (bool) $editionLane->delete();
    }

    #[Override]
    public function syncFixedStaff(EditionLane $editionLane, array $staffIds): void
    {
        $editionLane->fixedStaff()->sync($staffIds);
    }

    #[Override]
    public function syncFixedStaffWithoutDetaching(EditionLane $editionLane, array $staffIds): void
    {
        $editionLane->fixedStaff()->syncWithoutDetaching($staffIds);
    }

    #[Override]
    public function detachFixedStaff(EditionLane $editionLane, int $staffId): void
    {
        $editionLane->fixedStaff()->detach($staffId);
    }
}
