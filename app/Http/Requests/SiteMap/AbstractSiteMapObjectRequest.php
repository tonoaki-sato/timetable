<?php

namespace App\Http\Requests\SiteMap;

use App\Enums\SiteMapType;
use App\Models\SiteMap;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

abstract class AbstractSiteMapObjectRequest extends FormRequest
{
    abstract protected function expectedMapType(): SiteMapType;

    public function authorize(): bool
    {
        $siteMap = $this->route('siteMap');

        return $siteMap instanceof SiteMap
            ? ($this->user()?->can('update', $siteMap) ?? false)
            : ($this->user()?->can('update', SiteMap::class) ?? false);
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $siteMap = $this->route('siteMap');
            if ($siteMap instanceof SiteMap && $siteMap->mapTypeEnum() !== $this->expectedMapType()) {
                $validator->errors()->add('site_map', '図面の種類が操作対象と一致しません。');
            }
        });
    }
}
