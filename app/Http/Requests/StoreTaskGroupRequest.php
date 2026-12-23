<?php

namespace App\Http\Requests;

use App\Models\TaskGroup;
use App\Presenters\SectionPresenter;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTaskGroupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', TaskGroup::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $sectionId = $this->input('section_id');
        $this->merge([
            'section_id' => ($sectionId === '' || $sectionId === null) ? null : (int) $sectionId,
            'color' => $this->input('color') ?: 'slate',
            'is_active' => $this->has('_form') ? $this->boolean('is_active', true) : $this->boolean('is_active', true),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            '_form' => ['nullable', 'string', 'max:50'],
            'section_id' => ['nullable', 'integer', 'exists:sections,id'],
            'name' => ['required', 'string', 'max:100', 'unique:task_groups,name'],
            'color' => ['required', 'string', Rule::in(array_keys(SectionPresenter::COLOR_OPTIONS))],
            'icon' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['boolean'],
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
