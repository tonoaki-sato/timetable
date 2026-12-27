<?php

namespace App\Http\Requests\VisitorMap;

use App\Enums\VisitorMap\VisitorMapSection;
use App\Enums\VisitorMap\VisitorSpotToiletType;
use App\Models\VisitorMap;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateVisitorMapSpotRequest extends FormRequest
{
    public function authorize(): bool
    {
        $map = $this->route('visitorMap');

        return $this->user()?->can('update', $map instanceof VisitorMap ? $map : VisitorMap::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'visitor_map_category_id' => ['sometimes', 'nullable', 'integer', 'exists:visitor_map_categories,id'],
            'map_section' => ['sometimes', 'required', 'string', Rule::in(VisitorMapSection::values())],
            'pin_number' => ['sometimes', 'integer', 'min:1', 'max:999'],
            'booth_code' => ['sometimes', 'nullable', 'string', 'max:40'],
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'sub_category' => ['sometimes', 'nullable', 'string', 'max:60'],
            'description' => ['sometimes', 'nullable', 'string', 'max:500'],
            'is_cancelled' => ['sometimes', 'boolean'],
            'show_on_map' => ['sometimes', 'boolean'],
            'show_in_card_list' => ['sometimes', 'boolean'],
            'toilet_type' => ['sometimes', 'nullable', 'string', Rule::in(VisitorSpotToiletType::values())],
            'has_nursing_room' => ['sometimes', 'boolean'],
            'pin_x' => ['sometimes', 'nullable', 'numeric', 'min:-200', 'max:3000'],
            'pin_y' => ['sometimes', 'nullable', 'numeric', 'min:-200', 'max:3000'],
            'label_text' => ['sometimes', 'nullable', 'string', 'max:80'],
            'label_x' => ['sometimes', 'nullable', 'numeric', 'min:-200', 'max:3000'],
            'label_y' => ['sometimes', 'nullable', 'numeric', 'min:-200', 'max:3000'],
            'show_leader_line' => ['sometimes', 'boolean'],
            'display_order' => ['sometimes', 'integer', 'min:0', 'max:99999'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:1000'],
        ];
    }
}
