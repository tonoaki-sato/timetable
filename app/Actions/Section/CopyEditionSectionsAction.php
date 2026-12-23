<?php

namespace App\Actions\Section;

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
     * 過去の開催回次から担当班体制（集合場所・メモ、および任意で班長・回次共通の計画配置メンバー）をコピーする
     * 当日追加配置（is_day_of = true）および特定日配置（target_date IS NOT NULL）はコピー対象外とする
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
                    'meeting_point' => $sourceSection->meeting_point,
                    'notes' => $sourceSection->notes,
                ]);

                if ($copyStaff) {
                    $plannedCommonAssignments = $sourceSection->staffAssignments
                        ->filter(static fn ($a): bool => ! $a->is_day_of && $a->target_date === null);

                    foreach ($plannedCommonAssignments as $assignment) {
                        $this->editionSectionRepository->createStaffAssignment([
                            'edition_section_id' => $newSection->id,
                            'staff_id' => (int) $assignment->staff_id,
                            'role' => $assignment->role,
                            'target_date' => null,
                            'is_day_of' => false,
                            'is_fixed' => $sourceSection->isHeadquarters() ? false : (bool) $assignment->is_fixed,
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
