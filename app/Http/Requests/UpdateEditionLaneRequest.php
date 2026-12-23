<?php

namespace App\Http\Requests;

use App\Models\EditionLane;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateEditionLaneRequest extends FormRequest
{
    public function authorize(): bool
    {
        $editionLane = $this->route('editionLane');

        return $editionLane instanceof EditionLane
            ? ($this->user()?->can('update', $editionLane) ?? false)
            : ($this->user()?->can('update', EditionLane::class) ?? false);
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
            'fixed_staff_ids' => ['nullable', 'array'],
            'fixed_staff_ids.*' => ['integer', 'exists:staff,id'],
            'sync_fixed_staff' => ['nullable', 'boolean'],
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
            'fixed_staff_ids' => '固定スタッフ',
            'notes' => '体制メモ',
        ];
    }
}
