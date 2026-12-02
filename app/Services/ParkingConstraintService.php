<?php

namespace App\Services;

use App\DTOs\ParkingLocationStatus;
use App\DTOs\ParkingMonitoringContext;
use App\Enums\ParkingConstraintStatus;
use App\Models\Location;
use App\Models\LocationSchedule;
use App\Models\LogisticsOperation;
use App\Models\Timetable;
use App\Repositories\Contracts\LocationRepositoryInterface;
use App\Repositories\Contracts\LocationScheduleRepositoryInterface;
use App\Repositories\Contracts\LogisticsOperationRepositoryInterface;
use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;

class ParkingConstraintService
{
    public function __construct(
        protected LocationRepositoryInterface $locationRepository,
        protected LogisticsOperationRepositoryInterface $logisticsOperationRepository,
        protected LocationScheduleRepositoryInterface $locationScheduleRepository,
    ) {}

    /**
     * 返却期限接近と判定する閾値（分）: 2時間
     */
    public const int WARNING_THRESHOLD_MINUTES = 120;

    /**
     * 拠点・駐車場利用時間制約監視コンテキストを取得（デフォルトで全拠点対象）
     */
    public function getMonitoringContext(?Carbon $now = null, bool $parkingOnly = false, ?Timetable $timetable = null): ParkingMonitoringContext
    {
        $now = $this->normalizeToTokyo($now ?? Carbon::now('Asia/Tokyo'));

        $locations = $this->locationRepository->getActiveWithTypeAndSchedules($parkingOnly);
        $locationIds = $locations->pluck('id')->all();

        $allOpsTo = $this->logisticsOperationRepository->getOperationsForLocations($locationIds, 'to', $timetable)->groupBy('to_location_id');
        $allOpsFrom = $this->logisticsOperationRepository->getOperationsForLocations($locationIds, 'from', $timetable)->groupBy('from_location_id');

        $locationStatuses = collect();
        $violationCount = 0;
        $warningCount = 0;
        $inUseCount = 0;

        foreach ($locations as $location) {
            $opsTo = $allOpsTo->get($location->id, new EloquentCollection);
            $opsFrom = $allOpsFrom->get($location->id, new EloquentCollection);
            $status = $this->evaluateLocationStatus($location, $now, $opsTo, $opsFrom);
            $locationStatuses->push($status);

            if ($status->status === ParkingConstraintStatus::Violation) {
                $violationCount++;
            } elseif ($status->status === ParkingConstraintStatus::Warning) {
                $warningCount++;
            } elseif ($status->status === ParkingConstraintStatus::InUse) {
                $inUseCount++;
            }
        }

        return new ParkingMonitoringContext(
            now: $now,
            locations: $locationStatuses,
            violationCount: $violationCount,
            warningCount: $warningCount,
            inUseCount: $inUseCount
        );
    }

