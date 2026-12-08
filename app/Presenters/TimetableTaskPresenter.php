<?php

namespace App\Presenters;

use App\Enums\LaneType;
use App\Models\TimetableLane;
use App\Models\TimetableTask;

class TimetableTaskPresenter
{
    public function __construct(
        protected TimetableTask $task
    ) {}

    /**
     * 時間帯文字列（例: "09:00〜11:00"）を取得
     */
    public function timeRange(): string
    {
        return substr((string) $this->task->start_time, 0, 5).'〜'.substr((string) $this->task->end_time, 0, 5);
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
     * 必要人員の表示用ラベル（例:「3名以上」または「3名」）を取得
     */
    public function requiredPeopleLabel(): string
    {
        return $this->task->is_at_least
            ? "{$this->task->required_people_count}名以上"
            : "{$this->task->required_people_count}名";
    }

    /**
     * マトリクス・PDF進行表の人員規模ラベル（例: '【3名以上】' / '【3名】'）を取得
     */
    public function matrixPeopleLabel(): string
    {
        if (! $this->task->required_people_count) {
            return '';
        }

        return $this->task->is_at_least
            ? "【{$this->task->required_people_count}名以上】"
            : "【{$this->task->required_people_count}名】";
    }

    /**
     * 担当班名の表示用ラベル（未設定時は '担当班未設定'）を取得
     */
    public function laneNameLabel(): string
    {
        return $this->task->timetableLane?->name ?? '担当班未設定';
    }

    /**
     * 担当班アイコンの表示用ラベル（未設定時は '📋'）を取得
     */
    public function laneIconLabel(): string
    {
        return $this->task->timetableLane?->icon ?: '📋';
    }

    /**
     * 担当班バッジのCSSクラスを取得
     */
    public function laneBadgeClass(): string
    {
        return $this->task->timetableLane?->presenter()->colorClasses()['badge']
            ?? 'bg-slate-100 text-slate-800 border-slate-200';
    }

    /**
     * タスク編集・詳細モーダル用のJSONペイロード配列を取得
     *
     * @return array<string, mixed>
     */
    public function toModalPayload(?TimetableLane $timetableLane = null): array
    {
        $targetLane = $timetableLane ?? $this->task->timetableLane;
        $laneType = $targetLane?->lane_type_enum ?? LaneType::FullDay;

        return [
            'id' => $this->task->id,
            'timetable_id' => $this->task->timetable_id,
            'timetable_lane_id' => $this->task->timetable_lane_id,
            'task_type' => $this->task->task_type_enum->value,
            'task_type_label' => $this->taskTypeLabel(),
            'task_type_short_label' => $this->taskTypeShortLabel(),
            'task_type_icon' => $this->taskTypeIcon(),
            'lane_name' => $targetLane?->name ?? '',
            'lane_icon' => $targetLane?->icon ?: '📋',
            'lane_type' => $laneType->value,
            'lane_type_label' => $laneType->label(),
            'lane_type_short_label' => $laneType->shortLabel(),
            'is_time_slot' => $laneType === LaneType::TimeSlot,
            'parent_lane_id' => $targetLane?->parent_timetable_lane_id,
            'parent_lane_name' => $targetLane?->parentTimetableLane?->name,
            'parent_lane_icon' => $targetLane?->parentTimetableLane?->icon,
            'lead_role_label' => $targetLane?->leadRoleLabel() ?? '主担当',
            'lead_staff_name' => $targetLane?->leadStaff?->name,
            'title' => $this->task->title,
            'start_time' => substr((string) $this->task->start_time, 0, 5),
            'end_time' => substr((string) $this->task->end_time, 0, 5),
            'required_people_count' => $this->task->required_people_count,
            'is_at_least' => (bool) $this->task->is_at_least,
            'required_people_label' => $this->requiredPeopleLabel(),
            'is_critical' => (bool) $this->task->is_critical,
            'location' => $this->task->location ?? '',
            'content' => $this->task->content ?? '',
            'update_url' => route('timetable-tasks.update', $this->task),
            'destroy_url' => route('timetable-tasks.destroy', $this->task),
        ];
    }
}
