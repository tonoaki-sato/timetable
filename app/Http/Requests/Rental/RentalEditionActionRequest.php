<?php

namespace App\Http\Requests\Rental;

use App\Models\RentalOrder;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class RentalEditionActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', RentalOrder::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'festival_edition_id' => ['required', 'integer', 'exists:festival_editions,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'festival_edition_id' => '開催回次',
        ];
    }
}
