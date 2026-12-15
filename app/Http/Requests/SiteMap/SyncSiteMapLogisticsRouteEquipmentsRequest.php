<?php

namespace App\Http\Requests\SiteMap;

use App\Enums\SiteMapType;
use Illuminate\Contracts\Validation\ValidationRule;
use Override;

class SyncSiteMapLogisticsRouteEquipmentsRequest extends AbstractSiteMapObjectRequest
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
            'equipments' => ['present', 'array'],
            'equipments.*.equipment_id' => ['required', 'integer', 'exists:equipments,id'],
            'equipments.*.quantity' => ['required', 'integer', 'min:1', 'max:99999'],
            'equipments.*.notes' => ['nullable', 'string', 'max:255'],
        ];
    }
}
