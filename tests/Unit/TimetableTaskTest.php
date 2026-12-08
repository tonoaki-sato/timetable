<?php

namespace Tests\Unit;

use App\Enums\TimetableTaskType;
use App\Models\TimetableTask;
use App\Support\TimeSlotHelper;
use Tests\TestCase;

class TimetableTaskTest extends TestCase
{
    /**
     * 人員ラベルが正しくフォーマットされること（「〇〇名」「〇〇名以上」）
     */
    public function test_required_people_label_formatting(): void
    {
        $fixedTask = new TimetableTask([
            'required_people_count' => 3,
            'is_at_least' => false,
        ]);
        $this->assertSame('3名', $fixedTask->presenter()->requiredPeopleLabel());
        $this->assertSame('【3名】', $fixedTask->presenter()->matrixPeopleLabel());

        $atLeastTask = new TimetableTask([
            'required_people_count' => 3,
            'is_at_least' => true,
        ]);
        $this->assertSame('3名以上', $atLeastTask->presenter()->requiredPeopleLabel());
        $this->assertSame('【3名以上】', $atLeastTask->presenter()->matrixPeopleLabel());
    }

    /**
     * タスク種別の重複許容判定が正しく動作すること
     */
    public function test_task_type_overlap_rules(): void
    {
        $this->assertTrue(TimetableTaskType::Routine->allowsOverlapWith(TimetableTaskType::Spot));
        $this->assertTrue(TimetableTaskType::Spot->allowsOverlapWith(TimetableTaskType::Routine));
        $this->assertFalse(TimetableTaskType::Routine->allowsOverlapWith(TimetableTaskType::Routine));
        $this->assertFalse(TimetableTaskType::Spot->allowsOverlapWith(TimetableTaskType::Spot));
    }

    /**
     * 区間のマージ実拘束時間計算およびトラックパッキングが正確であること
     */
    public function test_time_slot_helper_merges_intervals_and_packs_tracks(): void
    {
        $merged = TimeSlotHelper::calculateMergedDurationMinutes([
            [600, 1020],
            [600, 660],
            [990, 1080],
        ]);
        $this->assertSame(480, $merged);

        $packed = TimeSlotHelper::packIntervalsIntoTracks([
            ['id' => 1, 'start_min' => 540, 'end_min' => 660],
            ['id' => 2, 'start_min' => 600, 'end_min' => 720],
            ['id' => 3, 'start_min' => 660, 'end_min' => 780],
        ]);
        $this->assertSame(2, $packed['tracks_count']);
        $byId = collect($packed['items'])->keyBy('id');
        $this->assertSame(0, $byId[1]['sub_track']);
        $this->assertTrue($byId[1]['has_overlap']);
        $this->assertSame(1, $byId[2]['sub_track']);
        $this->assertTrue($byId[2]['has_overlap']);
        $this->assertSame(0, $byId[3]['sub_track']);
        $this->assertTrue($byId[3]['has_overlap']);
    }
}
