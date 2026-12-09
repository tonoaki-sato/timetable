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
        $this->assertCount(57, $schedules);

        // 運行日予定も独立した通常スケジュールとして登録されていること
        $this->assertDatabaseHas('schedules', [
            'title' => '第34回保土ケ谷宿場まつり（1日目）',
            'category' => 'operation',
            'status' => 'completed',
        ]);
        $this->assertDatabaseHas('schedules', [
            'title' => '第35回保土ケ谷宿場まつり（1日目）',
            'category' => 'operation',
            'status' => 'planned',
            'staff_id' => 24,
        ]);

        // 主要行事・マイルストーンが存在すること
        $this->assertDatabaseHas('schedules', [
            'title' => '前年度会計年度末締め調整',
            'category' => 'operation',
            'location' => '委員会',
            'staff_id' => 22,
            'has_announcement' => false,
        ]);

        $this->assertDatabaseHas('schedules', [
            'title' => '新聞 掲載広告募集',
            'category' => 'newspaper',
            'staff_id' => 13,
        ]);

        $this->assertDatabaseHas('schedules', [
            'title' => '協賛金募集告知',
            'category' => 'newspaper',
            'staff_id' => 13,
        ]);

        $this->assertDatabaseHas('schedules', [
            'title' => 'ござ市 出店募集',
            'category' => 'goza',
            'has_announcement' => true,
            'staff_id' => 22,
        ]);

        $this->assertDatabaseHas('schedules', [
            'title' => 'ござ市 配置決定',
            'category' => 'goza',
            'staff_id' => 22,
        ]);

        $this->assertDatabaseHas('schedules', [
            'title' => 'ござ市 墨出し',
            'category' => 'goza',
            'has_announcement' => true,
            'staff_id' => 22,
        ]);

        $this->assertDatabaseHas('schedules', [
            'title' => 'ござ市 保健所届け出',
            'category' => 'goza',
            'staff_id' => 22,
        ]);

        $this->assertDatabaseHas('schedules', [
            'title' => 'ステージ出演者募集',
            'category' => 'event',
            'staff_id' => 13,
        ]);

        $this->assertDatabaseHas('schedules', [
            'title' => 'イコット広場 草刈り',
            'category' => 'kids_village',
            'has_announcement' => true,
            'staff_id' => 5,
        ]);

        $this->assertDatabaseHas('schedules', [
            'title' => '行政 後援名義申請',
            'category' => 'permit',
            'staff_id' => 8,
        ]);

        $this->assertDatabaseHas('schedules', [
            'title' => 'ステカン設置',
            'category' => 'operation',
            'has_announcement' => true,
            'staff_id' => 8,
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
