<?php

namespace App\Http\Requests;

use App\Enums\SectionStaffRole;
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
            'role' => $this->input('role') ?: SectionStaffRole::Member->value,
            'is_day_of' => $this->boolean('is_day_of'),
            'is_fixed' => $this->boolean('is_fixed'),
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
            'role' => ['required', 'string', Rule::in(SectionStaffRole::values())],
            'target_date' => ['nullable', 'date'],
            'is_day_of' => ['boolean'],
            'is_fixed' => ['boolean'],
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
            'edition_section_id' => '担当班',
            'staff_id' => 'スタッフ',
            'role' => '班内役割',
            'target_date' => '対象日',
            'is_day_of' => '当日追加区分',
            'is_fixed' => '専任固定',
            'notes' => '配置メモ',
        ];
    }
}
