<?php

namespace App\Http\Requests;

use App\Enums\SiteMapShape;
use App\Models\SiteMapPlacement;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSiteMapPlacementRequest extends FormRequest
{
    public function authorize(): bool
    {
        $placement = $this->route('placement');

        return $placement instanceof SiteMapPlacement
            ? ($this->user()?->can('update', $placement) ?? false)
            : ($this->user()?->can('update', SiteMapPlacement::class) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'shape' => ['nullable', Rule::enum(SiteMapShape::class)],
            'label_override' => ['nullable', 'string', 'max:120'],
            'font_size' => ['nullable', 'numeric', 'min:2', 'max:36'],
            'pos_x' => ['nullable', 'numeric'],
            'pos_y' => ['nullable', 'numeric'],
            'width' => ['nullable', 'numeric', 'min:1'],
            'height' => ['nullable', 'numeric', 'min:1'],
            'rotation' => ['nullable', 'integer'],
            'is_rotation_locked' => ['nullable', 'boolean'],
            'show_hygiene_circle' => ['nullable', 'boolean'],
            'arc_start_angle' => ['nullable', 'integer'],
            'arc_end_angle' => ['nullable', 'integer'],
        ];
    }
}
