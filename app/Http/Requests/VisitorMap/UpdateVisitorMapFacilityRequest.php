<?php

namespace App\Http\Requests\VisitorMap;

use App\Enums\VisitorMap\VisitorFacilityKind;
use App\Enums\VisitorMap\VisitorMapSection;
use App\Models\VisitorMap;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateVisitorMapFacilityRequest extends FormRequest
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
            'map_section' => ['sometimes', 'required', 'string', Rule::in(VisitorMapSection::values())],
            'facility_kind' => ['sometimes', 'required', 'string', Rule::in(VisitorFacilityKind::values())],
            'label' => ['sometimes', 'nullable', 'string', 'max:80'],
            'pos_x' => ['sometimes', 'numeric', 'min:-200', 'max:3000'],
            'pos_y' => ['sometimes', 'numeric', 'min:-200', 'max:3000'],
            'scale' => ['sometimes', 'numeric', 'min:0.5', 'max:2.5'],
            'rotation' => ['sometimes', 'integer', 'min:0', 'max:359'],
            'color_hex' => ['sometimes', 'nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'show_in_legend' => ['sometimes', 'boolean'],
        ];
    }
}
