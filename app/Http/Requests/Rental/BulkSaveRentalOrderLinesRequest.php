<?php

namespace App\Http\Requests\Rental;

use App\Models\RentalOrder;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class BulkSaveRentalOrderLinesRequest extends FormRequest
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
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.id' => ['required', 'integer', 'exists:rental_order_lines,id'],
            'lines.*.quantity' => ['required', 'integer', 'min:0', 'max:100000'],
            'lines.*.goza_quantity' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'lines.*.unit_price' => ['required', 'integer', 'min:0', 'max:99999999'],
            'lines.*.notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'festival_edition_id' => '開催回次',
            'lines' => '資機材明細',
            'lines.*.quantity' => '運営分数量',
            'lines.*.goza_quantity' => 'ござ市分数量',
            'lines.*.unit_price' => '適用単価（税抜）',
            'lines.*.notes' => '備考',
        ];
    }
}
