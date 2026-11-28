<?php

namespace App\Http\Requests;

use App\Enums\WorkspaceMode;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateWorkspaceContextRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && (bool) $this->user()->is_active;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'festival_edition_id' => ['nullable', 'integer', 'exists:festival_editions,id'],
            'timetable_id' => ['nullable', 'integer', 'exists:timetables,id'],
            'mode' => ['nullable', 'string', Rule::in(WorkspaceMode::values())],
            'changed_field' => ['nullable', 'string', Rule::in(['edition', 'timetable', 'mode'])],
            'current_url' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
