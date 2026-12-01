<?php

namespace App\Http\Requests\VisitorMap;

use App\Models\VisitorMap;
use Illuminate\Foundation\Http\FormRequest;

class RestoreVisitorMapPositionsRequest extends FormRequest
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
            'spots' => ['sometimes', 'array'],
            'spots.*.id' => ['required', 'integer'],
            'spots.*.pin_x' => ['required', 'numeric', 'min:-200', 'max:3000'],
            'spots.*.pin_y' => ['required', 'numeric', 'min:-200', 'max:3000'],
            'facilities' => ['sometimes', 'array'],
            'facilities.*.id' => ['required', 'integer'],
            'facilities.*.pos_x' => ['required', 'numeric', 'min:-200', 'max:3000'],
            'facilities.*.pos_y' => ['required', 'numeric', 'min:-200', 'max:3000'],
        ];
    }
}
