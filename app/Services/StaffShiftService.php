<?php

namespace App\Services;

use App\Models\EditionSection;
use App\Models\SectionRequest;
use App\Models\Staff;
use App\Models\Timetable;
use App\Repositories\Contracts\SectionRequestRepositoryInterface;
use Carbon\Carbon;
use DomainException;

class StaffShiftService
{
    public function __construct(
        protected SectionRequestRepositoryInterface $sectionRequestRepository,
    ) {}

    /**
     * 班長による管理者（本部）への班単位人員応援要請・必要機材申請の作成（日付ベース）
     *
     * @param  array<string, mixed>  $validated
     */
    public function createSectionRequestFromLeader(EditionSection $editionSection, Staff $staff, array $validated): SectionRequest
    {
        $targetDate = Carbon::parse((string) $validated['target_date'])->startOfDay();
        $timetable = Timetable::query()
            ->where('festival_edition_id', $editionSection->festival_edition_id)
            ->whereDate('target_date', $targetDate->toDateString())
            ->orderBy('id')
            ->first();

        $this->ensureTimetableOperableOnMyShift($timetable, '管理者への要請・申請');

        return $this->sectionRequestRepository->create([
            'festival_edition_id' => $editionSection->festival_edition_id,
            'section_id' => $editionSection->section_id,
            'target_date' => $targetDate->toDateString(),
            'requested_by_staff_id' => $staff->id,
            'request_type' => $validated['request_type'],
            'requested_count' => (int) $validated['requested_count'],
            'equipment_name' => $validated['equipment_name'] ?? null,
            'reason' => $validated['reason'] ?? null,
            'status' => 'pending',
        ]);
    }

    /**
     * 対象運行計画がマイシフト上で操作可能（運行日当日以降かつ未完了）であることを検証
     *
     * @throws DomainException
     */
    protected function ensureTimetableOperableOnMyShift(?Timetable $timetable, string $actionLabel): void
    {
        if (! $timetable) {
            throw new DomainException("対象の運行計画が特定できないため、{$actionLabel}は実行できません。");
        }

        if ($timetable->isCompleted()) {
            throw new DomainException("運行完了した運行計画では{$actionLabel}を行えません。");
        }

        if (! $timetable->hasReachedOperationDay()) {
            throw new DomainException("運行日当日までは閲覧のみのため、{$actionLabel}は行えません。");
        }
    }
}
