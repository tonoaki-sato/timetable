<?php

namespace App\Presenters;

use App\Enums\ScheduleCategory;
use App\Enums\ScheduleStatus;
use App\Models\Schedule;

class SchedulePresenter
{
    public const int LOCATION_MAX_LENGTH = 15;

    public function __construct(
        protected Schedule $schedule
    ) {}

    /**
     * カテゴリの日本語表示を取得
     */
    public function categoryLabel(): string
    {
        return $this->schedule->category_enum?->label() ?? (string) $this->schedule->category;
    }

    /**
     * カテゴリ・種別の絵文字アイコン
     */
    public function categoryIcon(): string
    {
        if ($this->schedule->is_linked_to_timetable) {
            return '🏮';
        }

        return ScheduleCategory::tryFrom((string) $this->schedule->category)?->icon() ?? '📌';
    }

    /**
     * カテゴリのバッジ表示用アイコン（連動時も純粋なカテゴリアイコン）
     */
    public function categoryBadgeIcon(): string
    {
        return ScheduleCategory::tryFrom((string) $this->schedule->category)?->icon() ?? '📌';
    }

    /**
     * カテゴリのバッジ用CSSクラスを取得
     */
    public function categoryBadgeClass(): string
    {
        return ScheduleCategory::tryFrom((string) $this->schedule->category)?->badgeClasses()
            ?? 'bg-slate-100 text-slate-700 border-slate-200';
    }

    /**
     * ステータスの日本語表示を取得
     */
    public function statusLabel(): string
    {
        return $this->schedule->status_enum?->label() ?? (string) $this->schedule->status;
    }

    /**
     * ステータスのバッジ用CSSクラスを取得
     */
    public function statusBadgeClass(): string
    {
        return ScheduleStatus::tryFrom((string) $this->schedule->status)?->badgeClasses()
            ?? 'bg-slate-100 text-slate-600 border-slate-200';
    }

    /**
     * ステータスのアイコンを取得
     */
    public function statusIcon(): string
    {
        return ScheduleStatus::tryFrom((string) $this->schedule->status)?->icon() ?? '🔵';
    }

    /**
     * ステータスに応じた一覧行クラスを取得
     */
    public function statusRowClass(): string
    {
        return ScheduleStatus::tryFrom((string) $this->schedule->status)?->rowClasses()
            ?? 'border-l-4 border-l-slate-300';
    }

    /**
     * ステータスに応じたタイトルクラスを取得
     */
    public function statusTitleClass(): string
    {
        return ScheduleStatus::tryFrom((string) $this->schedule->status)?->titleClasses()
            ?? 'text-slate-800';
    }

    /**
     * 一覧表示用に場所を最大文字数で省略整形
     */
    public function truncatedLocation(int $maxLength = self::LOCATION_MAX_LENGTH): string
    {
        $location = trim((string) ($this->schedule->location ?? ''));
        if ($location === '') {
            return '—';
        }

        if (mb_strlen($location, 'UTF-8') > $maxLength) {
            return mb_substr($location, 0, $maxLength, 'UTF-8').'...';
        }

        return $location;
    }

    /**
     * 時間帯のフォーマット表示（例: 18:00 〜 20:00）
     */
    public function formattedTimeRange(): ?string
    {
        if (! $this->schedule->start_time) {
            return null;
        }

        $start = substr($this->schedule->start_time, 0, 5);
        if ($this->schedule->end_time) {
            $end = substr($this->schedule->end_time, 0, 5);

            return "{$start} 〜 {$end}";
        }

        return "{$start} 〜";
    }

    /**
     * 開催日時のフォーマット表示（例: 2027年1月10日(日) 18:00 〜 20:00）
     */
    public function formattedDatetime(): string
    {
        if (! $this->schedule->start_date) {
            return '';
        }

        $weekdayNames = ['日', '月', '火', '水', '木', '金', '土'];
        $weekday = $weekdayNames[$this->schedule->start_date->dayOfWeek] ?? '';
        $dateStr = $this->schedule->start_date->format('Y年n月j日')."({$weekday})";

        if ($this->schedule->end_date && $this->schedule->end_date->ne($this->schedule->start_date)) {
            $endWeekday = $weekdayNames[$this->schedule->end_date->dayOfWeek] ?? '';
            $endDateStr = $this->schedule->end_date->format('Y年n月j日')."({$endWeekday})";

            return "{$dateStr} 〜 {$endDateStr}";
        }

        if ($this->formattedTimeRange()) {
            return "{$dateStr} {$this->formattedTimeRange()}";
        }

        return $dateStr;
    }