    /**
     * 個別拠点の利用ステータス判定
     */
    public function evaluateLocationStatus(
        Location $location,
        Carbon $now,
        ?EloquentCollection $prefetchedOpsTo = null,
        ?EloquentCollection $prefetchedOpsFrom = null
    ): ParkingLocationStatus {
        $now = $this->normalizeToTokyo($now);

        $opsToLocation = $prefetchedOpsTo ?? $this->logisticsOperationRepository->getOperationsForLocations([$location->id], 'to');
        $opsFromLocation = $prefetchedOpsFrom ?? $this->logisticsOperationRepository->getOperationsForLocations([$location->id], 'from');

        $periodLabel = $this->formatPeriodLabel($location);
        $violations = [];
        $warnings = [];

        // 終日利用可能拠点は時間制約なし
        if ($location->is_all_day) {
            $storedCount = $this->countStoredEquipments($opsToLocation);

            return new ParkingLocationStatus(
                location: $location,
                status: ParkingConstraintStatus::InUse,
                statusDetail: $storedCount > 0 ? '保管・稼働中' : '常時利用可',
                periodLabel: $periodLabel,
                countdownText: null,
                activeOperations: $opsToLocation,
                storedEquipmentCount: $storedCount,
                violations: [],
                warnings: []
            );
        }

        $schedules = $location->relationLoaded('schedules')
            ? $location->schedules
            : $this->locationScheduleRepository->getForLocationOrdered($location);

        $from = $this->normalizeToTokyo($location->available_from);
        $to = $this->normalizeToTokyo($location->available_to);

        // 1. スケジュール上の計画違反チェック（個別スロット包含判定）
        foreach ($opsToLocation as $operation) {
            $scheduledTime = $this->resolveOperationDateTime($operation);
            if (! $scheduledTime) {
                continue;
            }

            $matchedSlot = $schedules->first(function (LocationSchedule $slot) use ($scheduledTime) {
                $slotStart = $this->normalizeToTokyo($slot->start_at);
                $slotEnd = $this->normalizeToTokyo($slot->end_at);

                return $slotStart && $slotEnd && $slotStart <= $scheduledTime && $scheduledTime <= $slotEnd;
            });

            if (! $matchedSlot) {
                if ($from && $scheduledTime < $from) {
                    $violations[] = "{$operation->title}: 貸切開始（{$from->format('n/j H:i')}）前の搬入計画（{$scheduledTime->format('n/j H:i')}）";
                } elseif ($to && $scheduledTime > $to) {
                    $violations[] = "{$operation->title}: 貸切終了（{$to->format('n/j H:i')}）超過の配置計画（{$scheduledTime->format('n/j H:i')}）";
                } else {
                    $violations[] = "{$operation->title}: 利用可能時間外（中抜け時間帯）の搬入計画（{$scheduledTime->format('n/j H:i')}）";
                }
            } elseif (! $matchedSlot->isAvailable()) {
                $violations[] = "{$operation->title}: 未確保枠への搬入計画（{$scheduledTime->format('n/j H:i')}）";
            }
        }

        // 2. 実時間・進行状況の判定
        $hasRemainingEquipment = $this->checkRemainingEquipment($opsToLocation, $opsFromLocation, $now);
        $countdownText = null;
        $status = ParkingConstraintStatus::Standby;
        $statusDetail = '待機中';

        $activeSlot = $schedules->first(function (LocationSchedule $slot) use ($now) {
            $slotStart = $this->normalizeToTokyo($slot->start_at);
            $slotEnd = $this->normalizeToTokyo($slot->end_at);

            return $slotStart && $slotEnd && $slotStart <= $now && $now <= $slotEnd && $slot->isAvailable();
        });

        if ($from && $now < $from) {
            $minutesToStart = (int) $now->diffInMinutes($from, false);
            $countdownText = '利用開始まで '.$this->formatDuration($minutesToStart);

            if ($this->hasEarlyArrival($opsToLocation)) {
                $violations[] = '貸切開始前ですが、すでに搬入・配置作業が着手されています。';
                $status = ParkingConstraintStatus::Violation;
                $statusDetail = '時間外フライング搬入';
            } elseif (! empty($violations)) {
                $status = ParkingConstraintStatus::Violation;
                $statusDetail = 'スケジュール制約違反あり';
            } else {
                $status = ParkingConstraintStatus::Standby;
                $statusDetail = '貸切前 (待機)';
            }
        } elseif ($to && $now > $to) {
            $minutesOver = (int) $to->diffInMinutes($now, false);
            $countdownText = '返却期限超過 (+'.$this->formatDuration($minutesOver).')';

            if ($hasRemainingEquipment) {
                $violations[] = "貸切終了時刻（{$to->format('H:i')}）を超過していますが、資材が未撤収です。至急撤収・原状復帰を確認してください。";
                $status = ParkingConstraintStatus::Violation;
                $statusDetail = '返却期限超過・未撤収';
            } elseif (! empty($violations)) {
                $status = ParkingConstraintStatus::Violation;
                $statusDetail = '計画制約違反あり';
            } else {
                $status = ParkingConstraintStatus::Standby;
                $statusDetail = '返還完了 (原状復帰済)';
            }
        } elseif ($activeSlot) {
            $slotEnd = $this->normalizeToTokyo($activeSlot->end_at);
            $minutesRemaining = $slotEnd ? (int) $now->diffInMinutes($slotEnd, false) : 9999;
            if ($slotEnd) {
                $countdownText = '返却期限まであと '.$this->formatDuration($minutesRemaining);
            }

            if (! empty($violations)) {
                $status = ParkingConstraintStatus::Violation;
                $statusDetail = '制約違反あり';
            } elseif ($slotEnd && $minutesRemaining <= self::WARNING_THRESHOLD_MINUTES && $hasRemainingEquipment) {
                $warnings[] = "貸切終了（{$slotEnd->format('H:i')}）まであと{$this->formatDuration($minutesRemaining)}です。資材の撤収・原状復帰を完了させてください。";
                $status = ParkingConstraintStatus::Warning;
                $statusDetail = "本日{$slotEnd->format('H:i')}返却必須 (撤収未完了)";
            } else {
                $status = ParkingConstraintStatus::InUse;
                $statusDetail = '利用中 (適正)';
            }
        } else {
            if (! empty($violations)) {
                $status = ParkingConstraintStatus::Violation;
                $statusDetail = '制約違反あり';
            } else {
                $status = ParkingConstraintStatus::Standby;
                $statusDetail = '利用時間外 (待機)';
            }
        }

        return new ParkingLocationStatus(
            location: $location,
            status: $status,
            statusDetail: $statusDetail,
            periodLabel: $periodLabel,
            countdownText: $countdownText,
            activeOperations: $opsToLocation,
            storedEquipmentCount: $this->countStoredEquipments($opsToLocation),
            violations: $violations,
            warnings: $warnings
        );
    }

