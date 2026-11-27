<?php

namespace App\Http\Requests\Goza;

use App\Models\GozaDayCheckin;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateGozaSetupCheckRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', GozaDayCheckin::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'weight_checked' => $this->boolean('weight_checked'),
            'screen_checked' => $this->boolean('screen_checked'),
            'permit_displayed' => $this->boolean('permit_displayed'),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'weight_checked' => ['boolean'],
            'screen_checked' => ['boolean'],
            'permit_displayed' => ['boolean'],
        ];
    }
}
