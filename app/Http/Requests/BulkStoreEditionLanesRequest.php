<?php

namespace App\Http\Requests;

use App\Models\EditionLane;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BulkStoreEditionLanesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', EditionLane::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'festival_edition_id' => ['required', 'integer', 'exists:festival_editions,id'],
            'lane_ids' => ['required', 'array', 'min:1'],
            'lane_ids.*' => ['integer', Rule::exists('lanes', 'id')->where('is_active', true)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'festival_edition_id' => '開催回次',
            'lane_ids' => '追加する担当班',
        ];
    }
}
