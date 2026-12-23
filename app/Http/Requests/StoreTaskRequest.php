<?php

namespace App\Http\Requests;

use App\Enums\TaskType;
use App\Models\Task;
use App\Models\TaskGroup;
use Carbon\Carbon;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Task::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $taskType = $this->input('task_type') ?: TaskType::Spot->value;
        $groupId = $this->integer('task_group_id');
        if ($groupId > 0) {
            $group = TaskGroup::with('section')->find($groupId);
            if ($group !== null && $group->isTimeSlotSection()) {
                $taskType = TaskType::Spot->value;
            }
        }

        $startDate = (string) $this->input('start_date', '');
        $endDate = (string) ($this->input('end_date') ?: $startDate);

        $rawPeople = $this->input('required_people_count');
        $normalizedPeople = ($rawPeople === '' || $rawPeople === null) ? null : $rawPeople;

        $this->merge([
            'end_date' => $endDate,
            'task_type' => $taskType,
            'required_people_count' => $normalizedPeople,
            'is_at_least' => $normalizedPeople === null ? false : $this->boolean('is_at_least'),
            'is_critical' => $this->boolean('is_critical'),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            '_form' => ['nullable', 'string', 'max:50'],
            'task_group_id' => ['required', 'integer', 'exists:task_groups,id'],
            'task_type' => ['required', 'string', Rule::in(TaskType::values())],
            'title' => ['required', 'string', 'max:255'],
            'content' => ['nullable', 'string', 'max:5000'],
            'location' => ['nullable', 'string', 'max:255'],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'end_time' => ['required', 'date_format:H:i'],
            'required_people_count' => ['nullable', 'integer', 'min:1', 'max:999'],
            'is_at_least' => ['required', 'boolean'],
            'is_critical' => ['required', 'boolean'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['start_date', 'start_time', 'end_date', 'end_time'])) {
                    return;
                }

                $startAt = Carbon::createFromFormat('Y-m-d H:i', $this->input('start_date').' '.$this->input('start_time'));
                $endAt = Carbon::createFromFormat('Y-m-d H:i', $this->input('end_date').' '.$this->input('end_time'));

                if ($startAt && $endAt && $endAt->lte($startAt)) {
                    $validator->errors()->add('end_time', '終了日時は開始日時より後の日時を指定してください。');
                }
            },
        ];
    }

    /**
     * バリデーション済みのタスク保存用属性配列を返却
     *
     * @return array<string, mixed>
     */
    public function toTaskAttributes(): array
    {
        $validated = $this->validated();

        $requiredPeopleCount = isset($validated['required_people_count']) && $validated['required_people_count'] !== null
            ? (int) $validated['required_people_count']
            : null;

        return [
            'task_group_id' => (int) $validated['task_group_id'],
            'task_type' => (string) $validated['task_type'],
            'title' => (string) $validated['title'],
            'content' => isset($validated['content']) && $validated['content'] !== '' ? (string) $validated['content'] : null,
            'location' => isset($validated['location']) && $validated['location'] !== '' ? (string) $validated['location'] : null,
            'start_at' => Carbon::createFromFormat('Y-m-d H:i', $validated['start_date'].' '.$validated['start_time'])?->seconds(0),
            'end_at' => Carbon::createFromFormat('Y-m-d H:i', $validated['end_date'].' '.$validated['end_time'])?->seconds(0),
            'required_people_count' => $requiredPeopleCount,
            'is_at_least' => $requiredPeopleCount !== null && (bool) $validated['is_at_least'],
            'is_critical' => (bool) $validated['is_critical'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'task_group_id' => 'タスクグループ',
            'task_type' => 'タスク種別',
            'title' => '作業タスク名',
            'content' => '作業内容・手順指示',
            'location' => '実施場所',
            'start_date' => '開始日',
            'start_time' => '開始時刻',
            'end_date' => '終了日',
            'end_time' => '終了時刻',
            'required_people_count' => '目安人数',
            'is_at_least' => '目安人数（以上）',
            'is_critical' => '最優先フラグ',
        ];
    }
}
