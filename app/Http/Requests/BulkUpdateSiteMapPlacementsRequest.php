<?php

namespace App\Http\Requests;

use App\Models\SiteMapPlacement;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class BulkUpdateSiteMapPlacementsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', SiteMapPlacement::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'integer'],
            'items.*.pos_x' => ['nullable', 'numeric'],
            'items.*.pos_y' => ['nullable', 'numeric'],
            'items.*.width' => ['nullable', 'numeric', 'min:1'],
            'items.*.height' => ['nullable', 'numeric', 'min:1'],
            'items.*.rotation' => ['nullable', 'integer'],
            'items.*.is_rotation_locked' => ['nullable', 'boolean'],
            'items.*.show_hygiene_circle' => ['nullable', 'boolean'],
            'items.*.arc_start_angle' => ['nullable', 'integer'],
            'items.*.arc_end_angle' => ['nullable', 'integer'],
        ];
    }
}
