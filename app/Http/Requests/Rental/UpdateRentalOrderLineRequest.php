<?php

namespace App\Http\Requests\Rental;

use App\Enums\RentalLineType;
use App\Models\RentalOrder;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRentalOrderLineRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', RentalOrder::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $rawGozaQty = $this->input('goza_quantity');

        $this->merge([
            'goza_quantity' => ($rawGozaQty === '' || $rawGozaQty === null) ? 0 : $rawGozaQty,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'line_type' => ['sometimes', 'required', Rule::enum(RentalLineType::class)],
            'name' => ['required', 'string', 'max:255'],
            'unit' => ['required', 'string', 'max:20'],
            'quantity' => ['required', 'integer', 'min:0', 'max:100000'],
            'goza_quantity' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'unit_price' => ['required', 'integer', 'min:-99999999', 'max:99999999'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'line_type' => '明細種別',
            'name' => '品目・項目名',
            'unit' => '単位',
            'quantity' => '数量',
            'goza_quantity' => 'ござ市分数量',
            'unit_price' => '適用単価（税抜）',
            'notes' => '備考',
        ];
    }
}
