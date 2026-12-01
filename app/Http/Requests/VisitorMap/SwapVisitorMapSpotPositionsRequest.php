<?php

namespace App\Http\Requests\VisitorMap;

use App\Models\VisitorMap;
use Illuminate\Foundation\Http\FormRequest;

class SwapVisitorMapSpotPositionsRequest extends FormRequest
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
            'first_spot_id' => ['required', 'integer', 'exists:visitor_map_spots,id', 'different:second_spot_id'],
            'second_spot_id' => ['required', 'integer', 'exists:visitor_map_spots,id'],
        ];
    }
}
