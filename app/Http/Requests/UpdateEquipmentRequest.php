<?php

namespace App\Http\Requests;

use App\Enums\EquipmentCategory;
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

        return EquipmentValidationRules::rules($equipmentId);
    }

    protected function prepareForValidation(): void
    {
        $merged = [
            'category' => $this->input('category', EquipmentCategory::Other->value) ?: EquipmentCategory::Other->value,
            'is_approximate_quantity' => $this->boolean('is_approximate_quantity'),
            'is_purchasable_on_shortage' => $this->boolean('is_purchasable_on_shortage'),
            'checkout_rule' => $this->input('checkout_rule', 'free') ?: 'free',
        ];

        $rawCode = $this->input('code');
        if (is_string($rawCode)) {
            $trimmedCode = trim($rawCode);
            $merged['code'] = $trimmedCode === '' ? null : $trimmedCode;
        }

        $rawSpecification = $this->input('specification');
        if (is_string($rawSpecification)) {
            $trimmedSpecification = trim($rawSpecification);
            $merged['specification'] = $trimmedSpecification === '' ? null : $trimmedSpecification;
        }

        if ($this->input('quantity') === '') {
            $merged['quantity'] = null;
        }

        if ($this->input('type') === 'rental') {
            $merged['quantity'] = null;
            $merged['is_approximate_quantity'] = false;
            $merged['is_purchasable_on_shortage'] = false;
            $merged['storage_location_id'] = null;

            $rawPrice = $this->input('rental_unit_price');
            $merged['rental_unit_price'] = ($rawPrice === '' || $rawPrice === null) ? null : $rawPrice;

            $rawRevisedAt = $this->input('rental_price_revised_at');
            $merged['rental_price_revised_at'] = is_string($rawRevisedAt) && trim($rawRevisedAt) !== ''
                ? trim($rawRevisedAt)
                : null;

            $rawNote = $this->input('rental_price_revision_note');
            $merged['rental_price_revision_note'] = is_string($rawNote) && trim($rawNote) !== ''
                ? trim($rawNote)
                : null;
        } else {
            if ($this->input('storage_location_id') === '') {
                $merged['storage_location_id'] = null;
            }
            $merged['rental_unit_price'] = null;
            $merged['rental_price_revised_at'] = null;
            $merged['rental_price_revision_note'] = null;
        }

        $this->merge($merged);
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return EquipmentValidationRules::attributes();
    }
}
