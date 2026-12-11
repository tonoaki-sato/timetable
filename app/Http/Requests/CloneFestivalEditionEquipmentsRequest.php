<?php

namespace App\Http\Requests;

use App\Models\Equipment;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CloneFestivalEditionEquipmentsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', Equipment::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'festival_edition_id' => ['required', 'integer', 'exists:festival_editions,id'],
            'source_edition_id' => ['required', 'integer', 'exists:festival_editions,id', 'different:festival_edition_id'],
            'overwrite' => ['nullable', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'overwrite' => $this->boolean('overwrite'),
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'festival_edition_id' => 'コピー先開催回次',
            'source_edition_id' => 'コピー元開催回次',
            'overwrite' => '既存データ上書きフラグ',
        ];
    }
}
