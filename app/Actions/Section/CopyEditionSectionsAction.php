<?php

namespace App\Actions\Section;

use App\Enums\AssignmentPhase;
use App\Models\FestivalEdition;
use App\Repositories\Contracts\EditionSectionRepositoryInterface;
use DomainException;
use Illuminate\Support\Facades\DB;

class CopyEditionSectionsAction
{
    public function __construct(
        protected EditionSectionRepositoryInterface $editionSectionRepository,
    ) {}

    /**
     * 過去の開催回次から担当班体制（および任意で班長・回次共通の計画配置メンバー）をコピーする
     * 当日配置（day_of）および特定日配置（target_date IS NOT NULL）はコピー対象外とする
     *
     * @return array{copied_count: int, skipped_count: int}
     */
    public function execute(FestivalEdition $source, FestivalEdition $target, bool $copyStaff = true): array
    {
        if ((int) $source->id === (int) $target->id) {
            throw new DomainException('コピー元とコピー先に同じ開催回次は指定できません。');
        }

        return DB::transaction(function () use ($source, $target, $copyStaff): array {
            $sourceSections = $this->editionSectionRepository->getForEdition($source);
            $existingSectionIds = $target->editionSections()
                ->pluck('section_id')
                ->map(static fn ($id): int => (int) $id)
                ->all();

            $copiedCount = 0;
            $skippedCount = 0;

            foreach ($sourceSections as $sourceSection) {
                if (in_array((int) $sourceSection->section_id, $existingSectionIds, true)) {
                    $skippedCount++;

                    continue;
                }

                $newSection = $this->editionSectionRepository->create($target, [
                    'section_id' => $sourceSection->section_id,
                    'lead_staff_id' => $copyStaff ? $sourceSection->lead_staff_id : null,
                    'notes' => $sourceSection->notes,
                ]);

                if ($copyStaff) {
                    $plannedCommonAssignments = $sourceSection->staffAssignments
                        ->filter(static fn ($a): bool => $a->assignment_phase_enum === AssignmentPhase::Planned && $a->target_date === null);

                    foreach ($plannedCommonAssignments as $assignment) {
                        if ($newSection->lead_staff_id !== null && (int) $assignment->staff_id === (int) $newSection->lead_staff_id) {
                            continue;
                        }

                        $this->editionSectionRepository->createStaffAssignment([
                            'edition_section_id' => $newSection->id,
                            'staff_id' => (int) $assignment->staff_id,
                            'assignment_phase' => AssignmentPhase::Planned->value,
                            'mobility_type' => $assignment->mobility_type,
                            'target_date' => null,
                            'notes' => $assignment->notes,
                        ]);
                    }
                }

                $copiedCount++;
            }

            return [
                'copied_count' => $copiedCount,
                'skipped_count' => $skippedCount,
            ];
        });
    }
}
