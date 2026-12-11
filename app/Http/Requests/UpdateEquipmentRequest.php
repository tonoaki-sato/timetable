<?php

namespace App\Http\Requests;

use App\Models\Equipment;
use App\Support\Validation\EquipmentValidationRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateEquipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $equipment = $this->route('equipment');
        $equipmentId = $equipment instanceof Equipment ? $equipment->id : null;

        return EquipmentValidationRules::rules(
            ignoreEquipmentId: $equipmentId,
            type: (string) $this->input('type')
        );
    }

    protected function prepareForValidation(): void
    {
        $this->merge(EquipmentValidationRules::normalizeInput($this));
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return EquipmentValidationRules::attributes();
    }
}
