<?php

namespace App\Http\Requests\Goza;

use App\Models\GozaFeeMaster;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateGozaFeeMasterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage', GozaFeeMaster::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'display_label' => ['required', 'string', 'max:100'],
            'member_first_unit_fee' => ['required', 'integer', 'min:0', 'max:1000000'],
            'member_extra_unit_fee' => ['required', 'integer', 'min:0', 'max:1000000'],
            'general_unit_fee' => ['required', 'integer', 'min:0', 'max:1000000'],
            'revised_at' => ['nullable', 'date'],
            'revision_note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'display_label' => '表示名称',
            'member_first_unit_fee' => '加盟店1区画目単価',
            'member_extra_unit_fee' => '加盟店2区画目以降単価',
            'general_unit_fee' => '一般単価',
            'revised_at' => '改定日',
            'revision_note' => '時世改定メモ',
        ];
    }
}
