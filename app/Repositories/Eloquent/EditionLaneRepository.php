<?php

namespace App\Repositories\Eloquent;

use App\Enums\AssignmentPhase;
use App\Enums\StaffMobilityType;
use App\Models\EditionLane;
use App\Models\EditionLaneStaff;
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
                'staffAssignments.staff',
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
                'staffAssignments.staff',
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
            ->with(['lane.parentLane', 'lane.childLanes', 'leadStaff', 'staffAssignments.staff'])
            ->first();
    }

    #[Override]
    public function findForEditionByLaneId(FestivalEdition $edition, int $laneId): ?EditionLane
    {
        return EditionLane::query()
            ->where('festival_edition_id', $edition->id)
            ->where('lane_id', $laneId)
            ->with(['lane.parentLane', 'lane.childLanes', 'leadStaff', 'staffAssignments.staff'])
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
        $editionLane->staffAssignments()->delete();

        return (bool) $editionLane->delete();
    }

    #[Override]
    public function syncPlannedCommonMembers(EditionLane $editionLane, array $staffIds): void
    {
        $cleanIds = array_values(array_unique(array_map('intval', array_filter($staffIds))));
        if ($editionLane->lead_staff_id !== null) {
            $leadId = (int) $editionLane->lead_staff_id;
            $cleanIds = array_values(array_filter($cleanIds, static fn (int $id): bool => $id !== $leadId));
        }

        $existing = EditionLaneStaff::query()
            ->where('edition_lane_id', $editionLane->id)
            ->where('assignment_phase', AssignmentPhase::Planned->value)
            ->whereNull('target_date')
            ->get()
            ->keyBy('staff_id');

        $toDeleteIds = $existing
            ->keys()
            ->map(static fn ($id): int => (int) $id)
            ->reject(static fn (int $id): bool => in_array($id, $cleanIds, true))
            ->values()
            ->all();

        if ($toDeleteIds !== []) {
            EditionLaneStaff::query()
                ->where('edition_lane_id', $editionLane->id)
                ->where('assignment_phase', AssignmentPhase::Planned->value)
                ->whereNull('target_date')
                ->whereIn('staff_id', $toDeleteIds)
                ->delete();
        }

        foreach ($cleanIds as $staffId) {
            if ($existing->has($staffId)) {
                continue;
            }

            EditionLaneStaff::create([
                'edition_lane_id' => $editionLane->id,
                'staff_id' => $staffId,
                'assignment_phase' => AssignmentPhase::Planned->value,
                'mobility_type' => StaffMobilityType::Flexible->value,
                'target_date' => null,
                'notes' => null,
            ]);
        }
    }

    #[Override]
    public function findStaffAssignment(int $editionLaneId, int $staffId, ?string $targetDate): ?EditionLaneStaff
    {
        $query = EditionLaneStaff::query()
            ->where('edition_lane_id', $editionLaneId)
            ->where('staff_id', $staffId);

        if ($targetDate === null || trim($targetDate) === '') {
            $query->whereNull('target_date');
        } else {
            $query->whereDate('target_date', substr(trim($targetDate), 0, 10));
        }

        return $query->first();
    }

    #[Override]
    public function createStaffAssignment(array $attributes): EditionLaneStaff
    {
        return EditionLaneStaff::create($attributes);
    }

    #[Override]
    public function updateStaffAssignment(EditionLaneStaff $assignment, array $attributes): bool
    {
        return $assignment->update($attributes);
    }

    #[Override]
    public function deleteStaffAssignment(EditionLaneStaff $assignment): bool
    {
        return (bool) $assignment->delete();
    }
}
