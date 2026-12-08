<?php

namespace App\Support\Validation;

use App\Enums\LaneType;
use App\Models\TimetableLane;
use Closure;

class TimetableLaneValidationRules
{
    /**
     * 運行日別担当班編成の親班ID（指揮系統）バリデーションルール配列を取得
     *
     * @return array<int, mixed>
     */
    public static function parentTimetableLaneRules(?int $timetableId, ?TimetableLane $currentLane = null): array
    {
        return [
            'nullable',
            'integer',
            static function (string $attribute, mixed $value, Closure $fail) use ($timetableId, $currentLane): void {
                if ($value === null || $value === '') {
                    return;
                }

                $parentId = (int) $value;
                if ($currentLane !== null) {
                    if ($parentId === $currentLane->id) {
                        $fail('自分自身を親班として指定することはできません。');

                        return;
                    }

                    if ($currentLane->childTimetableLanes()->exists()) {
                        $fail('配下に子班が存在するため、他の親班配下へ変更することはできません。');

                        return;
                    }
                }

                $parent = TimetableLane::with('lane')
                    ->where('id', $parentId)
                    ->where('timetable_id', $timetableId)
                    ->first();

                if (! $parent) {
                    $fail('指定された親班はこの運行日に編成されていません。');

                    return;
                }

                if ($parent->parent_timetable_lane_id !== null) {
                    $fail('子班を親班として指定することはできません（最大2階層まで）。');

                    return;
                }

                if ($parent->lane_type !== LaneType::FullDay->value) {
                    $fail('個別時間帯担当の班を親班として指定することはできません。');
                }
            },
        ];
    }
}
