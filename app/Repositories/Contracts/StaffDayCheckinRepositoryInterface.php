<?php

namespace App\Repositories\Contracts;

use App\Models\FestivalEdition;
use App\Models\StaffDayCheckin;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;

interface StaffDayCheckinRepositoryInterface
{
    /**
     * 指定開催回次・対象日の全受付記録を取得
     *
     * @return Collection<int, StaffDayCheckin>
     */
    public function getForEditionAndDate(FestivalEdition $edition, Carbon|string $date): Collection;

    /**
     * 指定開催回次・対象日・スタッフの受付記録を検索
     */
    public function findForEditionDateAndStaff(int $editionId, Carbon|string $date, int $staffId): ?StaffDayCheckin;

    /**
     * 指定開催回次・対象日・スタッフの受付記録を作成または更新
     *
     * @param  array<string, mixed>  $attributes
     */
    public function upsert(int $editionId, string $targetDate, int $staffId, array $attributes): StaffDayCheckin;
}
