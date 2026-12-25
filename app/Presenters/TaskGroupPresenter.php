<?php

namespace App\Presenters;

use App\Enums\SectionType;
use App\Enums\TaskType;
use App\Models\TaskGroup;

class TaskGroupPresenter
{
    public static function unassignedSectionBadgeClasses(): string
    {
        return 'bg-amber-50 text-amber-800 border-amber-300 border-dashed';
    }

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
        return SectionPresenter::colorClassesFor((string) $this->taskGroup->color);
    }

    /**
     * 割当済み担当班のラベルを取得（未割当時は '担当班未設定'）
     */
    public function sectionLabel(): string
    {
        if (! $this->taskGroup->section) {
            return '担当班未設定';
        }

        return trim($this->taskGroup->section->presenter()->iconLabel().' '.$this->taskGroup->section->name);
    }

    /**
     * 割当済み担当班のアイコンを取得
     */
    public function sectionIconLabel(): string
    {
        return $this->taskGroup->section?->presenter()->iconLabel() ?? '⚠️';
    }

    /**
     * 担当班バッジのCSSクラスを取得
     */
    public function sectionBadgeClasses(): string
    {
        if (! $this->taskGroup->section) {
            return 'bg-amber-50 text-amber-800 border-amber-300 border-dashed';
        }

        return $this->taskGroup->section->presenter()->colorClasses()['badge'];
    }

    /**
     * モーダル・JS操作用のJSONペイロードを生成
     *
     * @return array<string, mixed>
     */
    public function toModalPayload(?int $tasksCount = null, ?int $routineTasksCount = null): array
    {
        $section = $this->taskGroup->section;
        $sectionType = $section?->section_type_enum;

        $resolvedTasksCount = $tasksCount
            ?? (array_key_exists('tasks_count', $this->taskGroup->getAttributes())
                ? (int) $this->taskGroup->getAttribute('tasks_count')
                : ($this->taskGroup->relationLoaded('tasks')
                    ? $this->taskGroup->tasks->count()
                    : $this->taskGroup->tasks()->count()));

        $resolvedRoutineCount = $routineTasksCount
            ?? ($this->taskGroup->relationLoaded('tasks')
                ? $this->taskGroup->tasks->filter(fn ($t): bool => $t->isRoutine())->count()
                : $this->taskGroup->tasks()->where('task_type', TaskType::Routine->value)->count());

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
            'section_id' => $this->taskGroup->section_id !== null ? (int) $this->taskGroup->section_id : null,
            'section_name' => $section?->name ?? '',
            'section_icon' => $section?->icon ?: '',
            'section_label' => $this->sectionLabel(),
            'section_type' => $sectionType?->value ?? '',
            'is_time_slot_section' => $sectionType === SectionType::TimeSlot,
            'is_unassigned' => $this->taskGroup->isUnassigned(),
            'tasks_count' => $resolvedTasksCount,
            'routine_tasks_count' => $resolvedRoutineCount,
            'update_url' => route('task-groups.update', $this->taskGroup),
            'assign_section_url' => route('task-groups.assign-section', $this->taskGroup),
            'destroy_url' => route('task-groups.destroy', $this->taskGroup),
        ];
    }
}
