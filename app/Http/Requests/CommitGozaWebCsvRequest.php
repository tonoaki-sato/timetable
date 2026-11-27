<?php

namespace App\Http\Requests;

use App\Models\GozaApplication;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CommitGozaWebCsvRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('import', GozaApplication::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'preview_token' => ['required', 'string', 'max:100'],
            'rows' => ['nullable', 'array'],
            'rows.*.action' => ['required', Rule::in(['import', 'test_excluded', 'skip'])],
            'rows.*.vendor_id' => ['nullable', 'integer', 'exists:vendors,id'],
            'rows.*.weight_rental_item_id' => ['nullable', 'integer', 'exists:goza_rental_items,id'],
        ];
    }
}
