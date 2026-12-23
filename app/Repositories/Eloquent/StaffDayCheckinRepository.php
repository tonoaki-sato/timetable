<?php

namespace App\Repositories\Eloquent;

use App\Models\FestivalEdition;
use App\Models\StaffDayCheckin;
use App\Repositories\Contracts\StaffDayCheckinRepositoryInterface;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Override;

class StaffDayCheckinRepository implements StaffDayCheckinRepositoryInterface
{
    #[Override]
    public function getForEditionAndDate(FestivalEdition $edition, Carbon|string $date): Collection
    {
        return StaffDayCheckin::query()
            ->forEditionAndDate((int) $edition->id, $date)
            ->with(['staff', 'checkedInByUser'])
            ->get();
    }

    #[Override]
    public function findForEditionDateAndStaff(int $editionId, Carbon|string $date, int $staffId): ?StaffDayCheckin
    {
        return StaffDayCheckin::query()
            ->forEditionAndDate($editionId, $date)
            ->where('staff_id', $staffId)
            ->first();
    }

    #[Override]
    public function upsert(int $editionId, string $targetDate, int $staffId, array $attributes): StaffDayCheckin
    {
        $normalizedDate = substr(trim($targetDate), 0, 10);

        return StaffDayCheckin::updateOrCreate(
            [
                'festival_edition_id' => $editionId,
                'target_date' => $normalizedDate,
                'staff_id' => $staffId,
            ],
            $attributes
        );
    }
}
