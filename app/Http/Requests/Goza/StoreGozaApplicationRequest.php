<?php

namespace App\Http\Requests\Goza;

use App\Enums\Vendor\VendorContactMethod;
use App\Models\GozaApplication;
use App\Support\Validation\GozaApplicationValidationRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreGozaApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', GozaApplication::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $canAdjustFee = $this->user()?->can('adjustFee', GozaApplication::class) ?? false;

        return GozaApplicationValidationRules::mutationRules(true, $canAdjustFee);
    }

    protected function prepareForValidation(): void
    {
        $merged = [
            'participant_list_submitted' => $this->boolean('participant_list_submitted'),
            'has_in_store_handwash' => $this->boolean('has_in_store_handwash'),
            'food_labeling_confirmed' => $this->boolean('food_labeling_confirmed'),
            'ng_food_checked' => $this->boolean('ng_food_checked'),
            'is_own_storefront' => $this->boolean('is_own_storefront'),
            'needs_three_side_screen' => $this->boolean('needs_three_side_screen'),
            'brings_own_screen' => $this->boolean('brings_own_screen'),
            'agreed_rules' => $this->boolean('agreed_rules'),
            'is_confirmed' => $this->boolean('is_confirmed'),
            'new_vendor_contact_method' => $this->input('new_vendor_contact_method') ?: VendorContactMethod::Email->value,
        ];

        if ($this->input('vendor_id') === '') {
            $merged['vendor_id'] = null;
        }
        if ($this->input('new_vendor_email') === '') {
            $merged['new_vendor_email'] = null;
        }
        if ($this->user()?->can('adjustFee', GozaApplication::class)) {
            $merged['fee_adjustment'] = (int) ($this->input('fee_adjustment', 0) ?? 0);
        } else {
            $this->request->remove('fee_adjustment');
            $this->request->remove('adjustment_reason');
        }

        $this->merge($merged);
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return GozaApplicationValidationRules::attributes();
    }
}
