<?php

namespace App\Http\Requests\SiteMap;

use App\Enums\SiteMapCalloutColor;
use App\Enums\SiteMapType;
use App\Models\SiteMap;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateSiteMapCalloutRequest extends FormRequest
{
    public function authorize(): bool
    {
        $siteMap = $this->route('siteMap');

        return $siteMap instanceof SiteMap
            ? ($this->user()?->can('update', $siteMap) ?? false)
            : ($this->user()?->can('update', SiteMap::class) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'show_leader' => ['nullable', 'boolean'],
            'target_placement_id' => ['nullable', 'integer', 'exists:site_map_placements,id'],
            'target_cone_id' => ['nullable', 'integer', 'exists:site_map_cones,id'],
            'target_barricade_id' => ['nullable', 'integer', 'exists:site_map_barricades,id'],
            'target_route_id' => ['nullable', 'integer', 'exists:site_map_logistics_routes,id'],
            'target_point_id' => ['nullable', 'integer', 'exists:site_map_logistics_points,id'],
            'anchor_x' => ['nullable', 'numeric'],
            'anchor_y' => ['nullable', 'numeric'],
            'box_x' => ['nullable', 'numeric'],
            'box_y' => ['nullable', 'numeric'],
            'box_width' => ['nullable', 'numeric', 'min:20', 'max:300'],
            'box_height' => ['nullable', 'numeric', 'min:12', 'max:200'],
            'title' => ['nullable', 'string', 'max:80'],
            'body' => ['nullable', 'string', 'max:500'],
            'color_theme' => ['nullable', 'string', Rule::in(SiteMapCalloutColor::values())],
            'font_size' => ['nullable', 'numeric', 'min:3', 'max:24'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $siteMap = $this->route('siteMap');
            if (! $siteMap instanceof SiteMap) {
                return;
            }

            $targetKeys = [
                'target_placement_id',
                'target_cone_id',
                'target_barricade_id',
                'target_route_id',
                'target_point_id',
            ];

            $nonNullTargets = array_values(array_filter(
                $targetKeys,
                fn (string $key): bool => $this->input($key) !== null && $this->input($key) !== ''
            ));

            if (count($nonNullTargets) > 1) {
                $validator->errors()->add('target', '吹き出しの紐づけ先は1つだけ指定してください。');

                return;
            }

            $allowedByType = match ($siteMap->mapTypeEnum()) {
                SiteMapType::BoothFacility => ['target_placement_id'],
                SiteMapType::Cone => ['target_cone_id', 'target_barricade_id'],
                SiteMapType::LogisticsRoute => ['target_route_id', 'target_point_id'],
            };

            foreach ($nonNullTargets as $key) {
                if (! in_array($key, $allowedByType, true)) {
                    $validator->errors()->add($key, 'この図面種別では指定した紐づけ先を利用できません。');
                }
            }
        });
    }
}
