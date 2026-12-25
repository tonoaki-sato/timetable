<?php

namespace App\Http\Requests;

use App\Enums\Vendor\VendorEvaluationGrade;
use App\Models\Vendor;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVendorEvaluationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manageEvaluations', Vendor::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'festival_edition_id' => ['required', 'integer', 'exists:festival_editions,id'],
            'grade' => ['required', Rule::enum(VendorEvaluationGrade::class)],
            'issue_tags' => ['nullable', 'array', 'max:10'],
            'issue_tags.*' => ['string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $rawTags = $this->input('issue_tags');
        if (is_string($rawTags)) {
            $tags = array_values(array_filter(array_map('trim', explode(',', $rawTags))));
            $this->merge(['issue_tags' => $tags]);
        }
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'festival_edition_id' => '開催回次',
            'grade' => '評価ランク',
            'issue_tags' => '悪い点タグ',
            'notes' => '評価・振り返りメモ',
        ];
    }
}
