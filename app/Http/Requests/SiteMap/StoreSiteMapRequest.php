<?php

namespace App\Http\Requests\SiteMap;

use App\Enums\SiteMapType;
use App\Models\SiteBaseMap;
use App\Models\SiteMap;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSiteMapRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', SiteMap::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'festival_edition_id' => ['required', 'integer', 'exists:festival_editions,id'],
            'site_base_map_id' => [
                'required',
                'integer',
                Rule::exists(SiteBaseMap::class, 'id')->where('is_active', true),
            ],
            'title' => ['required', 'string', 'max:120'],
            'map_type' => ['required', 'string', Rule::in(SiteMapType::values())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'festival_edition_id' => '開催年次',
            'site_base_map_id' => 'ベースの白地図',
            'title' => 'タイトル',
            'map_type' => '図面の種類',
        ];
    }
}
