<?php

namespace App\Services;

use App\Enums\StaffAttendanceStatus;
use App\Models\FestivalEdition;
use App\Models\StaffDayCheckin;
use App\Repositories\Contracts\StaffDayCheckinRepositoryInterface;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;

class StaffDayCheckinService
{
    public function __construct(
        protected StaffDayCheckinRepositoryInterface $checkinRepository,
    ) {}

    /**
     * 指定開催回次・対象日の全受付記録をスタッフIDキーで取得
     *
     * @return Collection<int, StaffDayCheckin>
     */
    public function getMapForEditionAndDate(FestivalEdition $edition, Carbon|string $targetDate): Collection
    {
        return $this->checkinRepository
            ->getForEditionAndDate($edition, $targetDate)
            ->keyBy('staff_id');
    }

    /**
     * 当日スタッフ受付記録を作成または部分更新する
     *
     * @param  array<string, mixed>  $attributes
     */
    public function upsertCheckin(
        FestivalEdition $edition,
        string $targetDate,
        int $staffId,
        array $attributes,
        ?int $userId = null,
    ): StaffDayCheckin {
        $normalizedDate = substr(trim($targetDate), 0, 10);
        $existing = $this->checkinRepository->findForEditionDateAndStaff((int) $edition->id, $normalizedDate, $staffId);

        $payload = [];

        if (array_key_exists('attendance_status', $attributes) && $attributes['attendance_status'] !== null) {
            $status = StaffAttendanceStatus::from((string) $attributes['attendance_status']);
            $payload['attendance_status'] = $status->value;

            if ($status->isCheckedIn()) {
                $payload['checked_in_at'] = $existing?->checked_in_at ?? now();
            } else {
                $payload['checked_in_at'] = null;
            }
        } elseif ($existing === null) {
            $payload['attendance_status'] = StaffAttendanceStatus::Unconfirmed->value;
        }

        foreach (['badge_distributed', 'happi_distributed', 'materials_distributed'] as $boolField) {
            if (array_key_exists($boolField, $attributes)) {
                $payload[$boolField] = (bool) $attributes[$boolField];
            }
        }

        if (array_key_exists('notes', $attributes)) {
            $notes = $attributes['notes'];
            $payload['notes'] = is_string($notes) && trim($notes) !== '' ? trim($notes) : null;
        }

        if ($userId !== null) {
            $payload['checked_in_by_user_id'] = $userId;
        }

        $checkin = $this->checkinRepository->upsert((int) $edition->id, $normalizedDate, $staffId, $payload);

        return $checkin->fresh(['staff', 'checkedInByUser']) ?? $checkin;
    }
}
