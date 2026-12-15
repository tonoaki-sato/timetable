<?php

namespace App\Http\Requests\SiteMap;

use App\Enums\ConeCalloutColor;
use App\Enums\SiteMapType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Override;

class UpdateSiteMapLogisticsCalloutRequest extends AbstractSiteMapObjectRequest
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
            'target_route_id' => ['nullable', 'integer', 'exists:site_map_logistics_routes,id'],
            'target_point_id' => ['nullable', 'integer', 'exists:site_map_logistics_points,id'],
            'anchor_x' => ['nullable', 'numeric'],
            'anchor_y' => ['nullable', 'numeric'],
            'box_x' => ['nullable', 'numeric'],
            'box_y' => ['nullable', 'numeric'],
            'box_width' => ['nullable', 'numeric', 'min:20', 'max:300'],
            'box_height' => ['nullable', 'numeric', 'min:12', 'max:200'],
            'title' => ['nullable', 'string', 'max:100'],
            'body' => ['nullable', 'string', 'max:1000'],
            'color_theme' => ['nullable', 'string', Rule::in(ConeCalloutColor::values())],
            'font_size' => ['nullable', 'numeric', 'min:3', 'max:24'],
        ];
    }
}
