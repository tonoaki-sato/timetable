<?php

namespace App\Http\Requests;

use App\Enums\EquipmentPlanStatus;
use App\Models\EquipmentLogisticsPlan;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEquipmentLogisticsPlanStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $plan = $this->route('plan');

        return $plan instanceof EquipmentLogisticsPlan
            ? ($this->user()?->can('update', $plan) ?? false)
            : false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::enum(EquipmentPlanStatus::class)],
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
