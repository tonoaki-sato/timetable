<?php

namespace App\Http\Requests;

use App\Models\EditionSection;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateEditionSectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $editionSection = $this->route('editionSection');

        return $editionSection instanceof EditionSection
            ? ($this->user()?->can('update', $editionSection) ?? false)
            : ($this->user()?->can('update', EditionSection::class) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $merge = [];

        if ($this->has('meeting_point')) {
            $meetingPoint = $this->input('meeting_point');
            $merge['meeting_point'] = (is_string($meetingPoint) && trim($meetingPoint) === '') ? null : (is_string($meetingPoint) ? trim($meetingPoint) : $meetingPoint);
        }

        if ($this->has('notes')) {
            $notes = $this->input('notes');
            $merge['notes'] = (is_string($notes) && trim($notes) === '') ? null : $notes;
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
        return [
            'meeting_point' => ['nullable', 'string', 'max:120'],
            'leader_staff_ids' => ['nullable', 'array'],
            'leader_staff_ids.*' => ['integer', 'exists:staff,id'],
            'member_staff_ids' => ['nullable', 'array'],
            'member_staff_ids.*' => ['integer', 'exists:staff,id'],
            'sync_assignments' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'meeting_point' => '集合場所',
            'leader_staff_ids' => '班長・主担当',
            'member_staff_ids' => 'メンバー',
            'notes' => '体制メモ',
        ];
    }
}
