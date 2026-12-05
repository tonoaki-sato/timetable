<?php

namespace Tests\Feature;

use App\Enums\ScheduleCategory;
use App\Enums\ScheduleStatus;
use App\Models\Schedule;
use Database\Seeders\ScheduleSeeder;
use Database\Seeders\StaffSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScheduleSeederTest extends TestCase
{
    use RefreshDatabase;

    /**
     * ScheduleSeeder が正常に実行され、実データが正しく登録されること
     */
    public function test_schedule_seeder_seeds_data_correctly(): void
    {
        $this->seed([StaffSeeder::class, ScheduleSeeder::class]);

        $schedules = Schedule::all();
        $this->assertGreaterThanOrEqual(40, $schedules->count());

        // 主要行事・マイルストーンが存在すること
        $this->assertDatabaseHas('schedules', [
            'title' => '前年度会計年度末締め調整',
            'category' => 'committee',
            'has_announcement' => false,
        ]);

        $this->assertDatabaseHas('schedules', [
            'title' => '広告・協賛金募集',
            'category' => 'newspaper',
        ]);

        $this->assertDatabaseHas('schedules', [
            'title' => 'ござ市出店者募集',
            'category' => 'goza',
        ]);

        $this->assertDatabaseHas('schedules', [
            'title' => 'ステージ企画（カラオケ大会等）出演者募集',
            'category' => 'event',
        ]);

        $this->assertDatabaseHas('schedules', [
            'title' => 'イコット広場草刈り',
            'category' => 'kids_village',
        ]);

        // 会議データも統合されて存在すること（告知あり）
        $this->assertDatabaseHas('schedules', [
            'title' => '第1回幹事会',
            'category' => 'committee',
            'has_announcement' => true,
        ]);
        $this->assertDatabaseMissing('schedules', [
            'title' => '幹事会反省会 in居酒屋',
        ]);

        $soukai2026 = Schedule::where('title', '総会／反省会・慰労会（打ち上げ）')
            ->whereDate('start_date', '2026-11-21')
            ->first();
        $this->assertNotNull($soukai2026);
        $this->assertSame('completed', $soukai2026->status);

        $soukai2027 = Schedule::where('title', '総会／反省会・慰労会（打ち上げ）')
            ->whereDate('start_date', '2027-11-27')
            ->first();
        $this->assertNotNull($soukai2027);
        $this->assertSame('planned', $soukai2027->status);

        // 全レコードのカテゴリとステータスが定義定数に合致していること
        $validCategories = ScheduleCategory::values();
        $validStatuses = ScheduleStatus::values();

        foreach ($schedules as $schedule) {
            $this->assertContains($schedule->category, $validCategories, "Invalid category: {$schedule->category}");
            $this->assertContains($schedule->status, $validStatuses, "Invalid status: {$schedule->status}");
            $this->assertNotNull($schedule->start_date);
            $this->assertNotNull($schedule->created_by);
        }
    }

    /**
     * シーダーが複数回実行されても重複登録されず羃等性が担保されること
     */
    public function test_schedule_seeder_is_idempotent(): void
    {
        $this->seed([StaffSeeder::class, ScheduleSeeder::class]);
        $firstCount = Schedule::count();

        // 2回目の実行
        $this->seed(ScheduleSeeder::class);
        $secondCount = Schedule::count();

        $this->assertSame($firstCount, $secondCount);
    }
}
