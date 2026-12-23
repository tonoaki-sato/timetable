<?php

namespace App\Http\Requests;

use App\Models\EditionSection;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CopyEditionSectionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', EditionSection::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'copy_staff' => $this->has('copy_staff') ? $this->boolean('copy_staff') : true,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'source_edition_id' => ['required', 'integer', 'exists:festival_editions,id', 'different:target_edition_id'],
            'target_edition_id' => ['required', 'integer', 'exists:festival_editions,id'],
            'copy_staff' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'source_edition_id' => 'コピー元の開催回次',
            'target_edition_id' => 'コピー先の開催回次',
            'copy_staff' => '班長・固定メンバーも引き継ぐ',
        ];
    }
}
