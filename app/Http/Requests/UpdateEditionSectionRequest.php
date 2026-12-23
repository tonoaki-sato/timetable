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

        if ($this->has('lead_staff_id')) {
            $leadId = $this->input('lead_staff_id');
            $merge['lead_staff_id'] = ($leadId === '' || $leadId === null) ? null : (int) $leadId;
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
            'lead_staff_id' => ['nullable', 'integer', 'exists:staff,id'],
            'member_staff_ids' => ['nullable', 'array'],
            'member_staff_ids.*' => ['integer', 'exists:staff,id'],
            'sync_members' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'lead_staff_id' => '班長・主担当',
            'member_staff_ids' => 'メンバー',
            'notes' => '体制メモ',
        ];
    }
}
