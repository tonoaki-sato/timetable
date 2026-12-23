<?php

namespace App\Http\Requests;

use App\Enums\TaskGroupStaffRole;
use App\Models\EditionSection;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEditionTaskGroupStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', EditionSection::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $targetDate = $this->input('target_date');
        $notes = $this->input('notes');

        $this->merge([
            'target_date' => (is_string($targetDate) && trim($targetDate) === '') ? null : $targetDate,
            'notes' => (is_string($notes) && trim($notes) === '') ? null : $notes,
            'role' => $this->input('role') ?: TaskGroupStaffRole::Member->value,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'festival_edition_id' => ['required', 'integer', 'exists:festival_editions,id'],
            'task_group_id' => ['required', 'integer', 'exists:task_groups,id'],
            'staff_id' => ['required', 'integer', 'exists:staff,id'],
            'role' => ['required', 'string', Rule::in(TaskGroupStaffRole::values())],
            'target_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'festival_edition_id' => '開催回次',
            'task_group_id' => 'タスクグループ',
            'staff_id' => 'スタッフ',
            'role' => '担当ロール',
            'target_date' => '対象日',
            'notes' => '担当メモ',
        ];
    }
}
