<?php

namespace App\Http\Requests\VisitorMap;

use App\Enums\VisitorMap\VisitorCategoryIcon;
use App\Models\VisitorMap;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVisitorMapCategoryRequest extends FormRequest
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
            'code' => ['required', 'string', 'max:40'],
            'name' => ['required', 'string', 'max:60'],
            'color_hex' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'icon_key' => ['nullable', 'string', Rule::in(VisitorCategoryIcon::values())],
            'display_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_visible_in_legend' => ['nullable', 'boolean'],
        ];
    }
}
