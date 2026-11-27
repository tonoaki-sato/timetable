<?php

namespace App\Http\Requests;

use App\Models\GozaPricingSetting;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateGozaPricingSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage', GozaPricingSetting::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'label' => ['required', 'string', 'max:100'],
            'amount' => ['required', 'integer', 'min:0', 'max:1000000'],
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
            'label' => '設定名称',
            'amount' => '単価',
            'revised_at' => '改定日',
            'revision_note' => '時世改定メモ',
        ];
    }
}
