<?php

namespace App\Http\Requests\Goza;

use App\Enums\Vendor\VendorEvaluationGrade;
use App\Models\Vendor;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BulkSaveGozaEvaluationsRequest extends FormRequest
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
            'evaluations' => ['required', 'array'],
            'evaluations.*.vendor_id' => ['required', 'integer', 'exists:vendors,id'],
            'evaluations.*.grade' => ['required', Rule::enum(VendorEvaluationGrade::class)],
            'evaluations.*.issue_tags' => ['nullable', 'string', 'max:500'],
            'evaluations.*.notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'festival_edition_id' => '開催回次',
            'evaluations' => '評価データ一覧',
            'evaluations.*.grade' => '評価ランク',
            'evaluations.*.issue_tags' => '悪い点タグ',
            'evaluations.*.notes' => '評価メモ',
        ];
    }
}
