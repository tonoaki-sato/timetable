<?php

namespace App\Http\Requests;

use App\Models\TaskGroup;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class AssignTaskGroupSectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $taskGroup = $this->route('taskGroup');

        return $taskGroup instanceof TaskGroup
            ? ($this->user()?->can('update', $taskGroup) ?? false)
            : ($this->user()?->can('update', TaskGroup::class) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $sectionId = $this->input('section_id');
        $this->merge([
            'section_id' => ($sectionId === '' || $sectionId === null) ? null : (int) $sectionId,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'section_id' => ['nullable', 'integer', 'exists:sections,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'section_id' => '担当班',
        ];
    }
}
