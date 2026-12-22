<?php

namespace App\Http\Requests;

use App\Models\TaskGroup;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class DestroyTaskGroupRequest extends FormRequest
{
    public function authorize(): bool
    {
        $taskGroup = $this->route('taskGroup') ?? $this->route('task_group');

        return $taskGroup instanceof TaskGroup
            ? ($this->user()?->can('delete', $taskGroup) ?? false)
            : ($this->user()?->can('delete', TaskGroup::class) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'migrate_to_task_group_id' => ['nullable', 'integer', 'exists:task_groups,id'],
            'cascade_delete_tasks' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'migrate_to_task_group_id' => '移行先タスクグループ',
            'cascade_delete_tasks' => 'タスク同時削除',
        ];
    }
}
