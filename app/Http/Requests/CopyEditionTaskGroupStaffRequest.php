<?php

namespace App\Http\Requests;

use App\Models\EditionSection;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CopyEditionTaskGroupStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', EditionSection::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'source_edition_id' => ['required', 'integer', 'exists:festival_editions,id'],
            'target_edition_id' => ['required', 'integer', 'exists:festival_editions,id', 'different:source_edition_id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'source_edition_id' => 'コピー元開催回次',
            'target_edition_id' => 'コピー先開催回次',
        ];
    }
}
