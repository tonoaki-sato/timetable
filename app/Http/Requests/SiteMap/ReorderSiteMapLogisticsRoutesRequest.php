<?php

namespace App\Http\Requests\SiteMap;

use App\Enums\SiteMapType;
use Illuminate\Contracts\Validation\ValidationRule;
use Override;

class ReorderSiteMapLogisticsRoutesRequest extends AbstractSiteMapObjectRequest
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
            'ordered_ids' => ['required', 'array', 'min:1'],
            'ordered_ids.*' => ['required', 'integer', 'exists:site_map_logistics_routes,id'],
        ];
    }
}
