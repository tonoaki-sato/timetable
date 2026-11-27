<?php

namespace App\Http\Requests;

use App\Models\Equipment;
use App\Support\Validation\CsvUploadValidationRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ImportEquipmentsCsvRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', Equipment::class) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return CsvUploadValidationRules::rules(2048);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return CsvUploadValidationRules::messages();
    }

    /**
     * 属性名の日本語化
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return CsvUploadValidationRules::attributes();
    }
}
