<?php

namespace App\Http\Requests\Logistics;

use App\Models\LogisticsOperation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CloneLogisticsOperationsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', LogisticsOperation::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'override_existing' => $this->boolean('override_existing', true),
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
            'override_existing' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'source_edition_id' => '複製元の開催回次',
            'target_edition_id' => '複製先の開催回次',
        ];
    }
}
