<?php

namespace App\Http\Requests\Rental;

use App\Enums\RentalLineType;
use App\Models\RentalOrder;
use App\Models\RentalOrderLine;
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
        $rawRate = $this->input('rate');

        $this->merge([
            'rate' => ($rawRate === '' || $rawRate === null) ? null : $rawRate,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $routeLine = $this->route('line');
        $effectiveType = $this->input('line_type');
        if ($effectiveType === null && $routeLine instanceof RentalOrderLine) {
            $effectiveType = $routeLine->line_type;
        }
        $isOverhead = $effectiveType === RentalLineType::Overhead->value;

        return [
            'line_type' => ['sometimes', 'required', Rule::enum(RentalLineType::class)],
            'name' => ['required', 'string', 'max:255'],
            'unit' => [$isOverhead ? 'nullable' : 'required', 'string', 'max:20'],
            'quantity' => [$isOverhead ? 'nullable' : 'required', 'integer', 'min:0', 'max:100000'],
            'unit_price' => [$isOverhead ? 'nullable' : 'required', 'integer', 'min:-99999999', 'max:99999999'],
            'rate' => [$isOverhead ? 'required' : 'nullable', 'numeric', 'min:0', 'max:100'],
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
            'unit_price' => '適用単価（税抜）',
            'rate' => '料率（%）',
            'notes' => '備考',
        ];
    }
}
