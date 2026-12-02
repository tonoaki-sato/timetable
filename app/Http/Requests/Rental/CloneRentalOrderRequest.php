<?php

namespace App\Http\Requests\Rental;

use App\Models\RentalOrder;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CloneRentalOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', RentalOrder::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'include_expenses' => $this->boolean('include_expenses', true),
            'overwrite' => $this->boolean('overwrite', false),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'festival_edition_id' => ['required', 'integer', 'exists:festival_editions,id'],
            'source_edition_id' => ['required', 'integer', 'exists:festival_editions,id', 'different:festival_edition_id'],
            'price_mode' => ['required', 'string', 'in:current_master,keep_source'],
            'include_expenses' => ['boolean'],
            'overwrite' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'festival_edition_id' => 'コピー先の開催回次',
            'source_edition_id' => 'コピー元の開催回次',
            'price_mode' => '単価の引き継ぎ方法',
        ];
    }
}
