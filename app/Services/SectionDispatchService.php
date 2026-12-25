<?php

namespace App\Services;

use App\Enums\SectionDispatchStatus;
use App\Enums\SectionRequestStatus;
use App\Enums\SectionStaffRole;
use App\Enums\WorkspaceMode;
use App\Models\EditionSection;
use App\Models\EditionSectionStaff;
use App\Models\FestivalEdition;
use App\Models\SectionDispatch;
use App\Models\Staff;
use App\Models\StaffDayCheckin;
use App\Repositories\Contracts\EditionSectionRepositoryInterface;
use App\Repositories\Contracts\SectionDispatchRepositoryInterface;
use App\Repositories\Contracts\SectionRequestRepositoryInterface;
use App\Repositories\Contracts\StaffDayCheckinRepositoryInterface;
use App\Repositories\Contracts\StaffRepositoryInterface;
use Carbon\Carbon;
use DomainException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class SectionDispatchService
{
    public function __construct(
        protected EditionSectionRepositoryInterface $editionSectionRepository,
        protected SectionDispatchRepositoryInterface $dispatchRepository,
        protected SectionRequestRepositoryInterface $sectionRequestRepository,
        protected StaffRepositoryInterface $staffRepository,
        protected StaffDayCheckinRepositoryInterface $checkinRepository,
        protected StaffAvailabilityService $availabilityService,
        protected AssignmentWorkspaceViewService $workspaceViewService,
    ) {}

    /**
     * 統合「人員配置」ワークスペース（3タブ: planning / checkin / dispatch）画面用データを構築
     *
     * @return array<string, mixed>
     */
    public function getAssignmentWorkspaceViewData(
        FestivalEdition $edition,
        Carbon|string|null $targetDate = null,
        ?string $initialTab = null,
        ?string $filterFrom = null,
        ?string $filterTo = null,
        ?WorkspaceMode $workspaceMode = null,
        bool $allDatesScope = false,
    ): array {
        return $this->workspaceViewService->build(
            edition: $edition,
            targetDate: $targetDate,
            initialTab: $initialTab,
            filterFrom: $filterFrom,
            filterTo: $filterTo,
            workspaceMode: $workspaceMode,
            allDatesScope: $allDatesScope,
        );
    }

    /**
     * 班へのメンバー／班長配置
     */
    public function attachSectionStaff(
        FestivalEdition $edition,
        EditionSection $editionSection,
        int $staffId,
        SectionStaffRole $role = SectionStaffRole::Member,
        bool $isDayOf = false,
        bool $isFixed = false,
        ?string $targetDate = null,
        ?string $notes = null,
    ): EditionSectionStaff {
        if ((int) $editionSection->festival_edition_id !== (int) $edition->id) {
            throw new DomainException('指定された担当班はこの開催回次に属していません。');
        }

        $staff = $this->staffRepository->findOrFail($staffId);
        if (! $staff->is_active) {
            throw new DomainException("スタッフ「{$staff->name}」は現在無効化されているため配置できません。");
        }

        $normalizedDate = ($targetDate !== null && trim($targetDate) !== '') ? substr(trim($targetDate), 0, 10) : null;
        $resolvedFixed = $editionSection->isHeadquarters() ? false : $isFixed;

        if ($this->editionSectionRepository->findStaffAssignment((int) $editionSection->id, $staffId, $normalizedDate) !== null) {
            $scopeLabel = $normalizedDate !== null ? $normalizedDate : '全日程共通';
            throw new DomainException("「{$staff->name}」は既に「{$editionSection->name}」（{$scopeLabel}）に配置されています。");
        }

        return $this->editionSectionRepository->createStaffAssignment([
            'edition_section_id' => $editionSection->id,
            'staff_id' => $staffId,
            'role' => $role->value,
            'target_date' => $normalizedDate,
            'is_day_of' => $isDayOf,
            'is_fixed' => $resolvedFixed,
            'notes' => ($notes !== null && trim($notes) !== '') ? trim($notes) : null,
        ]);
    }

    /**
     * 班所属メンバーの役割・専任固定フラグ・メモを更新
     */
    public function updateSectionStaff(
        EditionSectionStaff $assignment,
        ?SectionStaffRole $role = null,
        ?bool $isFixed = null,
        ?string $notes = null,
    ): EditionSectionStaff {
        $assignment->loadMissing(['editionSection.section', 'staff']);
        $editionSection = $assignment->editionSection;

        $isCurrentlyDispatched = $editionSection !== null
            && $this->dispatchRepository->hasActiveForStaffInEdition(
                (int) $editionSection->festival_edition_id,
                (int) $assignment->staff_id,
                (int) $editionSection->section_id
            );

        if ($isFixed === true && $editionSection !== null && $editionSection->isHeadquarters()) {
            throw new DomainException('本部所属メンバーは流動プールのため「専任固定」には変更できません。');
        }

        if ($isCurrentlyDispatched && ($isFixed === true || $role === SectionStaffRole::Leader)) {
            throw new DomainException('現在他班へ一時応援派遣中のメンバーです。先に帰任させてから変更してください。');
        }

        $payload = [];
        if ($role !== null) {
            $payload['role'] = $role->value;
        }
        if ($isFixed !== null) {
            $payload['is_fixed'] = $isFixed;
        }
        if ($notes !== null) {
            $payload['notes'] = trim($notes) !== '' ? trim($notes) : null;
        }

        if ($payload !== []) {
            $this->editionSectionRepository->updateStaffAssignment($assignment, $payload);
        }

        return $assignment->fresh(['editionSection.section', 'staff']) ?? $assignment;
    }

    /**
     * 班からのメンバー／班長配置解除
     */
    public function detachSectionStaff(EditionSectionStaff $assignment): void
    {
        $assignment->loadMissing(['editionSection', 'staff']);
        $editionSection = $assignment->editionSection;

        if ($editionSection !== null
            && $this->dispatchRepository->hasActiveForStaffInEdition((int) $editionSection->festival_edition_id, (int) $assignment->staff_id, (int) $editionSection->section_id)) {
            throw new DomainException('現在他班へ一時応援派遣中のメンバーです。先に帰任させてから解除してください。');
        }

        $this->editionSectionRepository->deleteStaffAssignment($assignment);
    }

    /**
     * 本部または空き時間のある他班（流動可メンバー）から他班へ一時応援派遣する
     *
     * @param  array<int, int|string>  $staffIds
     * @return Collection<int, SectionDispatch>
     */
    public function dispatchStaff(
        FestivalEdition $edition,
        Carbon|string $targetDate,
        int $sourceSectionId,
        int $targetSectionId,
        array $staffIds,
        ?int $sectionRequestId = null,
        ?string $notes = null,
        ?int $userId = null,
    ): Collection {
        $cleanStaffIds = array_values(array_unique(array_map('intval', array_filter($staffIds))));
        if ($cleanStaffIds === []) {
            throw new DomainException('応援派遣するスタッフを1名以上選択してください。');
        }

        $dateStr = $targetDate instanceof Carbon ? $targetDate->toDateString() : substr($targetDate, 0, 10);

        return DB::transaction(function () use (
            $edition,
            $dateStr,
            $sourceSectionId,
            $targetSectionId,
            $cleanStaffIds,
            $sectionRequestId,
            $notes,
            $userId,
        ): Collection {
            $sourceEditionSection = $this->editionSectionRepository->findForEditionBySectionId($edition, $sourceSectionId);
            if (! $sourceEditionSection) {
                throw new DomainException('指定された派遣元班はこの開催回次の体制に含まれていません。');
            }

            $targetEditionSection = $this->editionSectionRepository->findForEditionBySectionId($edition, $targetSectionId);
            if (! $targetEditionSection) {
                throw new DomainException('指定された応援先班はこの開催回次の体制に含まれていません。');
            }

            if ($sourceSectionId === $targetSectionId) {
                throw new DomainException('派遣元と応援先に同じ班を指定することはできません。');
            }

            $sectionRequest = null;
            if ($sectionRequestId !== null) {
                $sectionRequest = $this->sectionRequestRepository->findById($sectionRequestId);
                if (! $sectionRequest
                    || $sectionRequest->target_date?->toDateString() !== $dateStr
                    || (int) $sectionRequest->section_id !== $targetSectionId) {
                    throw new DomainException('指定された応援要請が対象日・応援先班と一致しません。');
                }
            }

            $sourceAssignmentsByStaffId = $sourceEditionSection
                ->staffAssignmentsForDate($dateStr)
                ->keyBy('staff_id');

            $checkinsByStaffId = $this->checkinRepository
                ->getForEditionAndDate($edition, $dateStr)
                ->keyBy('staff_id');

            $staffMap = $this->staffRepository->findByIds($cleanStaffIds)->keyBy('id');
            $now = now();
            $created = new Collection;

            foreach ($cleanStaffIds as $staffId) {
                /** @var Staff|null $staff */
                $staff = $staffMap->get($staffId);
                if (! $staff || ! $staff->is_active) {
                    throw new DomainException('無効または存在しないスタッフは応援派遣できません。');
                }

                /** @var EditionSectionStaff|null $membership */
                $membership = $sourceAssignmentsByStaffId->get($staffId);
                if ($membership === null) {
                    throw new DomainException("スタッフ「{$staff->name}」は派遣元班（{$sourceEditionSection->name}）の対象日メンバーではありません。");
                }

                if ($membership->isLeader()) {
                    throw new DomainException("「{$staff->name}」は派遣元班（{$sourceEditionSection->name}）の{$sourceEditionSection->leadRoleLabel()}のため一時応援派遣できません。");
                }

                if (! $sourceEditionSection->isHeadquarters() && $membership->isFixed()) {
                    throw new DomainException("スタッフ「{$staff->name}」は専任固定のため他班へ応援派遣できません。");
                }

                /** @var StaffDayCheckin|null $checkin */
                $checkin = $checkinsByStaffId->get($staffId);
                if ($checkin !== null && $checkin->isAbsent()) {
                    throw new DomainException("スタッフ「{$staff->name}」は本日欠席のため応援派遣できません。");
                }

                $existingActive = $this->dispatchRepository->findActiveForStaffOnDate($dateStr, $staffId);
                if ($existingActive !== null) {
                    throw new DomainException("スタッフ「{$staff->name}」はすでに別班へ応援派遣中です。先に帰任させてください。");
                }

                $activeTask = $this->availabilityService->findActiveTaskForStaffAt($edition, $staffId, $dateStr, $now);
                if ($activeTask !== null) {
                    throw new DomainException("スタッフ「{$staff->name}」は現在タスク「{$activeTask->title}」で稼働中のため応援派遣できません。");
                }

                $dispatch = $this->dispatchRepository->create([
                    'festival_edition_id' => $edition->id,
                    'target_date' => $dateStr,
                    'source_section_id' => $sourceSectionId,
                    'target_section_id' => $targetSectionId,
                    'staff_id' => $staffId,
                    'section_request_id' => $sectionRequestId,
                    'status' => SectionDispatchStatus::Dispatched->value,
                    'dispatched_at' => $now,
                    'returned_at' => null,
                    'dispatched_by_user_id' => $userId,
                    'notes' => $notes,
                ]);
                $created->push($dispatch);
            }

            if ($sectionRequest !== null && $sectionRequest->status === SectionRequestStatus::Pending->value) {
                $this->sectionRequestRepository->update($sectionRequest, [
                    'status' => SectionRequestStatus::Approved->value,
                ]);
            }

            return $created;
        });
    }

    /**
     * 一時応援派遣中のスタッフを派遣元班へ帰任させる
     */
    public function returnToSourceSection(SectionDispatch $dispatch): SectionDispatch
    {
        if (! $dispatch->isDispatched()) {
            throw new DomainException('この応援派遣はすでに帰任済みです。');
        }

        $this->dispatchRepository->markReturned($dispatch, now());

        return $dispatch->fresh(['staff', 'sourceSection', 'targetSection']) ?? $dispatch;
    }
}
