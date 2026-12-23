<?php

namespace App\Repositories\Eloquent;

use App\Enums\SectionStaffRole;
use App\Models\EditionSection;
use App\Models\EditionSectionStaff;
use App\Models\FestivalEdition;
use App\Repositories\Contracts\EditionSectionRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Override;

class EditionSectionRepository implements EditionSectionRepositoryInterface
{
    #[Override]
    public function getForEdition(FestivalEdition $edition): Collection
    {
        return EditionSection::query()
            ->select('edition_sections.*')
            ->join('sections', 'sections.id', '=', 'edition_sections.section_id')
            ->where('edition_sections.festival_edition_id', $edition->id)
            ->with([
                'festivalEdition',
                'section.parentSection',
                'section.childSections',
                'section.taskGroups' => static function ($query): void {
                    $query->withCount('tasks')->ordered();
                },
                'staffAssignments.staff',
            ])
            ->orderBy('sections.display_order', 'asc')
            ->orderBy('sections.id', 'asc')
            ->get();
    }

    #[Override]
    public function getForEditionWithDetails(FestivalEdition $edition): Collection
    {
        return $this->getForEdition($edition);
    }

    #[Override]
    public function getForEditionPrint(FestivalEdition $edition): Collection
    {
        return $this->getForEdition($edition);
    }

    #[Override]
    public function findForEditionById(FestivalEdition $edition, int $editionSectionId): ?EditionSection
    {
        return EditionSection::query()
            ->where('festival_edition_id', $edition->id)
            ->where('id', $editionSectionId)
            ->with(['section.parentSection', 'section.childSections', 'staffAssignments.staff'])
            ->first();
    }

    #[Override]
    public function findForEditionBySectionId(FestivalEdition $edition, int $sectionId): ?EditionSection
    {
        return EditionSection::query()
            ->where('festival_edition_id', $edition->id)
            ->where('section_id', $sectionId)
            ->with(['section.parentSection', 'section.childSections', 'staffAssignments.staff'])
            ->first();
    }

    #[Override]
    public function create(FestivalEdition $edition, array $attributes): EditionSection
    {
        $attributes['festival_edition_id'] = $edition->id;

        return EditionSection::create($attributes);
    }

    #[Override]
    public function update(EditionSection $editionSection, array $attributes): bool
    {
        return $editionSection->update($attributes);
    }

    #[Override]
    public function delete(EditionSection $editionSection): bool
    {
        $editionSection->staffAssignments()->delete();

        return (bool) $editionSection->delete();
    }

    #[Override]
    public function syncPlannedCommonAssignments(EditionSection $editionSection, array $leaderStaffIds, array $memberStaffIds): void
    {
        $cleanLeaders = array_values(array_unique(array_map('intval', array_filter($leaderStaffIds))));
        $cleanMembers = array_values(array_unique(array_map('intval', array_filter($memberStaffIds))));
        // 班長とメンバーの両方に指定されたスタッフは班長ロールを優先する
        $cleanMembers = array_values(array_diff($cleanMembers, $cleanLeaders));

        $desiredRoleByStaffId = [];
        foreach ($cleanLeaders as $staffId) {
            $desiredRoleByStaffId[$staffId] = SectionStaffRole::Leader->value;
        }
        foreach ($cleanMembers as $staffId) {
            $desiredRoleByStaffId[$staffId] = SectionStaffRole::Member->value;
        }

        $existing = EditionSectionStaff::query()
            ->where('edition_section_id', $editionSection->id)
            ->where('is_day_of', false)
            ->whereNull('target_date')
            ->get()
            ->keyBy('staff_id');

        $toDeleteIds = $existing
            ->keys()
            ->map(static fn ($id): int => (int) $id)
            ->reject(static fn (int $id): bool => array_key_exists($id, $desiredRoleByStaffId))
            ->values()
            ->all();

        if ($toDeleteIds !== []) {
            EditionSectionStaff::query()
                ->where('edition_section_id', $editionSection->id)
                ->where('is_day_of', false)
                ->whereNull('target_date')
                ->whereIn('staff_id', $toDeleteIds)
                ->delete();
        }

        $isHq = $editionSection->isHeadquarters();

        foreach ($desiredRoleByStaffId as $staffId => $roleValue) {
            /** @var EditionSectionStaff|null $current */
            $current = $existing->get($staffId);
            if ($current !== null) {
                $updates = [];
                if ($current->role !== $roleValue) {
                    $updates['role'] = $roleValue;
                }
                if ($isHq && $current->is_fixed) {
                    $updates['is_fixed'] = false;
                }
                if ($updates !== []) {
                    $current->update($updates);
                }

                continue;
            }

            EditionSectionStaff::create([
                'edition_section_id' => $editionSection->id,
                'staff_id' => $staffId,
                'role' => $roleValue,
                'target_date' => null,
                'is_day_of' => false,
                'is_fixed' => false,
                'notes' => null,
            ]);
        }
    }

    #[Override]
    public function findStaffAssignment(int $editionSectionId, int $staffId, ?string $targetDate): ?EditionSectionStaff
    {
        $query = EditionSectionStaff::query()
            ->where('edition_section_id', $editionSectionId)
            ->where('staff_id', $staffId);

        if ($targetDate === null || trim($targetDate) === '') {
            $query->whereNull('target_date');
        } else {
            $query->whereDate('target_date', substr(trim($targetDate), 0, 10));
        }

        return $query->first();
    }

    #[Override]
    public function createStaffAssignment(array $attributes): EditionSectionStaff
    {
        return EditionSectionStaff::create($attributes);
    }

    #[Override]
    public function updateStaffAssignment(EditionSectionStaff $assignment, array $attributes): bool
    {
        return $assignment->update($attributes);
    }

    #[Override]
    public function deleteStaffAssignment(EditionSectionStaff $assignment): bool
    {
        return (bool) $assignment->delete();
    }
}
