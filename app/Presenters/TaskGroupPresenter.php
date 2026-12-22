<?php

namespace App\Presenters;

use App\Enums\LaneType;
use App\Models\TaskGroup;

class TaskGroupPresenter
{
    public function __construct(
        protected TaskGroup $taskGroup
    ) {}

    /**
     * アイコン表示用文字列を取得（未設定時は '📂'）
     */
    public function iconLabel(): string
    {
        return $this->taskGroup->icon ?: '📂';
    }

    /**
     * カラーバッジ表示用のCSSクラス配列を取得
     *
     * @return array{badge: string, border: string, bg: string, text: string}
     */
    public function colorClasses(): array
    {
        return LanePresenter::colorClassesFor((string) $this->taskGroup->color);
    }

    /**
     * 割当済み担当班のラベルを取得（未割当時は '担当班未設定'）
     */
    public function laneLabel(): string
    {
        if (! $this->taskGroup->lane) {
            return '担当班未設定';
        }

        return trim($this->taskGroup->lane->presenter()->iconLabel().' '.$this->taskGroup->lane->name);
    }

    /**
     * 割当済み担当班のアイコンを取得
     */
    public function laneIconLabel(): string
    {
        return $this->taskGroup->lane?->presenter()->iconLabel() ?? '⚠️';
    }

    /**
     * 担当班バッジのCSSクラスを取得
     */
    public function laneBadgeClasses(): string
    {
        if (! $this->taskGroup->lane) {
            return 'bg-amber-50 text-amber-800 border-amber-300 border-dashed';
        }

        return $this->taskGroup->lane->presenter()->colorClasses()['badge'];
    }

    /**
     * モーダル・JS操作用のJSONペイロードを生成
     *
     * @return array<string, mixed>
     */
    public function toModalPayload(?int $tasksCount = null, ?int $routineTasksCount = null): array
    {
        $lane = $this->taskGroup->lane;
        $laneType = $lane?->lane_type_enum;

        $resolvedTasksCount = $tasksCount
            ?? (array_key_exists('tasks_count', $this->taskGroup->getAttributes())
                ? (int) $this->taskGroup->getAttribute('tasks_count')
                : ($this->taskGroup->relationLoaded('tasks')
                    ? $this->taskGroup->tasks->count()
                    : $this->taskGroup->tasks()->count()));

        $resolvedRoutineCount = $routineTasksCount
            ?? ($this->taskGroup->relationLoaded('tasks')
                ? $this->taskGroup->tasks->filter(fn ($t): bool => $t->isRoutine())->count()
                : $this->taskGroup->tasks()->where('task_type', 'routine')->count());

        return [
            'id' => (int) $this->taskGroup->id,
            'name' => (string) $this->taskGroup->name,
            'icon' => $this->taskGroup->icon,
            'icon_label' => $this->iconLabel(),
            'color' => (string) $this->taskGroup->color,
            'color_classes' => $this->colorClasses(),
            'description' => $this->taskGroup->description,
            'display_order' => (int) $this->taskGroup->display_order,
            'is_active' => (bool) $this->taskGroup->is_active,
            'lane_id' => $this->taskGroup->lane_id !== null ? (int) $this->taskGroup->lane_id : null,
            'lane_name' => $lane?->name ?? '',
            'lane_icon' => $lane?->icon ?: '',
            'lane_label' => $this->laneLabel(),
            'lane_type' => $laneType?->value ?? '',
            'is_time_slot_lane' => $laneType === LaneType::TimeSlot,
            'is_unassigned' => $this->taskGroup->isUnassigned(),
            'tasks_count' => $resolvedTasksCount,
            'routine_tasks_count' => $resolvedRoutineCount,
            'update_url' => route('task-groups.update', $this->taskGroup),
            'assign_lane_url' => route('task-groups.assign-lane', $this->taskGroup),
            'destroy_url' => route('task-groups.destroy', $this->taskGroup),
        ];
    }
}
