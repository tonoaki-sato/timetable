<?php

namespace App\Http\Requests\VisitorMap;

use App\Enums\VisitorMap\VisitorMapSection;
use App\Models\VisitorMap;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AutoAlignVisitorMapRequest extends FormRequest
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
            'map_section' => ['nullable', 'string', Rule::in(VisitorMapSection::values())],
        ];
    }
}
