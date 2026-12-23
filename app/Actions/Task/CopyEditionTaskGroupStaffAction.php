<?php

namespace App\Actions\Task;

use App\Models\FestivalEdition;
use App\Repositories\Contracts\EditionTaskGroupStaffRepositoryInterface;
use DomainException;
use Illuminate\Support\Facades\DB;

class CopyEditionTaskGroupStaffAction
{
    public function __construct(
        protected EditionTaskGroupStaffRepositoryInterface $repository,
    ) {}

    /**
     * 過去の開催回次からタスクグループ年次担当（回次共通 target_date IS NULL 分）を未登録分のみコピー
     *
     * @return array{copied_count: int, skipped_count: int}
     */
    public function execute(FestivalEdition $source, FestivalEdition $target): array
    {
        if ((int) $source->id === (int) $target->id) {
            throw new DomainException('コピー元とコピー先に同じ開催回次は指定できません。');
        }

        return DB::transaction(function () use ($source, $target): array {
            $sourceAssignments = $this->repository->getForEdition($source)
                ->filter(static fn ($a): bool => $a->target_date === null);

            $copiedCount = 0;
            $skippedCount = 0;

            foreach ($sourceAssignments as $sourceAssignment) {
                $exists = $this->repository->findDuplicate(
                    (int) $target->id,
                    (int) $sourceAssignment->task_group_id,
                    (int) $sourceAssignment->staff_id,
                    null,
                );

                if ($exists !== null) {
                    $skippedCount++;

                    continue;
                }

                $this->repository->create([
                    'festival_edition_id' => $target->id,
                    'task_group_id' => $sourceAssignment->task_group_id,
                    'staff_id' => $sourceAssignment->staff_id,
                    'role' => $sourceAssignment->role,
                    'target_date' => null,
                    'notes' => $sourceAssignment->notes,
                ]);
                $copiedCount++;
            }

            return [
                'copied_count' => $copiedCount,
                'skipped_count' => $skippedCount,
            ];
        });
    }
}
