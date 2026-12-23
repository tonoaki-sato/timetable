<?php

namespace App\Presenters;

use App\Enums\LaneType;
use App\Models\Task;
use App\Models\TimetableLane;
use Carbon\Carbon;

class TaskPresenter
{
    /** @var array<int, string> */
    private const array WEEKDAYS = ['日', '月', '火', '水', '木', '金', '土'];

    public function __construct(
        protected Task $task
    ) {}

    /**
     * 開始日ラベル（例: "2026/10/11(日)"）を取得
     */
    public function dateLabel(): string
    {
        if (! $this->task->start_at) {
            return '-';
        }

        $weekday = self::WEEKDAYS[$this->task->start_at->dayOfWeek] ?? '';

        return $this->task->start_at->format('Y/m/d').($weekday !== '' ? "({$weekday})" : '');
    }

    /**
     * 開始日短縮ラベル（例: "10/11(日)"）を取得
     */
    public function shortDateLabel(): string
    {
        if (! $this->task->start_at) {
            return '-';
        }

        $weekday = self::WEEKDAYS[$this->task->start_at->dayOfWeek] ?? '';

        return $this->task->start_at->format('n/j').($weekday !== '' ? "({$weekday})" : '');
    }

    /**
     * 時間帯文字列を取得（同日: "09:00〜11:00" / 日跨ぎ: "10/10 22:00〜10/11 02:00"）
     */
    public function timeRange(): string
    {
        if (! $this->task->start_at || ! $this->task->end_at) {
            return '--:--〜--:--';
        }

        if ($this->task->isMultiDay()) {
            return $this->task->start_at->format('n/j H:i').'〜'.$this->task->end_at->format('n/j H:i');
        }

        $endLabel = ($this->task->end_at->format('H:i:s') === '00:00:00'
            && $this->task->end_at->copy()->subSecond()->toDateString() === $this->task->start_at->toDateString())
            ? '24:00'
            : $this->task->end_at->format('H:i');

        return $this->task->start_at->format('H:i').'〜'.$endLabel;
    }

    /**
     * 日付＋時間帯ラベル（例: "10/11(日) 09:00〜11:00" / 日跨ぎ: "10/10 22:00〜10/11 02:00"）
     */
    public function dateTimeRange(): string
    {
        if (! $this->task->start_at || ! $this->task->end_at) {
            return '-';
        }

        if ($this->task->isMultiDay()) {
            return $this->timeRange();
        }

        return $this->shortDateLabel().' '.$this->timeRange();
    }

    /**
     * 指定日マトリクス・マイシフト用の時刻表記（日跨ぎ時はクリップして "00:00〜" / "〜24:00" 等を返却）
     */
    public function timeRangeForDate(Carbon|string $date): string
    {
        $clipped = $this->task->clippedTimeRangeForDate($date);

        return $clipped['start'].'〜'.$clipped['end'];
    }

    /**
     * タスク種別の日本語表示を取得
     */
    public function taskTypeLabel(): string
    {
        return $this->task->task_type_enum->label();
    }

    /**
     * タスク種別の短縮ラベルを取得（定常 / スポット）
     */
    public function taskTypeShortLabel(): string
    {
        return $this->task->task_type_enum->shortLabel();
    }

    /**
     * タスク種別のアイコンを取得
     */
    public function taskTypeIcon(): string
    {
        return $this->task->task_type_enum->icon();
    }

    /**
     * タスク種別バッジのCSSクラスを取得
     */
    public function taskTypeBadgeClass(): string
    {
        return $this->task->task_type_enum->badgeClasses();
    }

    /**
     * タスクグループ名の表示用ラベルを取得
     */
    public function groupNameLabel(): string
    {
        return $this->task->taskGroup?->name ?? 'グループ未設定';
    }

    /**
     * タスクグループアイコンを取得
     */
    public function groupIconLabel(): string
    {
        return $this->task->taskGroup?->presenter()->iconLabel() ?? '📂';
    }

    /**
     * タスクグループバッジCSSクラスを取得
     */
    public function groupBadgeClass(): string
    {
        return $this->task->taskGroup?->presenter()->colorClasses()['badge']
            ?? 'bg-slate-100 text-slate-800 border-slate-200';
    }

