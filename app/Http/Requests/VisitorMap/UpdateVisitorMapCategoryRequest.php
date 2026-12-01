<?php

namespace App\Http\Requests\VisitorMap;

use App\Enums\VisitorMap\VisitorCategoryIcon;
use App\Models\VisitorMap;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateVisitorMapCategoryRequest extends FormRequest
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
            'name' => ['sometimes', 'required', 'string', 'max:60'],
            'color_hex' => ['sometimes', 'required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'icon_key' => ['sometimes', 'required', 'string', Rule::in(VisitorCategoryIcon::values())],
            'display_order' => ['sometimes', 'integer', 'min:0', 'max:9999'],
            'is_visible_in_legend' => ['sometimes', 'boolean'],
        ];
    }
}
