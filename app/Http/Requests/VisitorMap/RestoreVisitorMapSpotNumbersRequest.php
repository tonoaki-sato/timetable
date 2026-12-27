<?php

namespace App\Http\Requests\VisitorMap;

use App\Models\VisitorMap;
use Illuminate\Foundation\Http\FormRequest;

class RestoreVisitorMapSpotNumbersRequest extends FormRequest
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
            'spots' => ['required', 'array', 'min:1'],
            'spots.*.id' => ['required', 'integer'],
            'spots.*.pin_number' => ['required', 'integer', 'min:1', 'max:999'],
            'spots.*.display_order' => ['required', 'integer', 'min:0', 'max:99999'],
        ];
    }
}
