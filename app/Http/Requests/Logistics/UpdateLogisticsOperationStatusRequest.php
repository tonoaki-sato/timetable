<?php

namespace App\Http\Requests\Logistics;

use App\Enums\LogisticsOperationStatus;
use App\Models\LogisticsOperation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLogisticsOperationStatusRequest extends FormRequest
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
        return [
            'status' => ['required', 'string', Rule::in(LogisticsOperationStatus::values())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'status' => '進捗ステータス',
        ];
    }
}
