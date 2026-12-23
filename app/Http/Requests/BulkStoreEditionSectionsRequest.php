<?php

namespace App\Http\Requests;

use App\Models\EditionSection;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BulkStoreEditionSectionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', EditionSection::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'festival_edition_id' => ['required', 'integer', 'exists:festival_editions,id'],
            'section_ids' => ['required', 'array', 'min:1'],
            'section_ids.*' => ['integer', Rule::exists('sections', 'id')->where('is_active', true)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'festival_edition_id' => '開催回次',
            'section_ids' => '追加する担当班',
        ];
    }
}
