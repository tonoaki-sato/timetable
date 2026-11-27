<?php

namespace App\Http\Requests;

use App\Enums\Goza\GozaVendorRelationType;
use App\Models\Vendor;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVendorRelationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manageRelations', Vendor::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $vendor = $this->route('vendor');
        $vendorId = $vendor instanceof Vendor ? $vendor->id : 0;

        return [
            'related_vendor_id' => [
                'required',
                'integer',
                'exists:vendors,id',
                Rule::notIn([$vendorId]),
            ],
            'relation_type' => ['required', Rule::enum(GozaVendorRelationType::class)],
            'reason' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'related_vendor_id.not_in' => '自分自身を相性・隣接対象に設定することはできません。',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'related_vendor_id' => '相手方の出店者',
            'relation_type' => '関係種別',
            'reason' => '理由メモ',
        ];
    }
}
