<?php

namespace App\Http\Requests;

use App\Enums\TimetableTaskType;
use App\Models\TimetableLane;
use App\Models\TimetableTask;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTimetableTaskRequest extends FormRequest
{
    /**
     * 認可判定
     */
    public function authorize(): bool
    {
        $task = $this->route('task');

        return $task instanceof TimetableTask
            ? ($this->user()?->can('update', $task) ?? false)
            : ($this->user()?->can('update', TimetableTask::class) ?? false);
    }

    /**
     * 入力値の前処理
     */
    protected function prepareForValidation(): void
    {
        $task = $this->route('task');
        $fallbackType = $task instanceof TimetableTask
            ? $task->task_type_enum->value
            : TimetableTaskType::Spot->value;

        $taskType = $this->input('task_type') ?: $fallbackType;
        $laneId = $this->filled('timetable_lane_id')
            ? $this->integer('timetable_lane_id')
            : ($task instanceof TimetableTask ? (int) $task->timetable_lane_id : 0);

        if ($laneId > 0) {
            $lane = TimetableLane::with('lane')->find($laneId);
            if ($lane !== null && $lane->isTimeSlot()) {
                $taskType = TimetableTaskType::Spot->value;
            }
        }

        $this->merge([
            'task_type' => $taskType,
            'is_at_least' => $this->boolean('is_at_least'),
            'is_critical' => $this->boolean('is_critical'),
        ]);
    }

    /**
     * バリデーションルール
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $task = $this->route('task');
        $timetableId = $task instanceof TimetableTask ? (int) $task->timetable_id : 0;

        return [
            'timetable_lane_id' => [
                'sometimes',
                'required',
                'integer',
                Rule::exists('timetable_lanes', 'id')->where('timetable_id', $timetableId),
            ],
            'task_type' => ['required', 'string', Rule::in(TimetableTaskType::values())],
            'title' => ['required', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'required_people_count' => ['required', 'integer', 'min:0', 'max:999'],
            'is_at_least' => ['required', 'boolean'],
            'is_critical' => ['required', 'boolean'],
            'content' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * 属性名の日本語化
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'timetable_lane_id' => '担当班',
            'task_type' => 'タスク種別',
            'title' => '作業タスク名',
            'location' => '実施場所',
            'start_time' => '開始時刻',
            'end_time' => '終了時刻',
            'required_people_count' => '必要人員数',
            'is_at_least' => '〇〇名以上フラグ',
            'is_critical' => '最優先フラグ',
            'content' => '作業内容・手順指示',
        ];
    }
}
