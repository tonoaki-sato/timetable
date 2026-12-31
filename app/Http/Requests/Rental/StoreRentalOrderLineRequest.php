<?php

namespace App\Http\Requests\Rental;

use App\Enums\RentalLineType;
use App\Models\RentalOrder;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRentalOrderLineRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', RentalOrder::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $rawEquipId = $this->input('equipment_id');
        $rawUnitPrice = $this->input('unit_price');
        $rawRate = $this->input('rate');

        $this->merge([
            'equipment_id' => ($rawEquipId === '' || $rawEquipId === null) ? null : $rawEquipId,
            'unit_price' => ($rawUnitPrice === '' || $rawUnitPrice === null) ? null : $rawUnitPrice,
            'rate' => ($rawRate === '' || $rawRate === null) ? null : $rawRate,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'festival_edition_id' => ['required', 'integer', 'exists:festival_editions,id'],
            'line_type' => ['required', Rule::enum(RentalLineType::class)],
            'equipment_id' => ['nullable', 'integer', 'exists:equipments,id'],
            'name' => ['required_without:equipment_id', 'nullable', 'string', 'max:255'],
            'unit' => ['nullable', 'string', 'max:20'],
            'quantity' => ['required_unless:line_type,overhead', 'nullable', 'integer', 'min:0', 'max:100000'],
            'unit_price' => ['nullable', 'integer', 'min:-99999999', 'max:99999999'],
            'rate' => ['required_if:line_type,overhead', 'nullable', 'numeric', 'min:0', 'max:100'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'festival_edition_id' => '開催回次',
            'line_type' => '明細種別',
            'equipment_id' => '資機材マスター',
            'name' => '品目・項目名',
            'unit' => '単位',
            'quantity' => '数量',
            'unit_price' => '適用単価（税抜）',
            'rate' => '料率（%）',
            'notes' => '備考',
        ];
    }
}
