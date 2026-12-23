<?php

namespace App\Http\Requests;

use App\Models\EditionLane;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AttachFixedStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', EditionLane::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $editionId = (int) $this->input('festival_edition_id');

        return [
            'festival_edition_id' => ['required', 'integer', 'exists:festival_editions,id'],
            'edition_lane_id' => [
                'required',
                'integer',
                Rule::exists('edition_lanes', 'id')->where('festival_edition_id', $editionId),
            ],
            'staff_id' => ['required', 'integer', 'exists:staff,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'festival_edition_id' => '開催回次',
            'edition_lane_id' => '担当班',
            'staff_id' => 'スタッフ',
        ];
    }
}
