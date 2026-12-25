<?php

namespace App\Http\Requests\Goza;

use App\Models\GozaApplication;
use App\Support\Validation\CsvUploadValidationRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class PreviewGozaWebCsvRequest extends FormRequest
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
        return array_merge(
            [
                'festival_edition_id' => ['required', 'integer', 'exists:festival_editions,id'],
            ],
            CsvUploadValidationRules::rules(5120)
        );
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return CsvUploadValidationRules::messages();
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return array_merge(
            ['festival_edition_id' => '対象開催回次'],
            CsvUploadValidationRules::attributes()
        );
    }
}