    /**
     * 該当拠点の期間ラベルを生成
     */
    protected function formatPeriodLabel(Location $location): string
    {
        if ($location->is_all_day) {
            return '終日使用可能';
        }

        $schedules = $location->relationLoaded('schedules')
            ? $location->schedules
            : $this->locationScheduleRepository->getForLocationOrdered($location);

        if ($schedules->isEmpty()) {
            return '利用枠未登録';
        }

        if ($schedules->count() === 1) {
            $slot = $schedules->first();

            return "{$slot->start_at->format('n/j H:i')} 〜 {$slot->end_at->format('n/j H:i')}";
        }

        $from = $schedules->min('start_at');
        $to = $schedules->max('end_at');

        return Carbon::parse($from)->format('n/j H:i').' 〜 '.Carbon::parse($to)->format('n/j H:i')." (全{$schedules->count()}枠)";
    }

    /**
     * 搬入出作業の予定日時を算出 (Asia/Tokyo)
     */
    protected function resolveOperationDateTime(LogisticsOperation $operation): ?Carbon
    {
        if (! $operation->target_date) {
            return null;
        }

        $timeStr = $operation->start_time ?: '12:00';
        try {
            return Carbon::parse($operation->target_date->format('Y-m-d').' '.$timeStr, 'Asia/Tokyo');
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * 任意の日時を Asia/Tokyo の壁時計時刻として正規化
     */
    protected function normalizeToTokyo(?DateTimeInterface $dateTime): ?Carbon
    {
        if (! $dateTime) {
            return null;
        }

        return Carbon::parse($dateTime->format('Y-m-d H:i:s'), 'Asia/Tokyo');
    }

    /**
     * 貸切開始前にすでに搬入・進行されているか判定
     *
     * @param  EloquentCollection<int, LogisticsOperation>  $opsToLocation
     */
    protected function hasEarlyArrival(EloquentCollection $opsToLocation): bool
    {
        return $opsToLocation->contains(function (LogisticsOperation $op): bool {
            return in_array($op->status, ['in_progress', 'completed'], true);
        });
    }

    /**
     * 該当拠点に資材が残存している（または現在保管対象である）か判定
     *
     * @param  EloquentCollection<int, LogisticsOperation>  $opsToLocation
     * @param  EloquentCollection<int, LogisticsOperation>  $opsFromLocation
     */
    protected function checkRemainingEquipment(
        EloquentCollection $opsToLocation,
        EloquentCollection $opsFromLocation,
        Carbon $now
    ): bool {
        if ($opsToLocation->isEmpty()) {
            return false;
        }

        if ($opsFromLocation->isNotEmpty()) {
            $allDispatched = $opsFromLocation->every(fn (LogisticsOperation $op): bool => $op->status === 'completed');
            if ($allDispatched) {
                return false;
            }
        }

        return $opsToLocation->contains(fn (LogisticsOperation $op): bool => $op->status !== 'cancelled');
    }

    /**
     * 保管機材品目数をカウント
     *
     * @param  EloquentCollection<int, LogisticsOperation>  $opsToLocation
     */
    protected function countStoredEquipments(EloquentCollection $opsToLocation): int
    {
        $activeOps = $opsToLocation->filter(fn (LogisticsOperation $op): bool => $op->status !== 'cancelled');
        $itemKeys = $activeOps->flatMap(function (LogisticsOperation $op) {
            return $op->items->map(fn ($item): string => $item->equipment_id !== null ? 'eq:'.$item->equipment_id : 'name:'.$item->item_name);
        })->unique()->filter();

        if ($itemKeys->isNotEmpty()) {
            return $itemKeys->count();
        }

        return $activeOps->count();
    }

    /**
     * 分数を「○時間○分」または「○分」形式にフォーマット
     */
    protected function formatDuration(int $minutes): string
    {
        $minutes = abs($minutes);
        $hours = intdiv($minutes, 60);
        $rem = $minutes % 60;

        if ($hours > 0 && $rem > 0) {
            return "{$hours}時間{$rem}分";
        }
        if ($hours > 0) {
            return "{$hours}時間";
        }

        return "{$rem}分";
    }
}
