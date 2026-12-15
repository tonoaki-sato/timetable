<?php

namespace App\Http\Requests\SiteMap;

use App\Enums\SiteMapType;
use Illuminate\Contracts\Validation\ValidationRule;
use Override;

class BulkUpdateSiteMapBarricadesRequest extends AbstractSiteMapObjectRequest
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
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'integer'],
            'items.*.pos_x' => ['nullable', 'numeric'],
            'items.*.pos_y' => ['nullable', 'numeric'],
            'items.*.rotation' => ['nullable', 'integer'],
        ];
    }
}