    /**
     * 開催案内用の全体共有テキスト（LINE告知等）
     */
    public function shareText(): string
    {
        $datetime = $this->formattedDatetime();
        $hostName = $this->schedule->assignee?->name ?? '未定（後から設定）';
        $location = $this->schedule->location ?: '未定';
        $title = $this->schedule->title;

        $header = $this->schedule->category === 'committee'
            ? '【会議開催のお知らせ】'
            : "【{$this->categoryLabel()}開催のお知らせ】";

        $lines = [
            $header,
            "「{$title}」の開催日程が決まりました。",
            '',
            "📅 日時：{$datetime}",
            "📍 場所：{$location}",
            "👤 担当：{$hostName}",
        ];

        if ($this->schedule->description) {
            $lines[] = '';
            $lines[] = '📝 議題・内容：';
            $lines[] = $this->schedule->description;
        }

        $lines[] = '--------------------------------';
        $lines[] = 'ご参加・ご確認よろしくお願いいたします！';

        return implode("\n", $lines);
    }

    /**
     * PDF表示用の日付・期間フォーマット（時間除く）
     */
    public function pdfDate(): string
    {
        if (! $this->schedule->start_date) {
            return '-';
        }

        $weekdayNames = ['日', '月', '火', '水', '木', '金', '土'];
        $startWeekday = $weekdayNames[$this->schedule->start_date->dayOfWeek] ?? '';
        $startDateStr = $this->schedule->start_date->format('Y/m/d')."({$startWeekday})";

        if ($this->schedule->end_date && $this->schedule->end_date->ne($this->schedule->start_date)) {
            $endWeekday = $weekdayNames[$this->schedule->end_date->dayOfWeek] ?? '';
            $endDateStr = $this->schedule->end_date->format('Y/m/d')."({$endWeekday})";

            return "{$startDateStr} 〜 {$endDateStr}";
        }

        return $startDateStr;
    }

    /**
     * PDF表示用の時間フォーマット
     */
    public function pdfTime(): string
    {
        return $this->formattedTimeRange() ?: '-';
    }

    /**
     * 詳細・編集・共有告知モーダル共通のペイロード配列を生成
     *
     * @return array{
     *     id: int,
     *     title: string,
     *     category: string,
     *     category_label: string,
     *     category_icon: string,
     *     category_badge_icon: string,
     *     category_badge_class: string,
     *     status: string,
     *     status_label: string,
     *     status_icon: string,
     *     status_badge_class: string,
     *     start_date: ?string,
     *     end_date: ?string,
     *     start_time: ?string,
     *     end_time: ?string,
     *     formatted_datetime: string,
     *     location: string,
     *     staff_id: ?int,
     *     assignee_name: ?string,
     *     assignee_affiliation: ?string,
     *     description: string,
     *     has_announcement: bool,
     *     share_text: ?string,
     *     is_today: bool,
     *     is_linked_to_timetable: bool,
     *     timetable_id: ?int,
     *     timetable_show_url: ?string,
     *     timetable_matrix_url: ?string,
     *     creator_name: string,
     *     created_at: string,
     *     ics_url: string,
     *     update_url: string
     * }
     */
    public function toModalPayload(): array
    {
        $timetableId = $this->schedule->timetable_id;

        return [
            'id' => (int) $this->schedule->id,
            'title' => (string) $this->schedule->title,
            'category' => (string) $this->schedule->category,
            'category_label' => $this->categoryLabel(),
            'category_icon' => $this->categoryIcon(),
            'category_badge_icon' => $this->categoryBadgeIcon(),
            'category_badge_class' => $this->categoryBadgeClass(),
            'status' => (string) $this->schedule->status,
            'status_label' => $this->statusLabel(),
            'status_icon' => $this->statusIcon(),
            'status_badge_class' => $this->statusBadgeClass(),
            'start_date' => $this->schedule->start_date?->format('Y-m-d'),
            'end_date' => $this->schedule->end_date?->format('Y-m-d'),
            'start_time' => $this->schedule->start_time ? substr((string) $this->schedule->start_time, 0, 5) : null,
            'end_time' => $this->schedule->end_time ? substr((string) $this->schedule->end_time, 0, 5) : null,
            'formatted_datetime' => $this->formattedDatetime(),
            'location' => (string) ($this->schedule->location ?? ''),
            'staff_id' => $this->schedule->staff_id !== null ? (int) $this->schedule->staff_id : null,
            'assignee_name' => $this->schedule->assignee?->name,
            'assignee_affiliation' => $this->schedule->assignee?->affiliation,
            'description' => (string) ($this->schedule->description ?? ''),
            'has_announcement' => (bool) $this->schedule->has_announcement,
            'share_text' => $this->schedule->has_announcement ? $this->shareText() : null,
            'is_today' => (bool) $this->schedule->is_today,
            'is_linked_to_timetable' => (bool) $this->schedule->is_linked_to_timetable,
            'timetable_id' => $timetableId !== null ? (int) $timetableId : null,
            'timetable_show_url' => $timetableId !== null ? route('timetables.show', $timetableId) : null,
            'timetable_matrix_url' => $timetableId !== null ? route('timetable.index', ['timetable_id' => $timetableId]) : null,
            'creator_name' => $this->schedule->creator?->name ?? 'システム',
            'created_at' => $this->schedule->created_at?->format('Y/m/d H:i') ?? '-',
            'ics_url' => route('schedules.ics', $this->schedule),
            'update_url' => route('schedules.update', $this->schedule),
        ];
    }
}
