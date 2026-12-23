<?php

namespace App\Http\Requests;

use App\Models\TaskGroup;
use App\Presenters\SectionPresenter;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTaskGroupRequest extends FormRequest
{
    public function authorize(): bool
    {
        $taskGroup = $this->route('taskGroup') ?? $this->route('task_group');

        return $taskGroup instanceof TaskGroup
            ? ($this->user()?->can('update', $taskGroup) ?? false)
            : ($this->user()?->can('update', TaskGroup::class) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $merge = [];
        if ($this->has('section_id')) {
            $sectionId = $this->input('section_id');
            $merge['section_id'] = ($sectionId === '' || $sectionId === null) ? null : (int) $sectionId;
        }
        if ($this->has('is_active')) {
            $merge['is_active'] = $this->boolean('is_active');
        } elseif ($this->input('_form') === 'task-group-form') {
            $merge['is_active'] = false;
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $taskGroup = $this->route('taskGroup') ?? $this->route('task_group');
        $groupId = $taskGroup instanceof TaskGroup ? $taskGroup->id : null;

        return [
            '_form' => ['nullable', 'string', 'max:50'],
            'section_id' => ['sometimes', 'nullable', 'integer', 'exists:sections,id'],
            'name' => ['required', 'string', 'max:100', Rule::unique('task_groups', 'name')->ignore($groupId)],
            'color' => ['required', 'string', Rule::in(array_keys(SectionPresenter::COLOR_OPTIONS))],
            'icon' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'section_id' => '担当班',
            'name' => 'タスクグループ名',
            'color' => '識別カラー',
            'icon' => 'アイコン',
            'description' => 'グループ概要',
            'is_active' => '有効状態',
        ];
    }
}
