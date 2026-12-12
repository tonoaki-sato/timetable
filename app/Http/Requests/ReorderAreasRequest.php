<?php

namespace App\Http\Requests;

use App\Models\Area;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ReorderAreasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', Area::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'area_ids' => ['required', 'array'],
            'area_ids.*' => ['required', 'integer', 'exists:areas,id'],
        ];
    }
}
