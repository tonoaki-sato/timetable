<?php

namespace App\Http\Requests\SiteMap;

use App\Models\SiteMap;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSiteMapRequest extends FormRequest
{
    public function authorize(): bool
    {
        $siteMap = $this->route('siteMap');

        return $siteMap instanceof SiteMap
            && ($this->user()?->can('update', $siteMap) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'title' => 'タイトル',
        ];
    }
}
