<?php

namespace App\Services;

use App\DTOs\StaffAvailability\StaffConflictDTO;
use App\Enums\TaskGroupStaffRole;
use App\Models\EditionTaskGroupStaff;
use App\Models\FestivalEdition;
use App\Models\TaskGroup;
use App\Repositories\Contracts\EditionTaskGroupStaffRepositoryInterface;
use App\Repositories\Contracts\StaffRepositoryInterface;
use DomainException;

class EditionTaskGroupStaffService
{
    public function __construct(
        protected EditionTaskGroupStaffRepositoryInterface $repository,
        protected StaffRepositoryInterface $staffRepository,
        protected StaffAvailabilityService $availabilityService,
    ) {}

    /**
     * 開催回次×タスクグループへ年次担当者を割り当て（担当班とは疎結合）
     *
     * @return array{assignment: EditionTaskGroupStaff, conflicts: array<int, StaffConflictDTO>}
     */
    public function assignStaff(
        FestivalEdition $edition,
        TaskGroup $taskGroup,
        int $staffId,
        TaskGroupStaffRole $role = TaskGroupStaffRole::Member,
        ?string $targetDate = null,
        ?string $notes = null,
    ): array {
        $staff = $this->staffRepository->findOrFail($staffId);
        if (! $staff->is_active) {
            throw new DomainException("スタッフ「{$staff->name}」は現在無効化されているため割り当てできません。");
        }

        $normalizedDate = ($targetDate !== null && trim($targetDate) !== '') ? substr(trim($targetDate), 0, 10) : null;

        if ($this->repository->findDuplicate((int) $edition->id, (int) $taskGroup->id, $staffId, $normalizedDate) !== null) {
            $scopeLabel = $normalizedDate !== null ? $normalizedDate : '全日程共通';
            throw new DomainException("「{$staff->name}」は既に「{$taskGroup->name}」（{$scopeLabel}）の担当として登録されています。");
        }

        $conflicts = $this->availabilityService->detectConflictsForNewAssignment(
            $edition,
            $staffId,
            (int) $taskGroup->id,
            $normalizedDate,
        );

        $assignment = $this->repository->create([
            'festival_edition_id' => $edition->id,
            'task_group_id' => $taskGroup->id,
            'staff_id' => $staffId,
            'role' => $role->value,
            'target_date' => $normalizedDate,
            'notes' => ($notes !== null && trim($notes) !== '') ? trim($notes) : null,
        ]);

        $assignment->load(['taskGroup.section', 'staff']);

        return [
            'assignment' => $assignment,
            'conflicts' => $conflicts,
        ];
    }

    /**
     * 年次タスクグループ担当割当を解除
     */
    public function removeAssignment(EditionTaskGroupStaff $assignment): void
    {
        $this->repository->delete($assignment);
    }
}
