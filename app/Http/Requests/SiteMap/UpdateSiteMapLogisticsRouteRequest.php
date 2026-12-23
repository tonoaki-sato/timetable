<?php

namespace App\Http\Requests\SiteMap;

use App\Enums\LogisticsDayPhase;
use App\Enums\LogisticsRouteDirection;
use App\Enums\SiteMapType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Override;

class UpdateSiteMapLogisticsRouteRequest extends AbstractSiteMapObjectRequest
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
            'step_number' => ['nullable', 'integer', 'min:1', 'max:999'],
            'day_phase' => ['nullable', 'string', Rule::in(LogisticsDayPhase::values())],
            'start_time' => ['nullable', 'string', 'max:10'],
            'end_time' => ['nullable', 'string', 'max:10'],
            'timing_note' => ['nullable', 'string', 'max:120'],
            'operator_label' => ['nullable', 'string', 'max:60'],
            'direction' => ['nullable', 'string', Rule::in(LogisticsRouteDirection::values())],
            'title' => ['nullable', 'string', 'max:100'],
            'from_point_id' => ['nullable', 'integer', 'exists:site_map_logistics_points,id'],
            'to_point_id' => ['nullable', 'integer', 'exists:site_map_logistics_points,id'],
            'color_hex' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'stroke_style' => ['nullable', 'string', Rule::in(['solid', 'dashed', 'dotted'])],
            'stroke_width' => ['nullable', 'numeric', 'min:0.5', 'max:10'],
            'waypoints' => ['nullable', 'array', 'min:2'],
            'waypoints.*.x' => ['required_with:waypoints', 'numeric'],
            'waypoints.*.y' => ['required_with:waypoints', 'numeric'],
            'label_pos_x' => ['nullable', 'numeric'],
            'label_pos_y' => ['nullable', 'numeric'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
