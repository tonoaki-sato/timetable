<?php

namespace App\Http\Requests\SiteMap;

use App\Enums\ConeBarStyle;
use App\Enums\SiteMapType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Override;

class StoreSiteMapConeBarRequest extends AbstractSiteMapObjectRequest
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
            'start_cone_id' => ['required', 'integer', 'exists:cone_map_cones,id'],
            'end_cone_id' => ['required', 'integer', 'exists:cone_map_cones,id', 'different:start_cone_id'],
            'bar_style' => ['nullable', 'string', Rule::in(ConeBarStyle::values())],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
