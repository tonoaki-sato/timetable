<?php

namespace App\Http\Requests\SiteMap;

use App\Enums\SiteMapType;
use Illuminate\Contracts\Validation\ValidationRule;
use Override;

class BulkUpdateSiteMapBoothPlacementsRequest extends AbstractSiteMapObjectRequest
{
    #[Override]
    protected function expectedMapType(): SiteMapType
    {
        return SiteMapType::BoothFacility;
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
