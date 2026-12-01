<?php

namespace App\Http\Requests\VisitorMap;

use App\Models\VisitorMap;
use Illuminate\Foundation\Http\FormRequest;

class ReorderVisitorMapSpotsRequest extends FormRequest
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
            'spot_ids' => ['required', 'array', 'min:1'],
            'spot_ids.*' => ['integer', 'exists:visitor_map_spots,id'],
            'renumber' => ['nullable', 'boolean'],
        ];
    }
}
