<?php

namespace App\Http\Requests\SiteMap;

use App\Enums\BarricadeType;
use App\Enums\SiteMapType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Override;

class StoreSiteMapConeBarricadeRequest extends AbstractSiteMapObjectRequest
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
            'barricade_type' => ['required', 'string', Rule::in(BarricadeType::values())],
            'pos_x' => ['required', 'numeric'],
            'pos_y' => ['required', 'numeric'],
            'rotation' => ['nullable', 'integer'],
            'label' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
