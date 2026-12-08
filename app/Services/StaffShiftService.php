<?php

namespace App\Services;

use App\Models\LaneRequest;
use App\Models\Staff;
use App\Models\StaffCheckIn;
use App\Models\Timetable;
use App\Models\TimetableLane;
use App\Repositories\Contracts\LaneRequestRepositoryInterface;
use App\Repositories\Contracts\StaffCheckInRepositoryInterface;
use DomainException;

class StaffShiftService
{
    public function __construct(
        protected LaneRequestRepositoryInterface $laneRequestRepository,
        protected StaffCheckInRepositoryInterface $staffCheckInRepository,
    ) {}

    /**
     * 運行情報ごとの現場到着チェックイン打刻
     */
    public function checkInStaff(Staff $staff, Timetable $timetable): StaffCheckIn
    {
        $this->ensureTimetableOperableOnMyShift($timetable, '現場到着の受付');

        return $this->staffCheckInRepository->firstOrCreateForTimetableAndStaff(
            $timetable->id,
            $staff->id,
            now()
        );
    }

    /**
     * 班長による管理者（本部）への班単位人員応援要請・必要機材申請の作成
     *
     * @param  array<string, mixed>  $validated
     */
    public function createLaneRequestFromLeader(TimetableLane $timetableLane, Staff $staff, array $validated): LaneRequest
    {
        $timetableLane->loadMissing('timetable');
        $this->ensureTimetableOperableOnMyShift($timetableLane->timetable, '管理者への要請・申請');

        return $this->laneRequestRepository->create([
            'timetable_id' => $timetableLane->timetable_id,
            'timetable_lane_id' => $timetableLane->id,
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