    /**
     * 担当班名の表示用ラベル（未割当時は '担当班未設定'）を取得
     */
    public function laneNameLabel(): string
    {
        return $this->task->taskGroup?->lane?->name ?? '担当班未設定';
    }

    /**
     * 担当班アイコンの表示用ラベル（未割当時は '⚠️'）を取得
     */
    public function laneIconLabel(): string
    {
        return $this->task->taskGroup?->lane?->presenter()->iconLabel() ?? '⚠️';
    }

    /**
     * 目安人数（必要人員数）の短縮表示ラベルを取得（例: "3名以上" / "2名" / 未設定は null）
     */
    public function requiredPeopleLabel(): ?string
    {
        if (! $this->task->hasRequiredPeopleCount()) {
            return null;
        }

        return $this->task->required_people_count.'名'.($this->task->is_at_least ? '以上' : '');
    }

    /**
     * 目安人数（必要人員数）の詳細表示用ラベルを取得（未設定時は "未設定"）
     */
    public function requiredPeopleDisplayLabel(): string
    {
        return $this->requiredPeopleLabel() ?? '未設定';
    }

    /**
     * 担当班バッジのCSSクラスを取得
     */
    public function laneBadgeClass(): string
    {
        return $this->task->taskGroup?->presenter()->laneBadgeClasses()
            ?? 'bg-amber-50 text-amber-800 border-amber-300 border-dashed';
    }

    /**
     * タスク編集・詳細モーダル用のJSONペイロード配列を取得
     *
     * @return array<string, mixed>
     */
    public function toModalPayload(?TimetableLane $contextTimetableLane = null): array
    {
        $group = $this->task->taskGroup;
        $lane = $contextTimetableLane?->lane ?? $group?->lane;
        $laneType = $lane?->lane_type_enum;

        return [
            'id' => (int) $this->task->id,
            'task_group_id' => (int) $this->task->task_group_id,
            'group_name' => $group?->name ?? '',
            'group_icon' => $group?->presenter()->iconLabel() ?? '📂',
            'lane_id' => $lane?->id !== null ? (int) $lane->id : null,
            'lane_name' => $lane?->name ?? '担当班未設定',
            'lane_icon' => $lane?->icon ?: ($lane ? '📋' : '⚠️'),
            'lane_type' => $laneType?->value ?? '',
            'lane_type_label' => $laneType?->label() ?? '未割当',
            'lane_type_short_label' => $laneType?->shortLabel() ?? '未割当',
            'is_time_slot' => $laneType === LaneType::TimeSlot,
            'is_lane_unassigned' => $lane === null,
            'task_type' => $this->task->task_type_enum->value,
            'task_type_label' => $this->taskTypeLabel(),
            'task_type_short_label' => $this->taskTypeShortLabel(),
            'task_type_icon' => $this->taskTypeIcon(),
            'title' => (string) $this->task->title,
            'start_date' => $this->task->start_at?->format('Y-m-d') ?? '',
            'start_time' => $this->task->start_at?->format('H:i') ?? '09:00',
            'end_date' => $this->task->end_at?->format('Y-m-d') ?? '',
            'end_time' => $this->task->end_at?->format('H:i') ?? '10:00',
            'start_at_iso' => $this->task->start_at?->format('Y-m-d\TH:i') ?? '',
            'end_at_iso' => $this->task->end_at?->format('Y-m-d\TH:i') ?? '',
            'date_time_range' => $this->dateTimeRange(),
            'is_multi_day' => $this->task->isMultiDay(),
            'required_people_count' => $this->task->hasRequiredPeopleCount() ? (int) $this->task->required_people_count : null,
            'is_at_least' => $this->task->hasRequiredPeopleCount() && (bool) $this->task->is_at_least,
            'required_people_label' => $this->requiredPeopleLabel(),
            'is_critical' => (bool) $this->task->is_critical,
            'location' => (string) ($this->task->location ?? ''),
            'content' => (string) ($this->task->content ?? ''),
            'update_url' => route('tasks.update', $this->task),
            'destroy_url' => route('tasks.destroy', $this->task),
        ];
    }
}
