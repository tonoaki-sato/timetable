<?php

namespace App\Http\Requests\VisitorMap;

use App\Enums\VisitorMap\VisitorMapSection;
use App\Enums\VisitorMap\VisitorSpotToiletType;
use App\Models\VisitorMap;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVisitorMapSpotRequest extends FormRequest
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
            'visitor_map_category_id' => ['nullable', 'integer', 'exists:visitor_map_categories,id'],
            'map_section' => ['required', 'string', Rule::in(VisitorMapSection::values())],
            'pin_number' => ['nullable', 'integer', 'min:1', 'max:999'],
            'booth_code' => ['nullable', 'string', 'max:40'],
            'name' => ['required', 'string', 'max:100'],
            'sub_category' => ['nullable', 'string', 'max:60'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_cancelled' => ['nullable', 'boolean'],
            'show_on_map' => ['nullable', 'boolean'],
            'show_in_card_list' => ['nullable', 'boolean'],
            'toilet_type' => ['nullable', 'string', Rule::in(VisitorSpotToiletType::values())],
            'has_nursing_room' => ['nullable', 'boolean'],
            'pin_x' => ['nullable', 'numeric', 'min:-200', 'max:3000'],
            'pin_y' => ['nullable', 'numeric', 'min:-200', 'max:3000'],
            'label_text' => ['nullable', 'string', 'max:80'],
            'label_x' => ['nullable', 'numeric', 'min:-200', 'max:3000'],
            'label_y' => ['nullable', 'numeric', 'min:-200', 'max:3000'],
            'show_leader_line' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
