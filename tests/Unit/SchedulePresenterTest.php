<?php

namespace Tests\Unit;

use App\Enums\ScheduleCategory;
use App\Models\Schedule;
use App\Presenters\SchedulePresenter;
use Tests\TestCase;

class SchedulePresenterTest extends TestCase
{
    /**
     * 日付未設定時のpdfDateおよびpdfTimeの挙動検証
     */
    public function test_pdf_date_and_time_without_dates(): void
    {
        $schedule = new Schedule([
            'start_date' => null,
            'end_date' => null,
            'start_time' => null,
            'end_time' => null,
        ]);

        $presenter = new SchedulePresenter($schedule);

        $this->assertSame('-', $presenter->pdfDate());
        $this->assertSame('-', $presenter->pdfTime());
    }

    /**
     * 単日開催・時間帯ありのpdfDateおよびpdfTimeの挙動検証
     */
    public function test_pdf_date_and_time_single_day_with_time_range(): void
    {
        $schedule = new Schedule([
            'start_date' => '2027-01-10', // 日曜日
            'end_date' => null,
            'start_time' => '18:00:00',
            'end_time' => '20:00:00',
        ]);

        $presenter = new SchedulePresenter($schedule);

        $this->assertSame('2027/01/10(日)', $presenter->pdfDate());
        $this->assertSame('18:00 〜 20:00', $presenter->pdfTime());
    }

    /**
     * 複数日開催（期間）のpdfDateおよびpdfTimeの挙動検証
     */
    public function test_pdf_date_and_time_multi_day_period(): void
    {
        $schedule = new Schedule([
            'start_date' => '2027-05-15', // 土曜日
            'end_date' => '2027-07-31',   // 土曜日
            'start_time' => null,
            'end_time' => null,
        ]);

        $presenter = new SchedulePresenter($schedule);

        $this->assertSame('2027/05/15(土) 〜 2027/07/31(土)', $presenter->pdfDate());
        $this->assertSame('-', $presenter->pdfTime());
    }

    /**
     * 開始時間のみ設定されている場合のpdfTimeの挙動検証
     */
    public function test_pdf_time_with_start_time_only(): void
    {
        $schedule = new Schedule([
            'start_date' => '2027-03-01',
            'start_time' => '09:00:00',
            'end_time' => null,
        ]);

        $presenter = new SchedulePresenter($schedule);

        $this->assertSame('09:00 〜', $presenter->pdfTime());
    }

    /**
     * truncatedLocation の境界値・マルチバイト省略検証
     */
    public function test_truncated_location_truncates_over_max_length(): void
    {
        $emptyPresenter = new SchedulePresenter(new Schedule(['location' => '']));
        $this->assertSame('—', $emptyPresenter->truncatedLocation());

        $nullPresenter = new SchedulePresenter(new Schedule(['location' => null]));
        $this->assertSame('—', $nullPresenter->truncatedLocation());

        // 15文字ちょうど（省略されない）
        $exact15 = 'あいうえおかきくけこさしすせそ';
        $exactPresenter = new SchedulePresenter(new Schedule(['location' => $exact15]));
        $this->assertSame($exact15, $exactPresenter->truncatedLocation());

        // 16文字（15文字 + ...）
        $over15 = 'あいうえおかきくけこさしすせそた';
        $overPresenter = new SchedulePresenter(new Schedule(['location' => $over15]));
        $this->assertSame('あいうえおかきくけこさしすせそ...', $overPresenter->truncatedLocation());
    }

    /**
     * ステータスに応じたアイコン・行クラス・タイトルクラス検証
     */
    public function test_status_presentation_methods(): void
    {
        $planned = new SchedulePresenter(new Schedule(['status' => 'planned']));
        $this->assertSame('🔵', $planned->statusIcon());
        $this->assertStringContainsString('border-l-blue-400', $planned->statusRowClass());
        $this->assertSame('text-slate-800', $planned->statusTitleClass());

        $inProgress = new SchedulePresenter(new Schedule(['status' => 'in_progress']));
        $this->assertSame('🟠', $inProgress->statusIcon());
        $this->assertStringContainsString('border-l-amber-400', $inProgress->statusRowClass());

        $completed = new SchedulePresenter(new Schedule(['status' => 'completed']));
        $this->assertSame('✅', $completed->statusIcon());
        $this->assertStringContainsString('border-l-emerald-500', $completed->statusRowClass());
        $this->assertSame('text-slate-600', $completed->statusTitleClass());

        $cancelled = new SchedulePresenter(new Schedule(['status' => 'cancelled']));
        $this->assertSame('⛔', $cancelled->statusIcon());
        $this->assertStringContainsString('opacity-65', $cancelled->statusRowClass());
        $this->assertStringContainsString('line-through', $cancelled->statusTitleClass());
    }

