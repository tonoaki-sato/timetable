<?php

namespace App\Http\Requests\Logistics;

use App\Models\LogisticsOperation;
use Illuminate\Contracts\Validation\ValidationRule;

class StoreLogisticsOperationRequest extends LogisticsOperationFormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', LogisticsOperation::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return array_merge([
            'festival_edition_id' => ['nullable', 'integer', 'exists:festival_editions,id'],
        ], $this->baseRules());
    }
}
