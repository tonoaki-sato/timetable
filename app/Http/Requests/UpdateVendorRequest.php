<?php

namespace App\Http\Requests;

use App\Enums\Goza\GozaMemberType;
use App\Enums\Vendor\VendorContactMethod;
use App\Models\Vendor;
use App\Support\Validation\VendorValidationRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateVendorRequest extends FormRequest
{
    public function authorize(): bool
    {
        $vendor = $this->route('vendor');

        return $vendor instanceof Vendor
            ? ($this->user()?->can('update', $vendor) ?? false)
            : ($this->user()?->can('update', Vendor::class) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $canManageWatchlist = $this->user()?->can('manageWatchlist', Vendor::class) ?? false;

        return VendorValidationRules::rules($canManageWatchlist);
    }

    protected function prepareForValidation(): void
    {
        $merged = [
            'member_type' => $this->input('member_type') ?: GozaMemberType::General->value,
            'contact_method' => $this->input('contact_method') ?: VendorContactMethod::Email->value,
            'is_roadside' => $this->boolean('is_roadside'),
        ];

        if ($this->user()?->can('manageWatchlist', Vendor::class)) {
            $merged['is_watchlisted'] = $this->boolean('is_watchlisted');
        }

        if ($this->input('email') === '') {
            $merged['email'] = null;
        }

        $this->merge($merged);
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return VendorValidationRules::attributes();
    }
}