    /**
     * toModalPayload がモーダル用データを正しく返すこと（招集あり／なし分岐含む）
     */
    public function test_to_modal_payload_returns_expected_structure(): void
    {
        $schedule = new Schedule([
            'title' => '幹事会テスト',
            'category' => 'committee',
            'status' => 'planned',
            'has_announcement' => true,
            'start_date' => '2027-01-10',
            'start_time' => '18:00:00',
            'end_time' => '20:00:00',
            'location' => 'コミュニティルーム3階大会議室A',
            'description' => '議題テスト',
        ]);
        $schedule->id = 99;

        $payload = (new SchedulePresenter($schedule))->toModalPayload();

        $this->assertSame(99, $payload['id']);
        $this->assertSame('幹事会テスト', $payload['title']);
        $this->assertSame('committee', $payload['category']);
        $this->assertSame('planned', $payload['status']);
        $this->assertTrue($payload['has_announcement']);
        $this->assertSame('🔵', $payload['status_icon']);
        $this->assertSame('2027-01-10', $payload['start_date']);
        $this->assertSame('18:00', $payload['start_time']);
        $this->assertSame('20:00', $payload['end_time']);
        $this->assertSame('コミュニティルーム3階大会議室A', $payload['location']);
        $this->assertStringContainsString('【定例会議開催のお知らせ】', (string) $payload['share_text']);
        $this->assertSame(route('schedules.ics', $schedule), $payload['ics_url']);
        $this->assertSame(route('schedules.update', $schedule), $payload['update_url']);

        // 招集なしのときは share_text が null になること
        $withoutAnnouncement = new Schedule([
            'title' => '招集なし予定',
            'category' => 'operation',
            'status' => 'planned',
            'has_announcement' => false,
            'start_date' => '2027-01-11',
        ]);
        $withoutAnnouncement->id = 100;

        $withoutPayload = (new SchedulePresenter($withoutAnnouncement))->toModalPayload();
        $this->assertFalse($withoutPayload['has_announcement']);
        $this->assertNull($withoutPayload['share_text']);
    }

    /**
     * カテゴリ一覧とPresenterのcategoryLabelが新しい日本語表記・並び順を返すこと
     */
    public function test_category_labels_match_expected_short_labels(): void
    {
        $expected = [
            'permit' => '行政',
            'operation' => '運行',
            'goza' => 'ござ市',
            'newspaper' => '新聞',
            'event' => 'イベント',
            'kids_village' => 'キッズ村',
            'committee' => '定例会議',
        ];

        $this->assertSame($expected, ScheduleCategory::options());
        $this->assertSame(array_keys($expected), ScheduleCategory::values());

        foreach ($expected as $category => $label) {
            $presenter = new SchedulePresenter(new Schedule(['category' => $category]));
            $this->assertSame($label, $presenter->categoryLabel());
        }

        foreach (ScheduleCategory::cases() as $case) {
            $this->assertNotSame('', $case->icon());
            $this->assertNotSame('', $case->badgeClasses());
            $this->assertNotSame('', $case->hoverClasses());
        }

        $this->assertSame('📰', ScheduleCategory::Newspaper->icon());
        $this->assertStringContainsString('cyan', ScheduleCategory::Newspaper->badgeClasses());
        $this->assertSame('hover:bg-cyan-100', ScheduleCategory::Newspaper->hoverClasses());

        $this->assertSame('⛺', ScheduleCategory::Goza->icon());
        $this->assertStringContainsString('orange', ScheduleCategory::Goza->badgeClasses());
        $this->assertSame('hover:bg-orange-100', ScheduleCategory::Goza->hoverClasses());

        $this->assertSame('🎉', ScheduleCategory::Event->icon());
        $this->assertStringContainsString('violet', ScheduleCategory::Event->badgeClasses());
        $this->assertSame('hover:bg-violet-100', ScheduleCategory::Event->hoverClasses());

        $this->assertSame('🎈', ScheduleCategory::KidsVillage->icon());
        $this->assertStringContainsString('pink', ScheduleCategory::KidsVillage->badgeClasses());
        $this->assertSame('hover:bg-pink-100', ScheduleCategory::KidsVillage->hoverClasses());
    }
}
