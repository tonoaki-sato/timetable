<?php

namespace App\Http\Requests\Rental;

use App\Models\RentalOrder;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ReorderRentalOrderLinesRequest extends FormRequest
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
            'group' => ['required', 'string', 'in:equipment,expense'],
            'line_ids' => ['required', 'array', 'min:1'],
            'line_ids.*' => ['required', 'integer', 'distinct', 'exists:rental_order_lines,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'festival_edition_id' => '開催回次',
            'group' => '明細グループ',
            'line_ids' => '明細ID一覧',
            'line_ids.*' => '明細ID',
        ];
    }
}
