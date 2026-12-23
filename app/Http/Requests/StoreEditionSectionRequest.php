<?php

namespace App\Http\Requests;

use App\Models\EditionSection;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEditionSectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', EditionSection::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $leadId = $this->input('lead_staff_id');
        $notes = $this->input('notes');

        $this->merge([
            'festival_edition_id' => (int) $this->input('festival_edition_id'),
            'lead_staff_id' => ($leadId === '' || $leadId === null) ? null : (int) $leadId,
            'notes' => (is_string($notes) && trim($notes) === '') ? null : $notes,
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
            'section_id' => [
                'required',
                'integer',
                Rule::exists('sections', 'id')->where('is_active', true),
                Rule::unique('edition_sections', 'section_id')->where('festival_edition_id', $editionId),
            ],
            'lead_staff_id' => ['nullable', 'integer', 'exists:staff,id'],
            'member_staff_ids' => ['nullable', 'array'],
            'member_staff_ids.*' => ['integer', 'exists:staff,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'festival_edition_id' => '開催回次',
            'section_id' => '担当班マスター',
            'lead_staff_id' => '班長・主担当',
            'member_staff_ids' => 'メンバー',
            'notes' => '体制メモ',
        ];
    }
}
