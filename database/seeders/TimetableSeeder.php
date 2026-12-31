<?php

namespace Database\Seeders;

use App\Enums\SectionStaffRole;
use App\Models\EditionSection;
use App\Models\EditionSectionStaff;
use App\Models\FestivalEdition;
use App\Models\Section;
use App\Models\Staff;
use App\Models\Task;
use App\Models\TaskGroup;
use App\Models\Timetable;
use App\Models\User;
use Illuminate\Database\Seeder;

class TimetableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (Section::count() === 0) {
            $this->call(SectionSeeder::class);
        }

        if (TaskGroup::count() === 0) {
            $this->call(TaskGroupSeeder::class);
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
        // 開催回次（第34回・第35回共通）担当班体制テンプレート
        // =========================================================================
        $editionSectionsTemplate = [
            [
                'name' => '本部',
                'leader_staff_ids' => [1],
                'member_staff_ids' => [],
                'notes' => null,
            ],
            [
                'name' => 'カラーコーン',
                'leader_staff_ids' => [33],
                'member_staff_ids' => [33],
                'notes' => null,
            ],
            [
                'name' => '給水設備',
                'leader_staff_ids' => [6],
                'member_staff_ids' => [6, 37],
                'notes' => null,
            ],
            [
                'name' => '衛生',
                'leader_staff_ids' => [26],
                'member_staff_ids' => [26],
                'notes' => null,
            ],
            [
                'name' => '巡回',
                'leader_staff_ids' => [43],
                'member_staff_ids' => [14, 43],
                'notes' => null,
            ],
            [
                'name' => 'キッズ村',
                'leader_staff_ids' => [5],
                'member_staff_ids' => [5, 15],
                'notes' => null,
            ],
            [
                'name' => 'ちょうちん',
                'leader_staff_ids' => [35],
                'member_staff_ids' => [35, 39],
                'notes' => null,
            ],
            [
                'name' => 'ござ市',
                'leader_staff_ids' => [22],
                'member_staff_ids' => [22, 35],
                'notes' => null,
            ],
            [
                'name' => '本陣',
                'leader_staff_ids' => [19],
                'member_staff_ids' => [19, 20],
                'notes' => null,
            ],
            [
                'name' => '道路清掃',
                'leader_staff_ids' => [],
                'member_staff_ids' => [],
                'notes' => null,
            ],
            [
                'name' => '直営店',
                'leader_staff_ids' => [28],
                'member_staff_ids' => [4, 28],
                'notes' => null,
            ],
            [
                'name' => '税務署ステージ',
                'leader_staff_ids' => [13],
                'member_staff_ids' => [12, 13, 41, 44],
                'notes' => null,
            ],
            [
                'name' => '宿場くん/宿場ちゃん',
                'leader_staff_ids' => [15],
                'member_staff_ids' => [10, 15, 23, 25, 32, 42],
                'notes' => null,
            ],
            [
                'name' => 'S&S',
                'leader_staff_ids' => [38],
                'member_staff_ids' => [38],
                'notes' => null,
            ],
            [
                'name' => '企業ブース',
                'leader_staff_ids' => [24],
                'member_staff_ids' => [24],
                'notes' => null,
            ],
            [
                'name' => 'ステカン',
                'leader_staff_ids' => [8],
                'member_staff_ids' => [8, 12, 21],
                'notes' => null,
            ],
        ];

        $tasksDay1Template = [
            [
                'section_name' => 'カラーコーン',
                'task_type' => 'spot',
                'title' => '全体ミーティング',
                'start_time' => '07:00:00',
                'end_time' => '07:30:00',
                'location' => '本陣',
                'content' => null,
                'required_people_count' => 1,
                'is_at_least' => true,
                'is_critical' => false,
            ],
            [
                'section_name' => '給水設備',
                'task_type' => 'spot',
                'title' => '全体ミーティング',
                'start_time' => '07:00:00',
                'end_time' => '07:30:00',
                'location' => '本陣',
                'content' => null,
                'required_people_count' => 1,
                'is_at_least' => true,
                'is_critical' => false,
            ],
            [
                'section_name' => '衛生',
                'task_type' => 'spot',
                'title' => '全体ミーティング',
                'start_time' => '07:00:00',
                'end_time' => '07:30:00',
                'location' => '本陣',
                'content' => null,
                'required_people_count' => 1,
                'is_at_least' => true,
                'is_critical' => false,
            ],
            [
                'section_name' => '巡回',
                'task_type' => 'spot',
                'title' => '全体ミーティング',
                'start_time' => '07:00:00',
                'end_time' => '07:30:00',
                'location' => '本陣',
                'content' => null,
                'required_people_count' => 2,
                'is_at_least' => true,
                'is_critical' => false,
            ],
            [
                'section_name' => 'S&S',
                'task_type' => 'spot',
                'title' => '全体ミーティング',
                'start_time' => '07:00:00',
                'end_time' => '07:30:00',
                'location' => null,
                'content' => null,
                'required_people_count' => 1,
                'is_at_least' => true,
                'is_critical' => false,
            ],
            [
                'section_name' => 'キッズ村',
                'task_type' => 'spot',
                'title' => '全体ミーティング',
                'start_time' => '07:00:00',
                'end_time' => '07:30:00',
                'location' => '本陣',
                'content' => null,
                'required_people_count' => null,
                'is_at_least' => false,
                'is_critical' => false,
            ],
            [
                'section_name' => 'ちょうちん',
                'task_type' => 'spot',
                'title' => '全体ミーティング',
                'start_time' => '07:00:00',
                'end_time' => '07:30:00',
                'location' => '本陣',
                'content' => null,
                'required_people_count' => null,
                'is_at_least' => false,
                'is_critical' => false,
            ],
            [
                'section_name' => 'ござ市',
                'task_type' => 'spot',
                'title' => '全体ミーティング',
                'start_time' => '07:00:00',
                'end_time' => '07:30:00',
                'location' => '本陣',
                'content' => null,
                'required_people_count' => null,
                'is_at_least' => false,
                'is_critical' => false,
            ],
            [
                'section_name' => '本陣',
                'task_type' => 'spot',
                'title' => '全体ミーティング',
                'start_time' => '07:00:00',
                'end_time' => '07:30:00',
                'location' => '本陣',
                'content' => null,
                'required_people_count' => null,
                'is_at_least' => false,
                'is_critical' => false,
            ],
            [
                'section_name' => '道路清掃',
                'task_type' => 'spot',
                'title' => '全体ミーティング',
                'start_time' => '07:00:00',
                'end_time' => '07:30:00',
                'location' => '本陣',
                'content' => null,
                'required_people_count' => null,
                'is_at_least' => false,
                'is_critical' => false,
            ],
            [
                'section_name' => '直営店',
                'task_type' => 'spot',
                'title' => '全体ミーティング',
                'start_time' => '07:00:00',
                'end_time' => '07:30:00',
                'location' => '本陣',
                'content' => null,
                'required_people_count' => null,
                'is_at_least' => false,
                'is_critical' => false,
            ],
            [
                'section_name' => '税務署ステージ',
                'task_type' => 'spot',
                'title' => '全体ミーティング',
                'start_time' => '07:00:00',
                'end_time' => '07:30:00',
                'location' => '本陣',
                'content' => null,
                'required_people_count' => null,
                'is_at_least' => false,
                'is_critical' => false,
            ],
            [
                'section_name' => '宿場くん/宿場ちゃん',
                'task_type' => 'spot',
                'title' => '全体ミーティング',
                'start_time' => '07:00:00',
                'end_time' => '07:30:00',
                'location' => '本陣',
                'content' => null,
                'required_people_count' => null,
                'is_at_least' => false,
                'is_critical' => false,
            ],
            [
                'section_name' => '企業ブース',
                'task_type' => 'spot',
                'title' => '全体ミーティング',
                'start_time' => '07:00:00',
                'end_time' => '07:30:00',
                'location' => '本陣',
                'content' => null,
                'required_people_count' => 1,
                'is_at_least' => true,
                'is_critical' => false,
            ],
            [
                'section_name' => 'カラーコーン',
                'task_type' => 'spot',
                'title' => '班ミーティング',
                'start_time' => '07:30:00',
                'end_time' => '08:00:00',
                'location' => null,
                'content' => '出欠確認、申し合わせ',
                'required_people_count' => 1,
                'is_at_least' => true,
                'is_critical' => false,
            ],
            [
                'section_name' => '給水設備',
                'task_type' => 'spot',
                'title' => '班ミーティング',
                'start_time' => '07:30:00',
                'end_time' => '08:00:00',
                'location' => null,
                'content' => '出欠確認、申し合わせ',
                'required_people_count' => 1,
                'is_at_least' => true,
                'is_critical' => false,
            ],
            [
                'section_name' => '衛生',
                'task_type' => 'spot',
                'title' => '班ミーティング',
                'start_time' => '07:30:00',
                'end_time' => '08:00:00',
                'location' => null,
                'content' => '出欠確認、申し合わせ',
                'required_people_count' => 1,
                'is_at_least' => true,
                'is_critical' => false,
            ],
            [
                'section_name' => '巡回',
                'task_type' => 'spot',
                'title' => '班ミーティング',
                'start_time' => '07:30:00',
                'end_time' => '08:00:00',
                'location' => null,
                'content' => '出欠確認、申し合わせ',
                'required_people_count' => 2,
                'is_at_least' => true,
                'is_critical' => false,
            ],
            [
                'section_name' => 'S&S',
                'task_type' => 'routine',
                'title' => '管理・イベント運営',
                'start_time' => '07:30:00',
                'end_time' => '18:30:00',
                'location' => null,
                'content' => 'S&S建物内外の管理、主催イベントの運営を一任',
                'required_people_count' => 2,
                'is_at_least' => true,
                'is_critical' => false,
            ],
            [
                'section_name' => 'ござ市',
                'task_type' => 'spot',
                'title' => '班ミーティング',
                'start_time' => '07:30:00',
                'end_time' => '08:00:00',
                'location' => null,
                'content' => null,
                'required_people_count' => 2,
                'is_at_least' => true,
                'is_critical' => false,
            ],
            [
                'section_name' => '本陣',
                'task_type' => 'spot',
                'title' => '班ミーティング',
                'start_time' => '07:30:00',
                'end_time' => '08:00:00',
                'location' => null,
                'content' => null,
                'required_people_count' => 2,
                'is_at_least' => true,
                'is_critical' => false,
            ],
            [
                'section_name' => 'カラーコーン',
                'task_type' => 'spot',
                'title' => '仮設置開始',
                'start_time' => '08:00:00',
                'end_time' => '10:00:00',
                'location' => null,
                'content' => '税務署前駐車場から各設置ポイントの通行の妨げにならない場所に設置',
                'required_people_count' => 3,
                'is_at_least' => true,
                'is_critical' => true,
            ],
            [
                'section_name' => '給水設備',
                'task_type' => 'spot',
                'title' => '準備',
                'start_time' => '08:00:00',
                'end_time' => '10:00:00',
                'location' => '税務署前駐車場',
                'content' => '石鹸、案内札、給排水ポリタンクの準備',
                'required_people_count' => 2,
                'is_at_least' => true,
                'is_critical' => false,
            ],
            [
                'section_name' => '衛生',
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
            ],
            [
                'section_name' => 'ござ市',
                'task_type' => 'spot',
                'title' => '貸出機材準備',
                'start_time' => '08:00:00',
                'end_time' => '09:00:00',
                'location' => null,
                'content' => null,
                'required_people_count' => 2,
                'is_at_least' => true,
                'is_critical' => false,
            ],
            [
                'section_name' => '本陣',
                'task_type' => 'spot',
                'title' => '仮設営',
                'start_time' => '08:00:00',
                'end_time' => '09:00:00',
                'location' => null,
                'content' => '駐車場内にテント設置。放送設備設置など。',
                'required_people_count' => 4,
                'is_at_least' => true,
                'is_critical' => false,
            ],
            [
                'section_name' => '巡回',
                'task_type' => 'spot',
                'title' => '本陣前交通整理',
                'start_time' => '09:00:00',
                'end_time' => '09:30:00',
                'location' => '本陣',
                'content' => 'ござ市受付開始時の本陣前安全確保',
                'required_people_count' => 3,
                'is_at_least' => true,
                'is_critical' => false,
            ],
            [
                'section_name' => '企業ブース',
                'task_type' => 'spot',
                'title' => '搬入対応',
                'start_time' => '09:00:00',
                'end_time' => '10:00:00',
                'location' => '長島駐車場（旧北川駐車場）',
                'content' => '企業ブース出展者の搬入対応・挨拶',
                'required_people_count' => 1,
                'is_at_least' => true,
                'is_critical' => false,
            ],
            [
                'section_name' => 'ござ市',
                'task_type' => 'spot',
                'title' => '受付・機材貸出',
                'start_time' => '09:00:00',
                'end_time' => '10:00:00',
                'location' => null,
                'content' => null,
                'required_people_count' => 2,
                'is_at_least' => true,
                'is_critical' => false,
            ],
            [
                'section_name' => '本陣',
                'task_type' => 'routine',
                'title' => '本陣業務',
                'start_time' => '09:00:00',
                'end_time' => '10:00:00',
                'location' => null,
                'content' => 'ござ市受付（出店料受領と出店許可証、領収書発行、貸出機材の案内など）',
                'required_people_count' => 2,
                'is_at_least' => true,
                'is_critical' => false,
            ],
            [
                'section_name' => '巡回',
                'task_type' => 'routine',
                'title' => '巡回',
                'start_time' => '09:30:00',
                'end_time' => '10:30:00',
                'location' => null,
                'content' => '通行止め前後の安全確保',
                'required_people_count' => 3,
                'is_at_least' => true,
                'is_critical' => true,
            ],
            [
                'section_name' => 'カラーコーン',
                'task_type' => 'spot',
                'title' => '本設置開始',
                'start_time' => '10:00:00',
                'end_time' => '11:00:00',
                'location' => null,
                'content' => '重要度の高い支道出入り口から順に設置',
                'required_people_count' => 3,
                'is_at_least' => true,
                'is_critical' => false,
            ],
            [
                'section_name' => '給水設備',
                'task_type' => 'spot',
                'title' => '設置',
                'start_time' => '10:00:00',
                'end_time' => '11:00:00',
                'location' => null,
                'content' => '機材の設置、動作確認',
                'required_people_count' => 4,
                'is_at_least' => true,
                'is_critical' => false,
            ],
            [
                'section_name' => '衛生',
                'task_type' => 'spot',
                'title' => 'ゴミ箱配置',
                'start_time' => '10:00:00',
                'end_time' => '11:00:00',
                'location' => null,
                'content' => null,
                'required_people_count' => 4,
                'is_at_least' => false,
                'is_critical' => true,
            ],
            [
                'section_name' => '企業ブース',
                'task_type' => 'routine',
                'title' => '巡回・見回り',
                'start_time' => '10:00:00',
                'end_time' => '17:00:00',
                'location' => '長島駐車場（旧北川駐車場）',
                'content' => '浜銀駐車場（1時間に1回程度）企業ブース中心に全体見回り',
                'required_people_count' => 1,
                'is_at_least' => true,
                'is_critical' => false,
            ],
            [
                'section_name' => 'ちょうちん',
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
            ],
            [
                'section_name' => 'ござ市',
                'task_type' => 'routine',
                'title' => '巡回',
                'start_time' => '10:00:00',
                'end_time' => '17:00:00',
                'location' => null,
                'content' => '出店違反の見回りなど',
                'required_people_count' => 2,
                'is_at_least' => true,
                'is_critical' => false,
            ],
            [
                'section_name' => '本陣',
                'task_type' => 'spot',
                'title' => '本設営',
                'start_time' => '10:00:00',
                'end_time' => '10:30:00',
                'location' => null,
                'content' => 'テントを通りに移動',
                'required_people_count' => 4,
                'is_at_least' => true,
                'is_critical' => false,
            ],
            [
                'section_name' => '本陣',
                'task_type' => 'routine',
                'title' => '本陣業務',
                'start_time' => '10:30:00',
                'end_time' => '17:00:00',
                'location' => null,
                'content' => '来場者対応、案内放送など',
                'required_people_count' => 2,
                'is_at_least' => true,
                'is_critical' => false,
            ],
            [
                'section_name' => '給水設備',
                'task_type' => 'routine',
                'title' => '定期巡回',
                'start_time' => '11:00:00',
                'end_time' => '17:00:00',
                'location' => null,
                'content' => '給排水ポリタンクの交換など',
                'required_people_count' => 2,
                'is_at_least' => true,
                'is_critical' => false,
            ],
            [
                'section_name' => '衛生',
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
            ],
            [
                'section_name' => '巡回',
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
            ],
            [
                'section_name' => 'カラーコーン',
                'task_type' => 'spot',
                'title' => '仮撤去開始',
                'start_time' => '17:00:00',
                'end_time' => '18:00:00',
                'location' => null,
                'content' => '優先度の低い順に可能な所から翌日の設置位置に近い拠点に撤去。',
                'required_people_count' => 2,
                'is_at_least' => true,
                'is_critical' => false,
            ],
            [
                'section_name' => '給水設備',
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
            ],
            [
                'section_name' => '衛生',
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
            ],
            [
                'section_name' => '企業ブース',
                'task_type' => 'spot',
                'title' => '搬出対応',
                'start_time' => '17:00:00',
                'end_time' => '18:30:00',
                'location' => '長島駐車場（旧北川駐車場）',
                'content' => '企業ブース出展者の搬出対応',
                'required_people_count' => 1,
                'is_at_least' => true,
                'is_critical' => false,
            ],
            [
                'section_name' => 'ちょうちん',
                'task_type' => 'spot',
                'title' => '降納',
                'start_time' => '17:00:00',
                'end_time' => '18:00:00',
                'location' => null,
                'content' => null,
                'required_people_count' => 3,
                'is_at_least' => true,
                'is_critical' => true,
            ],
            [
                'section_name' => 'ござ市',
                'task_type' => 'spot',
                'title' => '貸出機材回収',
                'start_time' => '17:00:00',
                'end_time' => '18:00:00',
                'location' => null,
                'content' => '椅子・テーブル・テント・ウェイトの回収と夜間保管場所への移動',
                'required_people_count' => 2,
                'is_at_least' => true,
                'is_critical' => false,
            ],
            [
                'section_name' => '本陣',
                'task_type' => 'spot',
                'title' => 'テント移動',
                'start_time' => '17:00:00',
                'end_time' => '18:00:00',
                'location' => null,
                'content' => '駐車場内にテントを移動。業務継続',
                'required_people_count' => 4,
                'is_at_least' => true,
                'is_critical' => false,
            ],
            [
                'section_name' => '巡回',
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
            ],
            [
                'section_name' => 'カラーコーン',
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
            ],
            [
                'section_name' => '本陣',
                'task_type' => 'spot',
                'title' => '夜間保管準備',
                'start_time' => '18:00:00',
                'end_time' => '19:00:00',
                'location' => null,
                'content' => '2日目に使うものを盗難に注意して保管',
                'required_people_count' => 2,
                'is_at_least' => true,
                'is_critical' => false,
            ],
            [
                'section_name' => '衛生',
                'task_type' => 'spot',
                'title' => '業者のごみ回収',
                'start_time' => '19:00:00',
                'end_time' => '19:30:00',
                'location' => null,
                'content' => 'ブルーシート洗浄',
                'required_people_count' => 6,
                'is_at_least' => true,
                'is_critical' => true,
            ],
        ];

        // =========================================================================
        // 2日目（第34回・第35回共通）タスクテンプレート
        // =========================================================================

        $tasksDay2Template = [
            [
                'section_name' => 'カラーコーン',
                'task_type' => 'spot',
                'title' => '全体ミーティング',
                'start_time' => '07:00:00',
                'end_time' => '07:30:00',
                'location' => '本陣',
                'content' => null,
                'required_people_count' => null,
                'is_at_least' => false,
                'is_critical' => false,
            ],
            [
                'section_name' => '給水設備',
                'task_type' => 'spot',
                'title' => '全体ミーティング',
                'start_time' => '07:00:00',
                'end_time' => '07:30:00',
                'location' => '本陣',
                'content' => null,
                'required_people_count' => null,
                'is_at_least' => false,
                'is_critical' => false,
            ],
            [
                'section_name' => '衛生',
                'task_type' => 'spot',
                'title' => '全体ミーティング',
                'start_time' => '07:00:00',
                'end_time' => '07:30:00',
                'location' => '本陣',
                'content' => null,
                'required_people_count' => null,
                'is_at_least' => false,
                'is_critical' => false,
            ],
            [
                'section_name' => '巡回',
                'task_type' => 'spot',
                'title' => '全体ミーティング',
                'start_time' => '07:00:00',
                'end_time' => '07:30:00',
                'location' => '本陣',
                'content' => null,
                'required_people_count' => null,
                'is_at_least' => false,
                'is_critical' => false,
            ],
            [
                'section_name' => 'S&S',
                'task_type' => 'spot',
                'title' => '全体ミーティング',
                'start_time' => '07:00:00',
                'end_time' => '07:30:00',
                'location' => null,
                'content' => null,
                'required_people_count' => null,
                'is_at_least' => false,
                'is_critical' => false,
            ],
            [
                'section_name' => 'キッズ村',
                'task_type' => 'spot',
                'title' => '全体ミーティング',
                'start_time' => '07:00:00',
                'end_time' => '07:30:00',
                'location' => '本陣',
                'content' => null,
                'required_people_count' => null,
                'is_at_least' => false,
                'is_critical' => false,
            ],
            [
                'section_name' => 'ちょうちん',
                'task_type' => 'spot',
                'title' => '全体ミーティング',
                'start_time' => '07:00:00',
                'end_time' => '07:30:00',
                'location' => '本陣',
                'content' => null,
                'required_people_count' => null,
                'is_at_least' => false,
                'is_critical' => false,
            ],
            [
                'section_name' => 'ござ市',
                'task_type' => 'spot',
                'title' => '全体ミーティング',
                'start_time' => '07:00:00',
                'end_time' => '07:30:00',
                'location' => '本陣',
                'content' => null,
                'required_people_count' => null,
                'is_at_least' => false,
                'is_critical' => false,
            ],
            [
                'section_name' => '本陣',
                'task_type' => 'spot',
                'title' => '全体ミーティング',
                'start_time' => '07:00:00',
                'end_time' => '07:30:00',
                'location' => '本陣',
                'content' => null,
                'required_people_count' => null,
                'is_at_least' => false,
                'is_critical' => false,
            ],
            [
                'section_name' => '道路清掃',
                'task_type' => 'spot',
                'title' => '全体ミーティング',
                'start_time' => '07:00:00',
                'end_time' => '07:30:00',
                'location' => '本陣',
                'content' => null,
                'required_people_count' => null,
                'is_at_least' => false,
                'is_critical' => false,
            ],
            [
                'section_name' => '直営店',
                'task_type' => 'spot',
                'title' => '全体ミーティング',
                'start_time' => '07:00:00',
                'end_time' => '07:30:00',
                'location' => '本陣',
                'content' => null,
                'required_people_count' => null,
                'is_at_least' => false,
                'is_critical' => false,
            ],
            [
                'section_name' => '税務署ステージ',
                'task_type' => 'spot',
                'title' => '全体ミーティング',
                'start_time' => '07:00:00',
                'end_time' => '07:30:00',
                'location' => '本陣',
                'content' => null,
                'required_people_count' => null,
                'is_at_least' => false,
                'is_critical' => false,
            ],
            [
                'section_name' => '宿場くん/宿場ちゃん',
                'task_type' => 'spot',
                'title' => '全体ミーティング',
                'start_time' => '07:00:00',
                'end_time' => '07:30:00',
                'location' => '本陣',
                'content' => null,
                'required_people_count' => null,
                'is_at_least' => false,
                'is_critical' => false,
            ],
            [
                'section_name' => '企業ブース',
                'task_type' => 'spot',
                'title' => '全体ミーティング',
                'start_time' => '07:00:00',
                'end_time' => '07:30:00',
                'location' => '本陣',
                'content' => null,
                'required_people_count' => null,
                'is_at_least' => false,
                'is_critical' => false,
            ],
            [
                'section_name' => 'カラーコーン',
                'task_type' => 'spot',
                'title' => '班ミーティング',
                'start_time' => '07:30:00',
                'end_time' => '08:00:00',
                'location' => null,
                'content' => '出欠確認、申し合わせ',
                'required_people_count' => 1,
                'is_at_least' => true,
                'is_critical' => false,
            ],
            [
                'section_name' => '給水設備',
                'task_type' => 'spot',
                'title' => '班ミーティング',
                'start_time' => '07:30:00',
                'end_time' => '08:00:00',
                'location' => null,
                'content' => '出欠確認、申し合わせ',
                'required_people_count' => 1,
                'is_at_least' => true,
                'is_critical' => false,
            ],
            [
                'section_name' => '衛生',
                'task_type' => 'spot',
                'title' => '班ミーティング',
                'start_time' => '07:30:00',
                'end_time' => '08:00:00',
                'location' => null,
                'content' => '出欠確認、申し合わせ',
                'required_people_count' => 1,
                'is_at_least' => true,
                'is_critical' => false,
            ],
            [
                'section_name' => '巡回',
                'task_type' => 'spot',
                'title' => '班ミーティング',
                'start_time' => '07:30:00',
                'end_time' => '08:00:00',
                'location' => null,
                'content' => '出欠確認、申し合わせ',
                'required_people_count' => 2,
                'is_at_least' => true,
                'is_critical' => false,
            ],
            [
                'section_name' => 'S&S',
                'task_type' => 'routine',
                'title' => '管理・イベント運営',
                'start_time' => '07:30:00',
                'end_time' => '18:30:00',
                'location' => null,
                'content' => 'S&S建物内外の管理、主催イベントの運営を一任',
                'required_people_count' => 2,
                'is_at_least' => true,
                'is_critical' => false,
            ],
            [
                'section_name' => 'ござ市',
                'task_type' => 'spot',
                'title' => '班ミーティング',
                'start_time' => '07:30:00',
                'end_time' => '08:00:00',
                'location' => null,
                'content' => null,
                'required_people_count' => 2,
                'is_at_least' => true,
                'is_critical' => false,
            ],
            [
                'section_name' => '本陣',
                'task_type' => 'spot',
                'title' => '班ミーティング',
                'start_time' => '07:30:00',
                'end_time' => '08:00:00',
                'location' => null,
                'content' => null,
                'required_people_count' => 2,
                'is_at_least' => true,
                'is_critical' => false,
            ],
            [
                'section_name' => 'カラーコーン',
                'task_type' => 'spot',
                'title' => '仮設置開始',
                'start_time' => '08:00:00',
                'end_time' => '10:00:00',
                'location' => null,
                'content' => '税務署前駐車場から各設置ポイントの通行の妨げにならない場所に設置',
                'required_people_count' => 3,
                'is_at_least' => true,
                'is_critical' => true,
            ],
            [
                'section_name' => '給水設備',
                'task_type' => 'spot',
                'title' => '準備',
                'start_time' => '08:00:00',
                'end_time' => '10:00:00',
                'location' => '税務署前駐車場',
                'content' => '石鹸、案内札、給排水ポリタンクの準備',
                'required_people_count' => 2,
                'is_at_least' => true,
                'is_critical' => false,
            ],
            [
                'section_name' => '衛生',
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
            ],
            [
                'section_name' => 'ござ市',
                'task_type' => 'spot',
                'title' => '貸出機材準備',
                'start_time' => '08:00:00',
                'end_time' => '09:00:00',
                'location' => null,
                'content' => null,
                'required_people_count' => 2,
                'is_at_least' => true,
                'is_critical' => false,
            ],
            [
                'section_name' => '本陣',
                'task_type' => 'spot',
                'title' => '仮設営',
                'start_time' => '08:00:00',
                'end_time' => '09:00:00',
                'location' => null,
                'content' => '駐車場内にテント設置。放送設備設置など。',
                'required_people_count' => 4,
                'is_at_least' => true,
                'is_critical' => false,
            ],
            [
                'section_name' => '巡回',
                'task_type' => 'spot',
                'title' => '本陣前交通整理',
                'start_time' => '09:00:00',
                'end_time' => '09:30:00',
                'location' => '本陣',
                'content' => 'ござ市受付開始時の本陣前安全確保',
                'required_people_count' => 3,
                'is_at_least' => true,
                'is_critical' => false,
            ],
            [
                'section_name' => '企業ブース',
                'task_type' => 'spot',
                'title' => '搬入対応',
                'start_time' => '09:00:00',
                'end_time' => '10:00:00',
                'location' => '長島駐車場（旧北川駐車場）',
                'content' => '企業ブース出展者の搬入対応・挨拶',
                'required_people_count' => 1,
                'is_at_least' => true,
                'is_critical' => false,
            ],
            [
                'section_name' => 'ござ市',
                'task_type' => 'spot',
                'title' => '受付・機材貸出',
                'start_time' => '09:00:00',
                'end_time' => '10:00:00',
                'location' => null,
                'content' => null,
                'required_people_count' => 2,
                'is_at_least' => true,
                'is_critical' => false,
            ],
            [
                'section_name' => '本陣',
                'task_type' => 'routine',
                'title' => '本陣業務',
                'start_time' => '09:00:00',
                'end_time' => '10:00:00',
                'location' => null,
                'content' => 'ござ市受付（出店料受領と出店許可証、領収書発行、貸出機材の案内など）',
                'required_people_count' => 2,
                'is_at_least' => true,
                'is_critical' => false,
            ],
            [
                'section_name' => '巡回',
                'task_type' => 'routine',
                'title' => '巡回',
                'start_time' => '09:30:00',
                'end_time' => '10:30:00',
                'location' => null,
                'content' => '通行止め前後の安全確保',
                'required_people_count' => 3,
                'is_at_least' => true,
                'is_critical' => true,
            ],
            [
                'section_name' => 'カラーコーン',
                'task_type' => 'spot',
                'title' => '本設置開始',
                'start_time' => '10:00:00',
                'end_time' => '11:00:00',
                'location' => null,
                'content' => '重要度の高い支道出入り口から順に設置',
                'required_people_count' => 3,
                'is_at_least' => true,
                'is_critical' => false,
            ],
            [
                'section_name' => '給水設備',
                'task_type' => 'spot',
                'title' => '設置',
                'start_time' => '10:00:00',
                'end_time' => '11:00:00',
                'location' => null,
                'content' => '機材の設置、動作確認',
                'required_people_count' => 4,
                'is_at_least' => true,
                'is_critical' => false,
            ],
            [
                'section_name' => '衛生',
                'task_type' => 'spot',
                'title' => 'ゴミ箱配置',
                'start_time' => '10:00:00',
                'end_time' => '11:00:00',
                'location' => null,
                'content' => null,
                'required_people_count' => 4,
                'is_at_least' => false,
                'is_critical' => true,
            ],
            [
                'section_name' => '企業ブース',
                'task_type' => 'routine',
                'title' => '巡回・見回り',
                'start_time' => '10:00:00',
                'end_time' => '17:00:00',
                'location' => '長島駐車場（旧北川駐車場）',
                'content' => '浜銀駐車場（1時間に1回程度）企業ブース中心に全体見回り',
                'required_people_count' => 1,
                'is_at_least' => true,
                'is_critical' => false,
            ],
            [
                'section_name' => 'ちょうちん',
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
            ],
            [
                'section_name' => 'ござ市',
                'task_type' => 'routine',
                'title' => '巡回',
                'start_time' => '10:00:00',
                'end_time' => '17:00:00',
                'location' => null,
                'content' => '出店違反の見回りなど',
                'required_people_count' => 2,
                'is_at_least' => true,
                'is_critical' => false,
            ],
            [
                'section_name' => '本陣',
                'task_type' => 'spot',
                'title' => '本設営',
                'start_time' => '10:00:00',
                'end_time' => '10:30:00',
                'location' => null,
                'content' => 'テントを通りに移動',
                'required_people_count' => 4,
                'is_at_least' => true,
                'is_critical' => false,
            ],
            [
                'section_name' => '本陣',
                'task_type' => 'routine',
                'title' => '本陣業務',
                'start_time' => '10:30:00',
                'end_time' => '17:00:00',
                'location' => null,
                'content' => '来場者対応、案内放送など',
                'required_people_count' => 2,
                'is_at_least' => true,
                'is_critical' => false,
            ],
            [
                'section_name' => '給水設備',
                'task_type' => 'routine',
                'title' => '定期巡回',
                'start_time' => '11:00:00',
                'end_time' => '17:00:00',
                'location' => null,
                'content' => '給排水ポリタンクの交換など',
                'required_people_count' => 2,
                'is_at_least' => true,
                'is_critical' => false,
            ],
            [
                'section_name' => '衛生',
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
            ],
            [
                'section_name' => '巡回',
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
            ],
            [
                'section_name' => 'カラーコーン',
                'task_type' => 'spot',
                'title' => '仮撤去開始',
                'start_time' => '17:00:00',
                'end_time' => '18:00:00',
                'location' => null,
                'content' => '優先度の低い順に可能な所から翌日の設置位置に近い拠点に撤去。',
                'required_people_count' => 2,
                'is_at_least' => true,
                'is_critical' => false,
            ],
            [
                'section_name' => '給水設備',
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
            ],
            [
                'section_name' => '衛生',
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
            ],
            [
                'section_name' => '企業ブース',
                'task_type' => 'spot',
                'title' => '搬出対応',
                'start_time' => '17:00:00',
                'end_time' => '18:30:00',
                'location' => '長島駐車場（旧北川駐車場）',
                'content' => '企業ブース出展者の搬出対応',
                'required_people_count' => 1,
                'is_at_least' => true,
                'is_critical' => false,
            ],
            [
                'section_name' => 'ちょうちん',
                'task_type' => 'spot',
                'title' => '降納',
                'start_time' => '17:00:00',
                'end_time' => '18:00:00',
                'location' => null,
                'content' => null,
                'required_people_count' => 3,
                'is_at_least' => true,
                'is_critical' => true,
            ],
            [
                'section_name' => 'ござ市',
                'task_type' => 'spot',
                'title' => '貸出機材回収',
                'start_time' => '17:00:00',
                'end_time' => '18:00:00',
                'location' => null,
                'content' => '椅子・テーブル・テント・ウェイトの回収と夜間保管場所への移動',
                'required_people_count' => 2,
                'is_at_least' => true,
                'is_critical' => false,
            ],
            [
                'section_name' => '本陣',
                'task_type' => 'spot',
                'title' => 'テント移動',
                'start_time' => '17:00:00',
                'end_time' => '18:00:00',
                'location' => null,
                'content' => '駐車場内にテントを移動。業務継続',
                'required_people_count' => 4,
                'is_at_least' => true,
                'is_critical' => false,
            ],
            [
                'section_name' => 'ステカン',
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
            ],
            [
                'section_name' => '巡回',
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
            ],
            [
                'section_name' => 'カラーコーン',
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
            ],
            [
                'section_name' => '本陣',
                'task_type' => 'spot',
                'title' => '夜間保管準備',
                'start_time' => '18:00:00',
                'end_time' => '19:00:00',
                'location' => null,
                'content' => '2日目に使うものを盗難に注意して保管',
                'required_people_count' => 2,
                'is_at_least' => true,
                'is_critical' => false,
            ],
            [
                'section_name' => '衛生',
                'task_type' => 'spot',
                'title' => '業者のごみ回収',
                'start_time' => '19:00:00',
                'end_time' => '19:30:00',
                'location' => null,
                'content' => 'ブルーシート洗浄',
                'required_people_count' => 6,
                'is_at_least' => true,
                'is_critical' => true,
            ],
        ];

        // =========================================================================
        // 開催回次別 担当班体制のシード（第34回・第35回それぞれ1回ずつ）
        // =========================================================================
        if ($edition2026 !== null) {
            $this->seedEditionSections($edition2026, $editionSectionsTemplate);
        }
        if ($edition2027 !== null) {
            $this->seedEditionSections($edition2027, $editionSectionsTemplate);
        }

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
                'road_periods' => $standardRoadPeriods,
                'festival_periods' => $standardFestivalPeriods,
                'created_by' => $admin->id,
            ]
        );
        $this->seedTasksForTimetable($timetable2026Day1, $tasksDay1Template);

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
                'road_periods' => $standardRoadPeriods,
                'festival_periods' => $standardFestivalPeriods,
                'created_by' => $admin->id,
            ]
        );
        $this->seedTasksForTimetable($timetable2026Day2, $tasksDay2Template);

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
                'road_periods' => $standardRoadPeriods,
                'festival_periods' => $standardFestivalPeriods,
                'created_by' => $admin->id,
            ]
        );
        $this->seedTasksForTimetable($timetable2027Day1, $tasksDay1Template);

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
                'road_periods' => $standardRoadPeriods,
                'festival_periods' => $standardFestivalPeriods,
                'created_by' => $admin->id,
            ]
        );
        $this->seedTasksForTimetable($timetable2027Day2, $tasksDay2Template);
    }

    /**
     * 開催回次別の担当班体制・班長・固定スタッフをシードする
     *
     * @param  array<int, array<string, mixed>>  $sectionsData
     */
    private function seedEditionSections(FestivalEdition $edition, array $sectionsData): void
    {
        foreach ($sectionsData as $sectionItem) {
            $validLeaderStaffIds = Staff::whereIn('id', $sectionItem['leader_staff_ids'] ?? [])
                ->pluck('id')
                ->map(static fn ($id): int => (int) $id)
                ->unique()
                ->values()
                ->all();

            $master = Section::where('name', $sectionItem['name'])->firstOrFail();

            $editionSection = EditionSection::updateOrCreate(
                [
                    'festival_edition_id' => $edition->id,
                    'section_id' => $master->id,
                ],
                [
                    'meeting_point' => $sectionItem['meeting_point'] ?? null,
                    'notes' => $sectionItem['notes'],
                ]
            );

            $validMemberStaffIds = Staff::whereIn('id', $sectionItem['member_staff_ids'])
                ->pluck('id')
                ->map(static fn ($id): int => (int) $id)
                ->reject(static fn (int $id): bool => in_array($id, $validLeaderStaffIds, true))
                ->values()
                ->all();

            $desiredStaffIds = array_values(array_unique(array_merge($validLeaderStaffIds, $validMemberStaffIds)));

            EditionSectionStaff::query()
                ->where('edition_section_id', $editionSection->id)
                ->where('is_day_of', false)
                ->whereNull('target_date')
                ->whereNotIn('staff_id', $desiredStaffIds)
                ->delete();

            foreach ($validLeaderStaffIds as $leaderStaffId) {
                EditionSectionStaff::updateOrCreate(
                    [
                        'edition_section_id' => $editionSection->id,
                        'staff_id' => $leaderStaffId,
                        'target_date' => null,
                    ],
                    [
                        'role' => SectionStaffRole::Leader->value,
                        'is_day_of' => false,
                        'is_fixed' => false,
                    ]
                );
            }

            foreach ($validMemberStaffIds as $staffId) {
                EditionSectionStaff::updateOrCreate(
                    [
                        'edition_section_id' => $editionSection->id,
                        'staff_id' => $staffId,
                        'target_date' => null,
                    ],
                    [
                        'role' => SectionStaffRole::Member->value,
                        'is_day_of' => false,
                        'is_fixed' => false,
                    ]
                );
            }
        }
    }

    /**
     * 指定されたタイムテーブル対象日にタスクをシードする
     *
     * @param  array<int, array<string, mixed>>  $tasksData
     */
    private function seedTasksForTimetable(
        Timetable $timetable,
        array $tasksData,
    ): void {
        $routineTitles = ['巡回', '定期巡回', '巡回・見回り', 'ゴミ箱チェック', '点検', '本陣業務', '管理・イベント運営'];
        $resolveTaskType = static fn (string $title): string => in_array($title, $routineTitles, true) ? 'routine' : 'spot';

        $dateStr = $timetable->target_date?->toDateString() ?? '';

        foreach ($tasksData as $taskData) {
            $groupName = (string) $taskData['section_name'];
            $taskGroup = TaskGroup::where('name', $groupName)->firstOrFail();

            $startTime = strlen((string) $taskData['start_time']) === 5
                ? $taskData['start_time'].':00'
                : (string) $taskData['start_time'];
            $endTime = strlen((string) $taskData['end_time']) === 5
                ? $taskData['end_time'].':00'
                : (string) $taskData['end_time'];

            $startAt = "{$dateStr} {$startTime}";
            $endAt = "{$dateStr} {$endTime}";

            Task::updateOrCreate(
                [
                    'task_group_id' => $taskGroup->id,
                    'title' => $taskData['title'],
                    'start_at' => $startAt,
                ],
                [
                    'task_type' => $taskData['task_type'] ?? $resolveTaskType($taskData['title']),
                    'end_at' => $endAt,
                    'location' => $taskData['location'],
                    'content' => $taskData['content'],
                    'required_people_count' => $taskData['required_people_count'] ?? null,
                    'is_at_least' => ($taskData['required_people_count'] ?? null) !== null ? (bool) ($taskData['is_at_least'] ?? false) : false,
                    'is_critical' => $taskData['is_critical'],
                ]
            );
        }
    }
}
