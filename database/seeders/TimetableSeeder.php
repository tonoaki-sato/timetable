<?php

namespace Database\Seeders;

use App\Models\FestivalEdition;
use App\Models\Lane;
use App\Models\Staff;
use App\Models\Timetable;
use App\Models\TimetableLane;
use App\Models\TimetableTask;
use App\Models\User;
use App\Repositories\Contracts\ScheduleRepositoryInterface;
use Illuminate\Database\Seeder;

class TimetableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (Lane::count() === 0) {
            $this->call(LaneSeeder::class);
        }

        if (FestivalEdition::count() === 0) {
            $this->call(FestivalEditionSeeder::class);
        }

        $edition2026 = FestivalEdition::where('year', 2026)->first();
        $edition2027 = FestivalEdition::where('year', 2027)->first();

        $admin = User::where('role', 'admin')->first() ?? User::factory()->create(['role' => 'admin']);

        $standardRoadPeriods = [
            [
                'label' => '通行止め',
                'status' => 'closed',
                'end_time' => '18:00',
                'start_time' => '10:00',
            ],
        ];

        $standardFestivalPeriods = [
            [
                'label' => '開催中',
                'status' => 'active',
                'end_time' => '17:00',
                'start_time' => '11:00',
            ],
        ];

        // =========================================================================
        // 1日目（第34回・第35回共通）担当班＆タスクテンプレート
        // =========================================================================
        $lanesDay1Template = [
            [
                'name' => '本部',
                'color' => 'slate',
                'icon' => '🏛️',
                'display_order' => 10,
                'lead_staff_id' => 1,
                'fixed_staff_ids' => [],
                'notes' => null,
            ],
            [
                'name' => 'カラーコーン',
                'parent_lane_name' => '本部',
                'color' => 'amber',
                'icon' => '🔺',
                'display_order' => 20,
                'lead_staff_id' => 33,
                'fixed_staff_ids' => [33],
                'notes' => null,
            ],
            [
                'name' => '給水設備',
                'parent_lane_name' => '本部',
                'color' => 'sky',
                'icon' => '🚰',
                'display_order' => 30,
                'lead_staff_id' => 6,
                'fixed_staff_ids' => [6, 37],
                'notes' => null,
            ],
            [
                'name' => '衛生',
                'parent_lane_name' => '本部',
                'color' => 'emerald',
                'icon' => '🚻',
                'display_order' => 40,
                'lead_staff_id' => 26,
                'fixed_staff_ids' => [26],
                'notes' => null,
            ],
            [
                'name' => '巡回',
                'parent_lane_name' => '本部',
                'color' => 'purple',
                'icon' => '🚨',
                'display_order' => 50,
                'lead_staff_id' => 43,
                'fixed_staff_ids' => [14, 43],
                'notes' => null,
            ],
            [
                'name' => 'キッズ村',
                'color' => 'pink',
                'icon' => '🎈',
                'display_order' => 60,
                'lead_staff_id' => 5,
                'fixed_staff_ids' => [5, 15],
                'notes' => null,
            ],
            [
                'name' => 'ちょうちん',
                'parent_lane_name' => '本部',
                'color' => 'red',
                'icon' => '🏮',
                'display_order' => 70,
                'lead_staff_id' => 35,
                'fixed_staff_ids' => [35, 39],
                'notes' => null,
            ],
            [
                'name' => 'ござ市',
                'color' => 'orange',
                'icon' => '🧺',
                'display_order' => 80,
                'lead_staff_id' => 22,
                'fixed_staff_ids' => [22, 35],
                'notes' => null,
            ],
            [
                'name' => '本陣',
                'parent_lane_name' => '本部',
                'color' => 'indigo',
                'icon' => '🏛️',
                'display_order' => 90,
                'lead_staff_id' => 19,
                'fixed_staff_ids' => [19, 20],
                'notes' => null,
            ],
            [
                'name' => '道路清掃',
                'parent_lane_name' => '本部',
                'color' => 'teal',
                'icon' => '🧹',
                'display_order' => 100,
                'lead_staff_id' => null,
                'fixed_staff_ids' => [],
                'notes' => null,
            ],
            [
                'name' => '直営店',
                'color' => 'indigo',
                'icon' => '🛒',
                'display_order' => 120,
                'lead_staff_id' => 28,
                'fixed_staff_ids' => [4, 28],
                'notes' => null,
            ],
            [
                'name' => '税務署ステージ',
                'color' => 'orange',
                'icon' => '🎤',
                'display_order' => 130,
                'lead_staff_id' => 13,
                'fixed_staff_ids' => [12, 13, 41, 44],
                'notes' => null,
            ],
            [
                'name' => '宿場くん/宿場ちゃん',
                'color' => 'red',
                'icon' => '🏃‍♂️',
                'display_order' => 140,
                'lead_staff_id' => 15,
                'fixed_staff_ids' => [10, 15, 23, 25, 32, 42],
                'notes' => null,
            ],
            [
                'name' => 'S&S',
                'color' => 'orange',
                'icon' => '🏛️',
                'display_order' => 170,
                'lead_staff_id' => 38,
                'fixed_staff_ids' => [38],
                'notes' => null,
            ],
            [
                'name' => '企業ブース',
                'color' => 'pink',
                'icon' => '🏢',
                'display_order' => 180,
                'lead_staff_id' => 24,
                'fixed_staff_ids' => [24],
                'notes' => null,
            ],
        ];

        $tasksDay1Template = [
            [
                'lane_name' => 'カラーコーン',
                'task_type' => 'spot',
                'title' => '全体ミーティング',
                'start_time' => '07:00:00',
                'end_time' => '07:30:00',
                'location' => '本陣',
                'content' => null,
                'required_people_count' => 1,
                'is_at_least' => true,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 33,
                        'role_description' => '班長',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => '給水設備',
                'task_type' => 'spot',
                'title' => '全体ミーティング',
                'start_time' => '07:00:00',
                'end_time' => '07:30:00',
                'location' => '本陣',
                'content' => null,
                'required_people_count' => 1,
                'is_at_least' => true,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 6,
                        'role_description' => '班長',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 18,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 28,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 37,
                        'role_description' => '固定スタッフ',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => '衛生',
                'task_type' => 'spot',
                'title' => '全体ミーティング',
                'start_time' => '07:00:00',
                'end_time' => '07:30:00',
                'location' => '本陣',
                'content' => null,
                'required_people_count' => 1,
                'is_at_least' => true,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 26,
                        'role_description' => '班長',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => '巡回',
                'task_type' => 'spot',
                'title' => '全体ミーティング',
                'start_time' => '07:00:00',
                'end_time' => '07:30:00',
                'location' => '本陣',
                'content' => null,
                'required_people_count' => 2,
                'is_at_least' => true,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 14,
                        'role_description' => '固定スタッフ',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 43,
                        'role_description' => '班長',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => 'S&S',
                'task_type' => 'spot',
                'title' => '全体ミーティング',
                'start_time' => '07:00:00',
                'end_time' => '07:30:00',
                'location' => null,
                'content' => null,
                'required_people_count' => 1,
                'is_at_least' => true,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 38,
                        'role_description' => '班長',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => 'キッズ村',
                'task_type' => 'spot',
                'title' => '全体ミーティング',
                'start_time' => '07:00:00',
                'end_time' => '07:30:00',
                'location' => '本陣',
                'content' => null,
                'required_people_count' => 0,
                'is_at_least' => false,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 5,
                        'role_description' => '班長',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 15,
                        'role_description' => '固定スタッフ',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => 'ちょうちん',
                'task_type' => 'spot',
                'title' => '全体ミーティング',
                'start_time' => '07:00:00',
                'end_time' => '07:30:00',
                'location' => '本陣',
                'content' => null,
                'required_people_count' => 0,
                'is_at_least' => false,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 35,
                        'role_description' => '班長',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 39,
                        'role_description' => '固定スタッフ',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => 'ござ市',
                'task_type' => 'spot',
                'title' => '全体ミーティング',
                'start_time' => '07:00:00',
                'end_time' => '07:30:00',
                'location' => '本陣',
                'content' => null,
                'required_people_count' => 0,
                'is_at_least' => false,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 22,
                        'role_description' => '班長',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 35,
                        'role_description' => '固定スタッフ',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => '本陣',
                'task_type' => 'spot',
                'title' => '全体ミーティング',
                'start_time' => '07:00:00',
                'end_time' => '07:30:00',
                'location' => '本陣',
                'content' => null,
                'required_people_count' => 0,
                'is_at_least' => false,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 19,
                        'role_description' => '班長',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 20,
                        'role_description' => '固定スタッフ',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => '道路清掃',
                'task_type' => 'spot',
                'title' => '全体ミーティング',
                'start_time' => '07:00:00',
                'end_time' => '07:30:00',
                'location' => '本陣',
                'content' => null,
                'required_people_count' => 0,
                'is_at_least' => false,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                ],
            ],
            [
                'lane_name' => '直営店',
                'task_type' => 'spot',
                'title' => '全体ミーティング',
                'start_time' => '07:00:00',
                'end_time' => '07:30:00',
                'location' => '本陣',
                'content' => null,
                'required_people_count' => 0,
                'is_at_least' => false,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 4,
                        'role_description' => '固定スタッフ',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 28,
                        'role_description' => '班長',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => '税務署ステージ',
                'task_type' => 'spot',
                'title' => '全体ミーティング',
                'start_time' => '07:00:00',
                'end_time' => '07:30:00',
                'location' => '本陣',
                'content' => null,
                'required_people_count' => 0,
                'is_at_least' => false,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 12,
                        'role_description' => '固定スタッフ',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 13,
                        'role_description' => '班長',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 41,
                        'role_description' => '固定スタッフ',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 44,
                        'role_description' => '固定スタッフ',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => '宿場くん/宿場ちゃん',
                'task_type' => 'spot',
                'title' => '全体ミーティング',
                'start_time' => '07:00:00',
                'end_time' => '07:30:00',
                'location' => '本陣',
                'content' => null,
                'required_people_count' => 0,
                'is_at_least' => false,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 10,
                        'role_description' => '固定スタッフ',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 15,
                        'role_description' => '班長',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 23,
                        'role_description' => '固定スタッフ',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 25,
                        'role_description' => '固定スタッフ',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 32,
                        'role_description' => '固定スタッフ',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 42,
                        'role_description' => '固定スタッフ',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => '企業ブース',
                'task_type' => 'spot',
                'title' => '全体ミーティング',
                'start_time' => '07:00:00',
                'end_time' => '07:30:00',
                'location' => '本陣',
                'content' => null,
                'required_people_count' => 1,
                'is_at_least' => true,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 24,
                        'role_description' => '班長',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => 'カラーコーン',
                'task_type' => 'spot',
                'title' => '班ミーティング',
                'start_time' => '07:30:00',
                'end_time' => '08:00:00',
                'location' => null,
                'content' => '出欠確認、申し合わせ',
                'required_people_count' => 1,
                'is_at_least' => true,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 33,
                        'role_description' => '班長',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => '給水設備',
                'task_type' => 'spot',
                'title' => '班ミーティング',
                'start_time' => '07:30:00',
                'end_time' => '08:00:00',
                'location' => null,
                'content' => '出欠確認、申し合わせ',
                'required_people_count' => 1,
                'is_at_least' => true,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 6,
                        'role_description' => '班長',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 18,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 28,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 37,
                        'role_description' => '固定スタッフ',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => '衛生',
                'task_type' => 'spot',
                'title' => '班ミーティング',
                'start_time' => '07:30:00',
                'end_time' => '08:00:00',
                'location' => null,
                'content' => '出欠確認、申し合わせ',
                'required_people_count' => 1,
                'is_at_least' => true,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 26,
                        'role_description' => '班長',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => '巡回',
                'task_type' => 'spot',
                'title' => '班ミーティング',
                'start_time' => '07:30:00',
                'end_time' => '08:00:00',
                'location' => null,
                'content' => '出欠確認、申し合わせ',
                'required_people_count' => 2,
                'is_at_least' => true,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 14,
                        'role_description' => '固定スタッフ',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 43,
                        'role_description' => '班長',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => 'S&S',
                'task_type' => 'routine',
                'title' => '管理・イベント運営',
                'start_time' => '07:30:00',
                'end_time' => '18:30:00',
                'location' => null,
                'content' => 'S&S建物内外の管理、主催イベントの運営を一任',
                'required_people_count' => 2,
                'is_at_least' => true,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 38,
                        'role_description' => '班長',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => 'ござ市',
                'task_type' => 'spot',
                'title' => '班ミーティング',
                'start_time' => '07:30:00',
                'end_time' => '08:00:00',
                'location' => null,
                'content' => null,
                'required_people_count' => 2,
                'is_at_least' => true,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 22,
                        'role_description' => '班長',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 35,
                        'role_description' => '固定スタッフ',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => '本陣',
                'task_type' => 'spot',
                'title' => '班ミーティング',
                'start_time' => '07:30:00',
                'end_time' => '08:00:00',
                'location' => null,
                'content' => null,
                'required_people_count' => 2,
                'is_at_least' => true,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 19,
                        'role_description' => '班長',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 20,
                        'role_description' => '固定スタッフ',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => 'カラーコーン',
                'task_type' => 'spot',
                'title' => '仮設置開始',
                'start_time' => '08:00:00',
                'end_time' => '10:00:00',
                'location' => null,
                'content' => '税務署前駐車場から各設置ポイントの通行の妨げにならない場所に設置',
                'required_people_count' => 3,
                'is_at_least' => true,
                'is_critical' => true,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 33,
                        'role_description' => '班長',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => '給水設備',
                'task_type' => 'spot',
                'title' => '準備',
                'start_time' => '08:00:00',
                'end_time' => '10:00:00',
                'location' => '税務署前駐車場',
                'content' => '石鹸、案内札、給排水ポリタンクの準備',
                'required_people_count' => 2,
                'is_at_least' => true,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 6,
                        'role_description' => '班長',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 18,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 28,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 37,
                        'role_description' => '固定スタッフ',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => '衛生',
                'task_type' => 'spot',
                'title' => '事前準備',
                'start_time' => '08:00:00',
                'end_time' => '10:00:00',
                'location' => null,
                'content' => 'ゴミ箱準備
① 名札設置
② 袋設置
③ ブルーシート設置',
                'required_people_count' => 4,
                'is_at_least' => true,
                'is_critical' => true,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 26,
                        'role_description' => '班長',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => 'ござ市',
                'task_type' => 'spot',
                'title' => '貸出機材準備',
                'start_time' => '08:00:00',
                'end_time' => '09:00:00',
                'location' => null,
                'content' => null,
                'required_people_count' => 2,
                'is_at_least' => true,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 22,
                        'role_description' => '班長',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 35,
                        'role_description' => '固定スタッフ',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => '本陣',
                'task_type' => 'spot',
                'title' => '仮設営',
                'start_time' => '08:00:00',
                'end_time' => '09:00:00',
                'location' => null,
                'content' => '駐車場内にテント設置。放送設備設置など。',
                'required_people_count' => 4,
                'is_at_least' => true,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 19,
                        'role_description' => '班長',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 20,
                        'role_description' => '固定スタッフ',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => '巡回',
                'task_type' => 'spot',
                'title' => '本陣前交通整理',
                'start_time' => '09:00:00',
                'end_time' => '09:30:00',
                'location' => '本陣',
                'content' => 'ござ市受付開始時の本陣前安全確保',
                'required_people_count' => 3,
                'is_at_least' => true,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 14,
                        'role_description' => '固定スタッフ',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 43,
                        'role_description' => '班長',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => '企業ブース',
                'task_type' => 'spot',
                'title' => '搬入対応',
                'start_time' => '09:00:00',
                'end_time' => '10:00:00',
                'location' => '長島駐車場（旧北川駐車場）',
                'content' => '企業ブース出展者の搬入対応・挨拶',
                'required_people_count' => 1,
                'is_at_least' => true,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 24,
                        'role_description' => '班長',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => 'ござ市',
                'task_type' => 'spot',
                'title' => '受付・機材貸出',
                'start_time' => '09:00:00',
                'end_time' => '10:00:00',
                'location' => null,
                'content' => null,
                'required_people_count' => 2,
                'is_at_least' => true,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 22,
                        'role_description' => '班長',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 35,
                        'role_description' => '固定スタッフ',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => '本陣',
                'task_type' => 'routine',
                'title' => '本陣業務',
                'start_time' => '09:00:00',
                'end_time' => '10:00:00',
                'location' => null,
                'content' => 'ござ市受付（出店料受領と出店許可証、領収書発行、貸出機材の案内など）',
                'required_people_count' => 2,
                'is_at_least' => true,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 19,
                        'role_description' => '班長',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 20,
                        'role_description' => '固定スタッフ',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => '巡回',
                'task_type' => 'routine',
                'title' => '巡回',
                'start_time' => '09:30:00',
                'end_time' => '10:30:00',
                'location' => null,
                'content' => '通行止め前後の安全確保',
                'required_people_count' => 3,
                'is_at_least' => true,
                'is_critical' => true,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 14,
                        'role_description' => '固定スタッフ',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 43,
                        'role_description' => '班長',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => 'カラーコーン',
                'task_type' => 'spot',
                'title' => '本設置開始',
                'start_time' => '10:00:00',
                'end_time' => '11:00:00',
                'location' => null,
                'content' => '重要度の高い支道出入り口から順に設置',
                'required_people_count' => 3,
                'is_at_least' => true,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 33,
                        'role_description' => '班長',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => '給水設備',
                'task_type' => 'spot',
                'title' => '設置',
                'start_time' => '10:00:00',
                'end_time' => '11:00:00',
                'location' => null,
                'content' => '機材の設置、動作確認',
                'required_people_count' => 4,
                'is_at_least' => true,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 6,
                        'role_description' => '班長',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 18,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 28,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 37,
                        'role_description' => '固定スタッフ',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => '衛生',
                'task_type' => 'spot',
                'title' => 'ゴミ箱配置',
                'start_time' => '10:00:00',
                'end_time' => '11:00:00',
                'location' => null,
                'content' => null,
                'required_people_count' => 4,
                'is_at_least' => false,
                'is_critical' => true,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 26,
                        'role_description' => '班長',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => '企業ブース',
                'task_type' => 'routine',
                'title' => '巡回・見回り',
                'start_time' => '10:00:00',
                'end_time' => '17:00:00',
                'location' => '長島駐車場（旧北川駐車場）',
                'content' => '浜銀駐車場（1時間に1回程度）企業ブース中心に全体見回り',
                'required_people_count' => 1,
                'is_at_least' => true,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 24,
                        'role_description' => '班長',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => 'ちょうちん',
                'task_type' => 'spot',
                'title' => '掲揚',
                'start_time' => '10:00:00',
                'end_time' => '11:00:00',
                'location' => null,
                'content' => 'ちょうちんの紐を結ぶ人
梯子を抑える人
通行人に注意喚起する人',
                'required_people_count' => 3,
                'is_at_least' => true,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 35,
                        'role_description' => '班長',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 39,
                        'role_description' => '固定スタッフ',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => 'ござ市',
                'task_type' => 'routine',
                'title' => '巡回',
                'start_time' => '10:00:00',
                'end_time' => '17:00:00',
                'location' => null,
                'content' => '出店違反の見回りなど',
                'required_people_count' => 2,
                'is_at_least' => true,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 22,
                        'role_description' => '班長',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 35,
                        'role_description' => '固定スタッフ',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => '本陣',
                'task_type' => 'spot',
                'title' => '本設営',
                'start_time' => '10:00:00',
                'end_time' => '10:30:00',
                'location' => null,
                'content' => 'テントを通りに移動',
                'required_people_count' => 4,
                'is_at_least' => true,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 19,
                        'role_description' => '班長',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 20,
                        'role_description' => '固定スタッフ',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => '本陣',
                'task_type' => 'routine',
                'title' => '本陣業務',
                'start_time' => '10:30:00',
                'end_time' => '17:00:00',
                'location' => null,
                'content' => '来場者対応、案内放送など',
                'required_people_count' => 2,
                'is_at_least' => true,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 19,
                        'role_description' => '班長',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 20,
                        'role_description' => '固定スタッフ',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => '給水設備',
                'task_type' => 'routine',
                'title' => '定期巡回',
                'start_time' => '11:00:00',
                'end_time' => '17:00:00',
                'location' => null,
                'content' => '給排水ポリタンクの交換など',
                'required_people_count' => 2,
                'is_at_least' => true,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 6,
                        'role_description' => '班長',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 18,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 28,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 37,
                        'role_description' => '固定スタッフ',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => '衛生',
                'task_type' => 'routine',
                'title' => 'ゴミ箱チェック',
                'start_time' => '11:00:00',
                'end_time' => '17:00:00',
                'location' => null,
                'content' => '① ゴミ圧縮、箸串回収
② ゴミ袋交換',
                'required_people_count' => 3,
                'is_at_least' => true,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 26,
                        'role_description' => '班長',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => '巡回',
                'task_type' => 'routine',
                'title' => '巡回',
                'start_time' => '11:00:00',
                'end_time' => '17:00:00',
                'location' => null,
                'content' => '定期巡回
① 私有地進入注意
② 路上のごみ拾い',
                'required_people_count' => 3,
                'is_at_least' => true,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 14,
                        'role_description' => '固定スタッフ',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 43,
                        'role_description' => '班長',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => 'カラーコーン',
                'task_type' => 'spot',
                'title' => '仮撤去開始',
                'start_time' => '17:00:00',
                'end_time' => '18:00:00',
                'location' => null,
                'content' => '優先度の低い順に可能な所から翌日の設置位置に近い拠点に撤去。',
                'required_people_count' => 2,
                'is_at_least' => true,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 33,
                        'role_description' => '班長',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => '給水設備',
                'task_type' => 'spot',
                'title' => '撤去開始・完全撤去',
                'start_time' => '17:00:00',
                'end_time' => '18:00:00',
                'location' => null,
                'content' => '稼働率の低いポイントから順次撤去。通行止め解除前には完全撤去。
2日目の設置ポイントを考慮して最寄りの拠点に機材を移動。',
                'required_people_count' => 4,
                'is_at_least' => true,
                'is_critical' => true,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 6,
                        'role_description' => '班長',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 18,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 28,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 37,
                        'role_description' => '固定スタッフ',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => '衛生',
                'task_type' => 'spot',
                'title' => '撤収作業',
                'start_time' => '17:00:00',
                'end_time' => '18:00:00',
                'location' => null,
                'content' => '① ゴミ箱回収（段階的に）
② ゴミ袋収集',
                'required_people_count' => 4,
                'is_at_least' => true,
                'is_critical' => true,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 26,
                        'role_description' => '班長',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => '企業ブース',
                'task_type' => 'spot',
                'title' => '搬出対応',
                'start_time' => '17:00:00',
                'end_time' => '18:30:00',
                'location' => '長島駐車場（旧北川駐車場）',
                'content' => '企業ブース出展者の搬出対応',
                'required_people_count' => 1,
                'is_at_least' => true,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 24,
                        'role_description' => '班長',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => 'ちょうちん',
                'task_type' => 'spot',
                'title' => '降納',
                'start_time' => '17:00:00',
                'end_time' => '18:00:00',
                'location' => null,
                'content' => null,
                'required_people_count' => 3,
                'is_at_least' => true,
                'is_critical' => true,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 35,
                        'role_description' => '班長',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 39,
                        'role_description' => '固定スタッフ',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => 'ござ市',
                'task_type' => 'spot',
                'title' => '貸出機材回収',
                'start_time' => '17:00:00',
                'end_time' => '18:00:00',
                'location' => null,
                'content' => '椅子・テーブル・テント・ウェイトの回収と夜間保管場所への移動',
                'required_people_count' => 2,
                'is_at_least' => true,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 22,
                        'role_description' => '班長',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 35,
                        'role_description' => '固定スタッフ',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => '本陣',
                'task_type' => 'spot',
                'title' => 'テント移動',
                'start_time' => '17:00:00',
                'end_time' => '18:00:00',
                'location' => null,
                'content' => '駐車場内にテントを移動。業務継続',
                'required_people_count' => 4,
                'is_at_least' => true,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 19,
                        'role_description' => '班長',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 20,
                        'role_description' => '固定スタッフ',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => '巡回',
                'task_type' => 'routine',
                'title' => '巡回',
                'start_time' => '17:30:00',
                'end_time' => '19:30:00',
                'location' => null,
                'content' => '通行止め解除前後の安全確保
① 解除前：ござ市出店者への注意呼びかけ
② 解除後：通行の安全注意呼びかけ',
                'required_people_count' => 3,
                'is_at_least' => true,
                'is_critical' => true,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 14,
                        'role_description' => '固定スタッフ',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 43,
                        'role_description' => '班長',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => 'カラーコーン',
                'task_type' => 'spot',
                'title' => '本撤去',
                'start_time' => '18:00:00',
                'end_time' => '19:00:00',
                'location' => null,
                'content' => '支道の出入り口など重要ポイントは確実に撤去。
翌日の設置位置に近い拠点に移動。
支道の出入り口など重要ポイントは確実に撤去。
翌日の設置位置に近い拠点に移動。',
                'required_people_count' => 3,
                'is_at_least' => true,
                'is_critical' => true,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 33,
                        'role_description' => '班長',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => '本陣',
                'task_type' => 'spot',
                'title' => '夜間保管準備',
                'start_time' => '18:00:00',
                'end_time' => '19:00:00',
                'location' => null,
                'content' => '2日目に使うものを盗難に注意して保管',
                'required_people_count' => 2,
                'is_at_least' => true,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 19,
                        'role_description' => '班長',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 20,
                        'role_description' => '固定スタッフ',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => '衛生',
                'task_type' => 'spot',
                'title' => '業者のごみ回収',
                'start_time' => '19:00:00',
                'end_time' => '19:30:00',
                'location' => null,
                'content' => 'ブルーシート洗浄',
                'required_people_count' => 6,
                'is_at_least' => true,
                'is_critical' => true,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 26,
                        'role_description' => '班長',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
        ];

        // =========================================================================
        // 2日目（第34回・第35回共通）担当班＆タスクテンプレート
        // =========================================================================
        $lanesDay2Template = [
            [
                'name' => '本部',
                'color' => 'slate',
                'icon' => '🏛️',
                'display_order' => 10,
                'lead_staff_id' => 1,
                'fixed_staff_ids' => [],
                'notes' => null,
            ],
            [
                'name' => 'カラーコーン',
                'parent_lane_name' => '本部',
                'color' => 'amber',
                'icon' => '🔺',
                'display_order' => 20,
                'lead_staff_id' => 33,
                'fixed_staff_ids' => [33],
                'notes' => null,
            ],
            [
                'name' => '給水設備',
                'parent_lane_name' => '本部',
                'color' => 'sky',
                'icon' => '🚰',
                'display_order' => 30,
                'lead_staff_id' => 6,
                'fixed_staff_ids' => [6, 37],
                'notes' => null,
            ],
            [
                'name' => '衛生',
                'parent_lane_name' => '本部',
                'color' => 'emerald',
                'icon' => '🚻',
                'display_order' => 40,
                'lead_staff_id' => 26,
                'fixed_staff_ids' => [26],
                'notes' => null,
            ],
            [
                'name' => '巡回',
                'parent_lane_name' => '本部',
                'color' => 'purple',
                'icon' => '🚨',
                'display_order' => 50,
                'lead_staff_id' => 43,
                'fixed_staff_ids' => [14, 43],
                'notes' => null,
            ],
            [
                'name' => 'キッズ村',
                'color' => 'pink',
                'icon' => '🎈',
                'display_order' => 60,
                'lead_staff_id' => 5,
                'fixed_staff_ids' => [5, 15],
                'notes' => null,
            ],
            [
                'name' => 'ちょうちん',
                'parent_lane_name' => '本部',
                'color' => 'red',
                'icon' => '🏮',
                'display_order' => 70,
                'lead_staff_id' => 35,
                'fixed_staff_ids' => [35, 39],
                'notes' => null,
            ],
            [
                'name' => 'ござ市',
                'color' => 'orange',
                'icon' => '🧺',
                'display_order' => 80,
                'lead_staff_id' => 22,
                'fixed_staff_ids' => [22, 35],
                'notes' => null,
            ],
            [
                'name' => '本陣',
                'parent_lane_name' => '本部',
                'color' => 'indigo',
                'icon' => '🏛️',
                'display_order' => 90,
                'lead_staff_id' => 19,
                'fixed_staff_ids' => [19, 20],
                'notes' => null,
            ],
            [
                'name' => '道路清掃',
                'parent_lane_name' => '本部',
                'color' => 'teal',
                'icon' => '🧹',
                'display_order' => 100,
                'lead_staff_id' => null,
                'fixed_staff_ids' => [],
                'notes' => null,
            ],
            [
                'name' => '直営店',
                'color' => 'indigo',
                'icon' => '🛒',
                'display_order' => 120,
                'lead_staff_id' => 28,
                'fixed_staff_ids' => [4, 28],
                'notes' => null,
            ],
            [
                'name' => '税務署ステージ',
                'color' => 'orange',
                'icon' => '🎤',
                'display_order' => 130,
                'lead_staff_id' => 13,
                'fixed_staff_ids' => [12, 13, 41, 44],
                'notes' => null,
            ],
            [
                'name' => '宿場くん/宿場ちゃん',
                'color' => 'red',
                'icon' => '🏃‍♂️',
                'display_order' => 140,
                'lead_staff_id' => 15,
                'fixed_staff_ids' => [10, 15, 23, 25, 32, 42],
                'notes' => null,
            ],
            [
                'name' => 'S&S',
                'color' => 'orange',
                'icon' => '🏛️',
                'display_order' => 170,
                'lead_staff_id' => 38,
                'fixed_staff_ids' => [38],
                'notes' => null,
            ],
            [
                'name' => '企業ブース',
                'color' => 'pink',
                'icon' => '🏢',
                'display_order' => 180,
                'lead_staff_id' => 24,
                'fixed_staff_ids' => [24],
                'notes' => null,
            ],
            [
                'name' => 'ステカン',
                'parent_lane_name' => '本部',
                'color' => 'yellow',
                'icon' => '🪧',
                'display_order' => 190,
                'lead_staff_id' => 8,
                'fixed_staff_ids' => [8, 12, 21],
                'notes' => null,
            ],
        ];

        $tasksDay2Template = [
            [
                'lane_name' => 'カラーコーン',
                'task_type' => 'spot',
                'title' => '全体ミーティング',
                'start_time' => '07:00:00',
                'end_time' => '07:30:00',
                'location' => '本陣',
                'content' => null,
                'required_people_count' => 0,
                'is_at_least' => false,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                ],
            ],
            [
                'lane_name' => '給水設備',
                'task_type' => 'spot',
                'title' => '全体ミーティング',
                'start_time' => '07:00:00',
                'end_time' => '07:30:00',
                'location' => '本陣',
                'content' => null,
                'required_people_count' => 0,
                'is_at_least' => false,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                ],
            ],
            [
                'lane_name' => '衛生',
                'task_type' => 'spot',
                'title' => '全体ミーティング',
                'start_time' => '07:00:00',
                'end_time' => '07:30:00',
                'location' => '本陣',
                'content' => null,
                'required_people_count' => 0,
                'is_at_least' => false,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                ],
            ],
            [
                'lane_name' => '巡回',
                'task_type' => 'spot',
                'title' => '全体ミーティング',
                'start_time' => '07:00:00',
                'end_time' => '07:30:00',
                'location' => '本陣',
                'content' => null,
                'required_people_count' => 0,
                'is_at_least' => false,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                ],
            ],
            [
                'lane_name' => 'S&S',
                'task_type' => 'spot',
                'title' => '全体ミーティング',
                'start_time' => '07:00:00',
                'end_time' => '07:30:00',
                'location' => null,
                'content' => null,
                'required_people_count' => 0,
                'is_at_least' => false,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                ],
            ],
            [
                'lane_name' => 'キッズ村',
                'task_type' => 'spot',
                'title' => '全体ミーティング',
                'start_time' => '07:00:00',
                'end_time' => '07:30:00',
                'location' => '本陣',
                'content' => null,
                'required_people_count' => 0,
                'is_at_least' => false,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                ],
            ],
            [
                'lane_name' => 'ちょうちん',
                'task_type' => 'spot',
                'title' => '全体ミーティング',
                'start_time' => '07:00:00',
                'end_time' => '07:30:00',
                'location' => '本陣',
                'content' => null,
                'required_people_count' => 0,
                'is_at_least' => false,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                ],
            ],
            [
                'lane_name' => 'ござ市',
                'task_type' => 'spot',
                'title' => '全体ミーティング',
                'start_time' => '07:00:00',
                'end_time' => '07:30:00',
                'location' => '本陣',
                'content' => null,
                'required_people_count' => 0,
                'is_at_least' => false,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                ],
            ],
            [
                'lane_name' => '本陣',
                'task_type' => 'spot',
                'title' => '全体ミーティング',
                'start_time' => '07:00:00',
                'end_time' => '07:30:00',
                'location' => '本陣',
                'content' => null,
                'required_people_count' => 0,
                'is_at_least' => false,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                ],
            ],
            [
                'lane_name' => '道路清掃',
                'task_type' => 'spot',
                'title' => '全体ミーティング',
                'start_time' => '07:00:00',
                'end_time' => '07:30:00',
                'location' => '本陣',
                'content' => null,
                'required_people_count' => 0,
                'is_at_least' => false,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                ],
            ],
            [
                'lane_name' => '直営店',
                'task_type' => 'spot',
                'title' => '全体ミーティング',
                'start_time' => '07:00:00',
                'end_time' => '07:30:00',
                'location' => '本陣',
                'content' => null,
                'required_people_count' => 0,
                'is_at_least' => false,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                ],
            ],
            [
                'lane_name' => '税務署ステージ',
                'task_type' => 'spot',
                'title' => '全体ミーティング',
                'start_time' => '07:00:00',
                'end_time' => '07:30:00',
                'location' => '本陣',
                'content' => null,
                'required_people_count' => 0,
                'is_at_least' => false,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                ],
            ],
            [
                'lane_name' => '宿場くん/宿場ちゃん',
                'task_type' => 'spot',
                'title' => '全体ミーティング',
                'start_time' => '07:00:00',
                'end_time' => '07:30:00',
                'location' => '本陣',
                'content' => null,
                'required_people_count' => 0,
                'is_at_least' => false,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                ],
            ],
            [
                'lane_name' => '企業ブース',
                'task_type' => 'spot',
                'title' => '全体ミーティング',
                'start_time' => '07:00:00',
                'end_time' => '07:30:00',
                'location' => '本陣',
                'content' => null,
                'required_people_count' => 0,
                'is_at_least' => false,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                ],
            ],
            [
                'lane_name' => 'カラーコーン',
                'task_type' => 'spot',
                'title' => '班ミーティング',
                'start_time' => '07:30:00',
                'end_time' => '08:00:00',
                'location' => null,
                'content' => '出欠確認、申し合わせ',
                'required_people_count' => 1,
                'is_at_least' => true,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 33,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => '給水設備',
                'task_type' => 'spot',
                'title' => '班ミーティング',
                'start_time' => '07:30:00',
                'end_time' => '08:00:00',
                'location' => null,
                'content' => '出欠確認、申し合わせ',
                'required_people_count' => 1,
                'is_at_least' => true,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 6,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => '衛生',
                'task_type' => 'spot',
                'title' => '班ミーティング',
                'start_time' => '07:30:00',
                'end_time' => '08:00:00',
                'location' => null,
                'content' => '出欠確認、申し合わせ',
                'required_people_count' => 1,
                'is_at_least' => true,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 26,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => '巡回',
                'task_type' => 'spot',
                'title' => '班ミーティング',
                'start_time' => '07:30:00',
                'end_time' => '08:00:00',
                'location' => null,
                'content' => '出欠確認、申し合わせ',
                'required_people_count' => 2,
                'is_at_least' => true,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 14,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 43,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => 'S&S',
                'task_type' => 'routine',
                'title' => '管理・イベント運営',
                'start_time' => '07:30:00',
                'end_time' => '18:30:00',
                'location' => null,
                'content' => 'S&S建物内外の管理、主催イベントの運営を一任',
                'required_people_count' => 2,
                'is_at_least' => true,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 38,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => 'ござ市',
                'task_type' => 'spot',
                'title' => '班ミーティング',
                'start_time' => '07:30:00',
                'end_time' => '08:00:00',
                'location' => null,
                'content' => null,
                'required_people_count' => 2,
                'is_at_least' => true,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 22,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 35,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => '本陣',
                'task_type' => 'spot',
                'title' => '班ミーティング',
                'start_time' => '07:30:00',
                'end_time' => '08:00:00',
                'location' => null,
                'content' => null,
                'required_people_count' => 2,
                'is_at_least' => true,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 19,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 20,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => 'カラーコーン',
                'task_type' => 'spot',
                'title' => '仮設置開始',
                'start_time' => '08:00:00',
                'end_time' => '10:00:00',
                'location' => null,
                'content' => '税務署前駐車場から各設置ポイントの通行の妨げにならない場所に設置',
                'required_people_count' => 3,
                'is_at_least' => true,
                'is_critical' => true,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 33,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => '給水設備',
                'task_type' => 'spot',
                'title' => '準備',
                'start_time' => '08:00:00',
                'end_time' => '10:00:00',
                'location' => '税務署前駐車場',
                'content' => '石鹸、案内札、給排水ポリタンクの準備',
                'required_people_count' => 2,
                'is_at_least' => true,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 6,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 37,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => '衛生',
                'task_type' => 'spot',
                'title' => '事前準備',
                'start_time' => '08:00:00',
                'end_time' => '10:00:00',
                'location' => null,
                'content' => 'ゴミ箱準備
① 名札設置
② 袋設置
③ ブルーシート設置',
                'required_people_count' => 4,
                'is_at_least' => true,
                'is_critical' => true,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 16,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 26,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 27,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => 'ござ市',
                'task_type' => 'spot',
                'title' => '貸出機材準備',
                'start_time' => '08:00:00',
                'end_time' => '09:00:00',
                'location' => null,
                'content' => null,
                'required_people_count' => 2,
                'is_at_least' => true,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 22,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 35,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => '本陣',
                'task_type' => 'spot',
                'title' => '仮設営',
                'start_time' => '08:00:00',
                'end_time' => '09:00:00',
                'location' => null,
                'content' => '駐車場内にテント設置。放送設備設置など。',
                'required_people_count' => 4,
                'is_at_least' => true,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 19,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => '巡回',
                'task_type' => 'spot',
                'title' => '本陣前交通整理',
                'start_time' => '09:00:00',
                'end_time' => '09:30:00',
                'location' => '本陣',
                'content' => 'ござ市受付開始時の本陣前安全確保',
                'required_people_count' => 3,
                'is_at_least' => true,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 14,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 43,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => '企業ブース',
                'task_type' => 'spot',
                'title' => '搬入対応',
                'start_time' => '09:00:00',
                'end_time' => '10:00:00',
                'location' => '長島駐車場（旧北川駐車場）',
                'content' => '企業ブース出展者の搬入対応・挨拶',
                'required_people_count' => 1,
                'is_at_least' => true,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 24,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => 'ござ市',
                'task_type' => 'spot',
                'title' => '受付・機材貸出',
                'start_time' => '09:00:00',
                'end_time' => '10:00:00',
                'location' => null,
                'content' => null,
                'required_people_count' => 2,
                'is_at_least' => true,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 19,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 20,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 22,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 35,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => '本陣',
                'task_type' => 'routine',
                'title' => '本陣業務',
                'start_time' => '09:00:00',
                'end_time' => '10:00:00',
                'location' => null,
                'content' => 'ござ市受付（出店料受領と出店許可証、領収書発行、貸出機材の案内など）',
                'required_people_count' => 2,
                'is_at_least' => true,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 19,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 20,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => '巡回',
                'task_type' => 'routine',
                'title' => '巡回',
                'start_time' => '09:30:00',
                'end_time' => '10:30:00',
                'location' => null,
                'content' => '通行止め前後の安全確保',
                'required_people_count' => 3,
                'is_at_least' => true,
                'is_critical' => true,
                'status' => 'not_started',
                'assignments' => [
                ],
            ],
            [
                'lane_name' => 'カラーコーン',
                'task_type' => 'spot',
                'title' => '本設置開始',
                'start_time' => '10:00:00',
                'end_time' => '11:00:00',
                'location' => null,
                'content' => '重要度の高い支道出入り口から順に設置',
                'required_people_count' => 3,
                'is_at_least' => true,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 33,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => '給水設備',
                'task_type' => 'spot',
                'title' => '設置',
                'start_time' => '10:00:00',
                'end_time' => '11:00:00',
                'location' => null,
                'content' => '機材の設置、動作確認',
                'required_people_count' => 4,
                'is_at_least' => true,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 6,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 37,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => '衛生',
                'task_type' => 'spot',
                'title' => 'ゴミ箱配置',
                'start_time' => '10:00:00',
                'end_time' => '11:00:00',
                'location' => null,
                'content' => null,
                'required_people_count' => 4,
                'is_at_least' => false,
                'is_critical' => true,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 16,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 26,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 27,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => '企業ブース',
                'task_type' => 'routine',
                'title' => '巡回・見回り',
                'start_time' => '10:00:00',
                'end_time' => '17:00:00',
                'location' => '長島駐車場（旧北川駐車場）',
                'content' => '浜銀駐車場（1時間に1回程度）企業ブース中心に全体見回り',
                'required_people_count' => 1,
                'is_at_least' => true,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 24,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => 'ちょうちん',
                'task_type' => 'spot',
                'title' => '掲揚',
                'start_time' => '10:00:00',
                'end_time' => '11:00:00',
                'location' => null,
                'content' => 'ちょうちんの紐を結ぶ人
梯子を抑える人
通行人に注意喚起する人',
                'required_people_count' => 3,
                'is_at_least' => true,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 35,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 39,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => 'ござ市',
                'task_type' => 'routine',
                'title' => '巡回',
                'start_time' => '10:00:00',
                'end_time' => '17:00:00',
                'location' => null,
                'content' => '出店違反の見回りなど',
                'required_people_count' => 2,
                'is_at_least' => true,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 22,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 35,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => '本陣',
                'task_type' => 'spot',
                'title' => '本設営',
                'start_time' => '10:00:00',
                'end_time' => '10:30:00',
                'location' => null,
                'content' => 'テントを通りに移動',
                'required_people_count' => 4,
                'is_at_least' => true,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 19,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => '本陣',
                'task_type' => 'routine',
                'title' => '本陣業務',
                'start_time' => '10:30:00',
                'end_time' => '17:00:00',
                'location' => null,
                'content' => '来場者対応、案内放送など',
                'required_people_count' => 2,
                'is_at_least' => true,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 19,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 20,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => '給水設備',
                'task_type' => 'routine',
                'title' => '定期巡回',
                'start_time' => '11:00:00',
                'end_time' => '17:00:00',
                'location' => null,
                'content' => '給排水ポリタンクの交換など',
                'required_people_count' => 2,
                'is_at_least' => true,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 6,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 37,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => '衛生',
                'task_type' => 'routine',
                'title' => 'ゴミ箱チェック',
                'start_time' => '11:00:00',
                'end_time' => '17:00:00',
                'location' => null,
                'content' => '① ゴミ圧縮、箸串回収
② ゴミ袋交換',
                'required_people_count' => 3,
                'is_at_least' => true,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 16,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 26,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 27,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => '巡回',
                'task_type' => 'routine',
                'title' => '巡回',
                'start_time' => '11:00:00',
                'end_time' => '17:00:00',
                'location' => null,
                'content' => '定期巡回
① 私有地進入注意
② 路上のごみ拾い',
                'required_people_count' => 3,
                'is_at_least' => true,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 14,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 43,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => 'カラーコーン',
                'task_type' => 'spot',
                'title' => '仮撤去開始',
                'start_time' => '17:00:00',
                'end_time' => '18:00:00',
                'location' => null,
                'content' => '優先度の低い順に可能な所から翌日の設置位置に近い拠点に撤去。',
                'required_people_count' => 2,
                'is_at_least' => true,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 33,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => '給水設備',
                'task_type' => 'spot',
                'title' => '撤去開始・完全撤去',
                'start_time' => '17:00:00',
                'end_time' => '18:00:00',
                'location' => null,
                'content' => '稼働率の低いポイントから順次撤去。通行止め解除前には完全撤去。
2日目の設置ポイントを考慮して最寄りの拠点に機材を移動。',
                'required_people_count' => 4,
                'is_at_least' => true,
                'is_critical' => true,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 6,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 37,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => '衛生',
                'task_type' => 'spot',
                'title' => '撤収作業',
                'start_time' => '17:00:00',
                'end_time' => '18:00:00',
                'location' => null,
                'content' => '① ゴミ箱回収（段階的に）
② ゴミ袋収集',
                'required_people_count' => 4,
                'is_at_least' => true,
                'is_critical' => true,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 16,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 26,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 27,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => '企業ブース',
                'task_type' => 'spot',
                'title' => '搬出対応',
                'start_time' => '17:00:00',
                'end_time' => '18:30:00',
                'location' => '長島駐車場（旧北川駐車場）',
                'content' => '企業ブース出展者の搬出対応',
                'required_people_count' => 1,
                'is_at_least' => true,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 24,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => 'ちょうちん',
                'task_type' => 'spot',
                'title' => '降納',
                'start_time' => '17:00:00',
                'end_time' => '18:00:00',
                'location' => null,
                'content' => null,
                'required_people_count' => 3,
                'is_at_least' => true,
                'is_critical' => true,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 35,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => 'ござ市',
                'task_type' => 'spot',
                'title' => '貸出機材回収',
                'start_time' => '17:00:00',
                'end_time' => '18:00:00',
                'location' => null,
                'content' => '椅子・テーブル・テント・ウェイトの回収と夜間保管場所への移動',
                'required_people_count' => 2,
                'is_at_least' => true,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 22,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 35,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => '本陣',
                'task_type' => 'spot',
                'title' => 'テント移動',
                'start_time' => '17:00:00',
                'end_time' => '18:00:00',
                'location' => null,
                'content' => '駐車場内にテントを移動。業務継続',
                'required_people_count' => 4,
                'is_at_least' => true,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 19,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => 'ステカン',
                'task_type' => 'spot',
                'title' => '撤収',
                'start_time' => '17:00:00',
                'end_time' => '18:00:00',
                'location' => null,
                'content' => '外回り撤去（要車両）
内回り撤去
ステカンはコミュニティに保管、ポスターは剥がして廃棄（プラダンは残したまま）',
                'required_people_count' => 4,
                'is_at_least' => true,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 8,
                        'role_description' => '班長',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 12,
                        'role_description' => '固定スタッフ',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 21,
                        'role_description' => '固定スタッフ',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => '巡回',
                'task_type' => 'routine',
                'title' => '巡回',
                'start_time' => '17:30:00',
                'end_time' => '19:30:00',
                'location' => null,
                'content' => '通行止め解除前後の安全確保
① 解除前：ござ市出店者への注意呼びかけ
② 解除後：通行の安全注意呼びかけ',
                'required_people_count' => 3,
                'is_at_least' => true,
                'is_critical' => true,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 14,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 43,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => 'カラーコーン',
                'task_type' => 'spot',
                'title' => '本撤去',
                'start_time' => '18:00:00',
                'end_time' => '19:00:00',
                'location' => null,
                'content' => '支道の出入り口など重要ポイントは確実に撤去。
翌日の設置位置に近い拠点に移動。
支道の出入り口など重要ポイントは確実に撤去。
翌日の設置位置に近い拠点に移動。',
                'required_people_count' => 3,
                'is_at_least' => true,
                'is_critical' => true,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 33,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => '本陣',
                'task_type' => 'spot',
                'title' => '夜間保管準備',
                'start_time' => '18:00:00',
                'end_time' => '19:00:00',
                'location' => null,
                'content' => '2日目に使うものを盗難に注意して保管',
                'required_people_count' => 2,
                'is_at_least' => true,
                'is_critical' => false,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 19,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
            [
                'lane_name' => '衛生',
                'task_type' => 'spot',
                'title' => '業者のごみ回収',
                'start_time' => '19:00:00',
                'end_time' => '19:30:00',
                'location' => null,
                'content' => 'ブルーシート洗浄',
                'required_people_count' => 6,
                'is_at_least' => true,
                'is_critical' => true,
                'status' => 'not_started',
                'assignments' => [
                    [
                        'staff_id' => 16,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 26,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                    [
                        'staff_id' => 27,
                        'role_description' => '一般担当',
                        'attendance_status' => 'assigned',
                    ],
                ],
            ],
        ];

        // =========================================================================
        // 1. 第34回保土ケ谷宿場まつり（1日目） - 2026-10-11
        // =========================================================================
        $timetable2026Day1 = Timetable::updateOrCreate(
            ['target_date' => '2026-10-11'],
            [
                'festival_edition_id' => $edition2026?->id,
                'name' => '第34回保土ケ谷宿場まつり（1日目）',
                'description' => null,
                'start_time' => '07:00:00',
                'end_time' => '20:00:00',
                'goza_reception_start_time' => '09:00:00',
                'status' => 'completed',
                'road_periods' => $standardRoadPeriods,
                'festival_periods' => $standardFestivalPeriods,
                'created_by' => $admin->id,
            ]
        );
        $this->seedTimetableWithLanesAndTasks($timetable2026Day1, $lanesDay1Template, $tasksDay1Template, false);

        // =========================================================================
        // 2. 第34回保土ケ谷宿場まつり（2日目） - 2026-10-12
        // =========================================================================
        $timetable2026Day2 = Timetable::updateOrCreate(
            ['target_date' => '2026-10-12'],
            [
                'festival_edition_id' => $edition2026?->id,
                'name' => '第34回保土ケ谷宿場まつり（2日目）',
                'description' => null,
                'start_time' => '08:00:00',
                'end_time' => '20:00:00',
                'goza_reception_start_time' => '09:00:00',
                'status' => 'completed',
                'road_periods' => $standardRoadPeriods,
                'festival_periods' => $standardFestivalPeriods,
                'created_by' => $admin->id,
            ]
        );
        $this->seedTimetableWithLanesAndTasks($timetable2026Day2, $lanesDay2Template, $tasksDay2Template, false);

        // =========================================================================
        // 3. 第35回保土ケ谷宿場まつり（1日目） - 2027-10-10
        // =========================================================================
        $timetable2027Day1 = Timetable::updateOrCreate(
            ['target_date' => '2027-10-10'],
            [
                'festival_edition_id' => $edition2027?->id,
                'name' => '第35回保土ケ谷宿場まつり（1日目）',
                'description' => null,
                'start_time' => '07:00:00',
                'end_time' => '20:00:00',
                'goza_reception_start_time' => '09:00:00',
                'status' => 'draft',
                'road_periods' => $standardRoadPeriods,
                'festival_periods' => $standardFestivalPeriods,
                'created_by' => $admin->id,
            ]
        );
        $this->seedTimetableWithLanesAndTasks($timetable2027Day1, $lanesDay1Template, $tasksDay1Template, true);

        // =========================================================================
        // 4. 第35回保土ケ谷宿場まつり（2日目） - 2027-10-11
        // =========================================================================
        $timetable2027Day2 = Timetable::updateOrCreate(
            ['target_date' => '2027-10-11'],
            [
                'festival_edition_id' => $edition2027?->id,
                'name' => '第35回保土ケ谷宿場まつり（2日目）',
                'description' => null,
                'start_time' => '08:00:00',
                'end_time' => '20:00:00',
                'goza_reception_start_time' => '09:00:00',
                'status' => 'draft',
                'road_periods' => $standardRoadPeriods,
                'festival_periods' => $standardFestivalPeriods,
                'created_by' => $admin->id,
            ]
        );
        $this->seedTimetableWithLanesAndTasks($timetable2027Day2, $lanesDay2Template, $tasksDay2Template, true);

        // シードされた全タイムテーブルをスケジュール管理（schedules）へ自動同期
        $scheduleRepository = app(ScheduleRepositoryInterface::class);
        foreach (Timetable::all() as $timetable) {
            $schedule = $scheduleRepository->syncForTimetable($timetable);
            if ($timetable->target_date?->format('Y') === '2027') {
                $scheduleRepository->update($schedule, ['staff_id' => 24]);
            }
        }
    }

    /**
     * 指定されたタイムテーブルに担当班・固定スタッフ・タスク・アサインをシードする
     *
     * @param  array<int, array<string, mixed>>  $lanesData
     * @param  array<int, array<string, mixed>>  $tasksData
     */
    private function seedTimetableWithLanesAndTasks(
        Timetable $timetable,
        array $lanesData,
        array $tasksData,
        bool $includeAssignments,
    ): void {
        $routineTitles = ['巡回', '定期巡回', '巡回・見回り', 'ゴミ箱チェック', '点検', '本陣業務', '管理・イベント運営'];
        $resolveTaskType = static fn (string $title): string => in_array($title, $routineTitles, true) ? 'routine' : 'spot';

        $lanes = [];
        foreach ($lanesData as $laneItem) {
            if (isset($laneItem['lead_staff_id']) && ! Staff::where('id', $laneItem['lead_staff_id'])->exists()) {
                $laneItem['lead_staff_id'] = null;
            }

            $master = Lane::where('name', $laneItem['name'])->firstOrFail();

            $timetableLane = TimetableLane::updateOrCreate(
                [
                    'timetable_id' => $timetable->id,
                    'lane_id' => $master->id,
                ],
                [
                    'parent_timetable_lane_id' => null,
                    'lead_staff_id' => $laneItem['lead_staff_id'],
                    'display_order' => $laneItem['display_order'],
                    'notes' => $laneItem['notes'],
                ]
            );

            $validFixedStaffIds = Staff::whereIn('id', $laneItem['fixed_staff_ids'])->pluck('id')->all();
            $timetableLane->fixedStaff()->sync($validFixedStaffIds);

            $lanes[$laneItem['name']] = $timetableLane;
        }

        // 2パス目: 同一運行日内の指揮系統（parent_timetable_lane_id）を解決・更新
        foreach ($lanesData as $laneItem) {
            $parentLaneName = $laneItem['parent_lane_name'] ?? null;
            $timetableLane = $lanes[$laneItem['name']];
            $parentId = ($parentLaneName !== null && isset($lanes[$parentLaneName]))
                ? $lanes[$parentLaneName]->id
                : null;

            if ($timetableLane->parent_timetable_lane_id !== $parentId) {
                $timetableLane->update(['parent_timetable_lane_id' => $parentId]);
            }
        }

        foreach ($tasksData as $taskData) {
            $timetableLane = $lanes[$taskData['lane_name']];

            $task = TimetableTask::updateOrCreate(
                [
                    'timetable_id' => $timetable->id,
                    'timetable_lane_id' => $timetableLane->id,
                    'title' => $taskData['title'],
                    'start_time' => $taskData['start_time'],
                ],
                [
                    'task_type' => $taskData['task_type'] ?? $resolveTaskType($taskData['title']),
                    'end_time' => $taskData['end_time'],
                    'location' => $taskData['location'],
                    'content' => $taskData['content'],
                    'required_people_count' => $taskData['required_people_count'],
                    'is_at_least' => $taskData['is_at_least'],
                    'is_critical' => $taskData['is_critical'],
                    'status' => $taskData['status'],
                ]
            );

            if (! $includeAssignments) {
                continue;
            }

            if (! empty($taskData['assignments'])) {
                foreach ($taskData['assignments'] as $assignData) {
                    if (Staff::where('id', $assignData['staff_id'])->exists()) {
                        $task->assignments()->updateOrCreate(
                            ['staff_id' => $assignData['staff_id']],
                            [
                                'role_description' => $assignData['role_description'],
                                'attendance_status' => $assignData['attendance_status'],
                            ]
                        );
                    }
                }
            } elseif (! array_key_exists('assignments', $taskData) && $timetableLane->lead_staff_id && Staff::where('id', $timetableLane->lead_staff_id)->exists()) {
                $task->assignments()->firstOrCreate(
                    ['staff_id' => $timetableLane->lead_staff_id],
                    [
                        'role_description' => '班長',
                        'attendance_status' => 'assigned',
                    ]
                );
            }
        }
    }
}
