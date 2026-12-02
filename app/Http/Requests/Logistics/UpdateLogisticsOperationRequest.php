<?php

namespace App\Http\Requests\Logistics;

use App\Models\LogisticsOperation;
use Illuminate\Contracts\Validation\ValidationRule;

class UpdateLogisticsOperationRequest extends LogisticsOperationFormRequest
{
    public function authorize(): bool
    {
        $operation = $this->route('operation');

        return $operation instanceof LogisticsOperation
            && ($this->user()?->can('update', $operation) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->baseRules();
    }
}
