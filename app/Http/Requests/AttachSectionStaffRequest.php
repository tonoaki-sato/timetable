<?php

namespace App\Http\Requests;

use App\Enums\AssignmentPhase;
use App\Enums\StaffMobilityType;
use App\Models\EditionSection;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AttachSectionStaffRequest extends FormRequest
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
            'assignment_phase' => $this->input('assignment_phase') ?: AssignmentPhase::Planned->value,
            'mobility_type' => $this->input('mobility_type') ?: StaffMobilityType::Flexible->value,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $editionId = (int) $this->input('festival_edition_id');

        return [
            'festival_edition_id' => ['required', 'integer', 'exists:festival_editions,id'],
            'edition_section_id' => [
                'required',
                'integer',
                Rule::exists('edition_sections', 'id')->where('festival_edition_id', $editionId),
            ],
            'staff_id' => ['required', 'integer', 'exists:staff,id'],
            'assignment_phase' => ['required', 'string', Rule::in(AssignmentPhase::values())],
            'mobility_type' => ['required', 'string', Rule::in(StaffMobilityType::values())],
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
            'edition_section_id' => '担当班',
            'staff_id' => 'スタッフ',
            'assignment_phase' => '配置段階',
            'mobility_type' => '流動性区分',
            'target_date' => '対象日',
            'notes' => '配置メモ',
        ];
    }
}
