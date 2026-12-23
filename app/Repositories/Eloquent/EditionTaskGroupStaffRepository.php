<?php

namespace App\Repositories\Eloquent;

use App\Models\EditionTaskGroupStaff;
use App\Models\FestivalEdition;
use App\Repositories\Contracts\EditionTaskGroupStaffRepositoryInterface;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Override;

class EditionTaskGroupStaffRepository implements EditionTaskGroupStaffRepositoryInterface
{
    #[Override]
    public function getForEdition(FestivalEdition $edition, Carbon|string|null $targetDate = null): Collection
    {
        $query = EditionTaskGroupStaff::query()
            ->where('festival_edition_id', $edition->id)
            ->with([
                'taskGroup.section',
                'staff',
            ]);

        if ($targetDate !== null) {
            $query->forDate($targetDate);
        }

        return $query
            ->orderBy('task_group_id')
            ->orderByRaw("CASE WHEN role = 'lead' THEN 0 ELSE 1 END")
            ->orderBy('id')
            ->get();
    }

    #[Override]
    public function getForEditionAndStaff(int $editionId, int $staffId, Carbon|string|null $targetDate = null): Collection
    {
        $query = EditionTaskGroupStaff::query()
            ->where('festival_edition_id', $editionId)
            ->where('staff_id', $staffId)
            ->with([
                'taskGroup.section',
            ]);

        if ($targetDate !== null) {
            $query->forDate($targetDate);
        }

        return $query
            ->orderBy('task_group_id')
            ->orderBy('id')
            ->get();
    }

    #[Override]
    public function findDuplicate(int $editionId, int $taskGroupId, int $staffId, ?string $targetDate): ?EditionTaskGroupStaff
    {
        $query = EditionTaskGroupStaff::query()
            ->where('festival_edition_id', $editionId)
            ->where('task_group_id', $taskGroupId)
            ->where('staff_id', $staffId);

        if ($targetDate === null || trim($targetDate) === '') {
            $query->whereNull('target_date');
        } else {
            $query->whereDate('target_date', substr(trim($targetDate), 0, 10));
        }

        return $query->first();
    }

    #[Override]
    public function create(array $attributes): EditionTaskGroupStaff
    {
        return EditionTaskGroupStaff::create($attributes);
    }

    #[Override]
    public function update(EditionTaskGroupStaff $assignment, array $attributes): bool
    {
        return $assignment->update($attributes);
    }

    #[Override]
    public function delete(EditionTaskGroupStaff $assignment): bool
    {
        return (bool) $assignment->delete();
    }
}
