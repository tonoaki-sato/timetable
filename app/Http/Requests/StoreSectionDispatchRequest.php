<?php

namespace App\Http\Requests;

use App\Models\EditionSection;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreSectionDispatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', EditionSection::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $taskGroupId = $this->input('target_task_group_id');
        if ($taskGroupId === '' || $taskGroupId === null) {
            $this->merge(['target_task_group_id' => null]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'festival_edition_id' => ['required', 'integer', 'exists:festival_editions,id'],
            'target_date' => ['required', 'date'],
            'source_section_id' => ['required', 'integer', 'exists:sections,id'],
            'target_section_id' => ['required', 'integer', 'exists:sections,id', 'different:source_section_id'],
            'target_task_group_id' => ['nullable', 'integer', 'exists:task_groups,id'],
            'staff_ids' => ['required', 'array', 'min:1'],
            'staff_ids.*' => ['required', 'integer', 'exists:staff,id'],
            'section_request_id' => ['nullable', 'integer', 'exists:section_requests,id'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'festival_edition_id' => '開催回次',
            'target_date' => '実施日',
            'source_section_id' => '派遣元班',
            'target_section_id' => '応援先班',
            'target_task_group_id' => '応援先タスクグループ',
            'staff_ids' => '派遣スタッフ',
            'section_request_id' => '増員要請',
            'notes' => '連絡メモ',
        ];
    }
}
