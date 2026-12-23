<?php

namespace App\Actions\Lane;

use App\Enums\AssignmentPhase;
use App\Models\FestivalEdition;
use App\Repositories\Contracts\EditionLaneRepositoryInterface;
use DomainException;
use Illuminate\Support\Facades\DB;

class CopyEditionLanesAction
{
    public function __construct(
        protected EditionLaneRepositoryInterface $editionLaneRepository,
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
            $sourceLanes = $this->editionLaneRepository->getForEdition($source);
            $existingLaneIds = $target->editionLanes()
                ->pluck('lane_id')
                ->map(static fn ($id): int => (int) $id)
                ->all();

            $copiedCount = 0;
            $skippedCount = 0;

            foreach ($sourceLanes as $sourceLane) {
                if (in_array((int) $sourceLane->lane_id, $existingLaneIds, true)) {
                    $skippedCount++;

                    continue;
                }

                $newLane = $this->editionLaneRepository->create($target, [
                    'lane_id' => $sourceLane->lane_id,
                    'lead_staff_id' => $copyStaff ? $sourceLane->lead_staff_id : null,
                    'notes' => $sourceLane->notes,
                ]);

                if ($copyStaff) {
                    $plannedCommonAssignments = $sourceLane->staffAssignments
                        ->filter(static fn ($a): bool => $a->assignment_phase_enum === AssignmentPhase::Planned && $a->target_date === null);

                    foreach ($plannedCommonAssignments as $assignment) {
                        if ($newLane->lead_staff_id !== null && (int) $assignment->staff_id === (int) $newLane->lead_staff_id) {
                            continue;
                        }

                        $this->editionLaneRepository->createStaffAssignment([
                            'edition_lane_id' => $newLane->id,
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
