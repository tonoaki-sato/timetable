<?php

namespace App\Http\Requests\Logistics;

use App\Models\LogisticsOperation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class GenerateStandardLogisticsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', LogisticsOperation::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'overwrite' => $this->boolean('overwrite', false),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'festival_edition_id' => ['required', 'integer', 'exists:festival_editions,id'],
            'overwrite' => ['boolean'],
        ];
    }
}
