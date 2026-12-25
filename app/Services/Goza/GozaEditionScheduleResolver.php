<?php

namespace App\Services\Goza;

use App\Enums\ParticipationDay;
use App\Models\BoothFacilityMaster;
use App\Models\FestivalEdition;
use App\Models\Timetable;
use Illuminate\Support\Collection;

class GozaEditionScheduleResolver
{
    /**
     * 開催回次の1日目・2日目ラベルを解決（運行日程未登録でも動作）
     *
     * @return array{1: string, 2: string}
     */
    public function resolveDayLabels(FestivalEdition $edition): array
    {
        $edition->loadMissing('timetables');
        $timetables = $edition->timetables->values();

        $labels = [1 => '1日目', 2 => '2日目'];
        foreach ([1, 2] as $dayNumber) {
            /** @var Timetable|null $tt */
            $tt = $timetables->get($dayNumber - 1);
            if ($tt?->target_date !== null) {
                $labels[$dayNumber] = "{$dayNumber}日目（{$tt->target_date->format('m/d')}）";
            }
        }

        return $labels;
    }

    /**
     * 開催回次の開催期間表記を解決（帳票ヘッダー用）
     */
    public function resolvePeriodLabel(FestivalEdition $edition): string
    {
        $edition->loadMissing('timetables');
        $dates = $edition->timetables
            ->pluck('target_date')
            ->filter()
            ->map(static fn ($d): string => $d->format('Y年m月d日'))
            ->values()
            ->all();

        if ($dates === []) {
            return "{$edition->year}年開催";
        }
        if (count($dates) === 1) {
            return $dates[0];
        }

        return $dates[0].' 〜 '.$dates[count($dates) - 1];
    }

    /**
     * ブースマスター一覧から参加日程 Enum を統合解決（未配置は両日扱い）
     *
     * @param  Collection<int, BoothFacilityMaster>  $vendorBooths
     */
    public function resolveParticipationDay(Collection $vendorBooths): ParticipationDay
    {
        if ($vendorBooths->isEmpty()) {
            return ParticipationDay::Both;
        }

        $hasDay1 = false;
        $hasDay2 = false;
        foreach ($vendorBooths as $booth) {
            $pd = $booth->participationDayEnum();
            if ($pd->appliesToDayNumber(1)) {
                $hasDay1 = true;
            }
            if ($pd->appliesToDayNumber(2)) {
                $hasDay2 = true;
            }
        }

        if ($hasDay1 && $hasDay2) {
            return ParticipationDay::Both;
        }
        if ($hasDay1) {
            return ParticipationDay::Day1;
        }
        if ($hasDay2) {
            return ParticipationDay::Day2;
        }

        return ParticipationDay::Both;
    }
}
