<?php

namespace App\Http\Requests\SiteMap;

use App\Enums\LogisticsPointType;
use App\Enums\SiteMapType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Override;

class UpdateSiteMapLogisticsPointRequest extends AbstractSiteMapObjectRequest
{
    #[Override]
    protected function expectedMapType(): SiteMapType
    {
        return SiteMapType::LogisticsRoute;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'location_id' => ['nullable', 'integer', 'exists:locations,id'],
            'point_type' => ['nullable', 'string', Rule::in(LogisticsPointType::values())],
            'label' => ['nullable', 'string', 'max:100'],
            'pos_x' => ['nullable', 'numeric'],
            'pos_y' => ['nullable', 'numeric'],
            'color_hex' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'display_order' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
