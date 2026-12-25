<?php

namespace App\Http\Requests;

use App\Models\Equipment;
use App\Support\Validation\EquipmentValidationRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreEquipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Equipment::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return EquipmentValidationRules::rules(type: (string) $this->input('type'));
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
