<?php

namespace App\Http\Requests\VisitorMap;

use App\Enums\VisitorMap\VisitorBaseMapSource;
use App\Models\VisitorMap;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateVisitorBaseMapRequest extends FormRequest
{
    public function authorize(): bool
    {
        $map = $this->route('visitorMap');

        return $this->user()?->can('update', $map instanceof VisitorMap ? $map : VisitorMap::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'base_map_source' => ['required', 'string', Rule::in(VisitorBaseMapSource::values())],
            'north_base_map_file' => ['nullable', 'file', 'max:5120', 'mimes:svg,png,jpg,jpeg'],
            'south_base_map_file' => ['nullable', 'file', 'max:5120', 'mimes:svg,png,jpg,jpeg'],
            'north_emblem_file' => ['nullable', 'file', 'max:3072', 'mimes:svg,png,jpg,jpeg'],
            'south_emblem_file' => ['nullable', 'file', 'max:3072', 'mimes:svg,png,jpg,jpeg'],
            'reset_north_emblem' => ['nullable', 'boolean'],
            'reset_south_emblem' => ['nullable', 'boolean'],
        ];
    }
}
