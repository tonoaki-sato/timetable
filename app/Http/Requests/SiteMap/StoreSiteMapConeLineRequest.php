<?php

namespace App\Http\Requests\SiteMap;

use App\Enums\ConeBarStyle;
use App\Enums\ConeColor;
use App\Enums\SiteMapType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Override;

class StoreSiteMapConeLineRequest extends AbstractSiteMapObjectRequest
{
    #[Override]
    protected function expectedMapType(): SiteMapType
    {
        return SiteMapType::Cone;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'equipment_id' => ['nullable', 'integer', 'exists:equipments,id'],
            'weight_equipment_id' => ['nullable', 'integer', 'exists:equipments,id'],
            'bar_equipment_id' => ['nullable', 'integer', 'exists:equipments,id'],
            'start_x' => ['required', 'numeric'],
            'start_y' => ['required', 'numeric'],
            'end_x' => ['required', 'numeric'],
            'end_y' => ['required', 'numeric'],
            'color' => ['nullable', 'string', Rule::in(ConeColor::values())],
            'bar_style' => ['nullable', 'string', Rule::in(ConeBarStyle::values())],
            'pitch_mode' => ['nullable', 'string', Rule::in(['even_max_2m', 'fixed_2m'])],
            'start_cone_id' => ['nullable', 'integer', 'exists:cone_map_cones,id'],
            'label_prefix' => ['nullable', 'string', 'max:30'],
        ];
    }
}
