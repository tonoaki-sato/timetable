<?php

namespace App\Http\Requests\VisitorMap;

use App\Enums\VisitorMap\VisitorFacilityKind;
use App\Enums\VisitorMap\VisitorMapSection;
use App\Models\VisitorMap;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVisitorMapFacilityRequest extends FormRequest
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
            'map_section' => ['required', 'string', Rule::in(VisitorMapSection::values())],
            'facility_kind' => ['required', 'string', Rule::in(VisitorFacilityKind::values())],
            'label' => ['nullable', 'string', 'max:80'],
            'pos_x' => ['required', 'numeric', 'min:-200', 'max:3000'],
            'pos_y' => ['required', 'numeric', 'min:-200', 'max:3000'],
            'scale' => ['nullable', 'numeric', 'min:0.5', 'max:2.5'],
            'rotation' => ['nullable', 'integer', 'min:0', 'max:359'],
            'color_hex' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'show_in_legend' => ['nullable', 'boolean'],
        ];
    }
}
