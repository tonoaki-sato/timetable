<?php

namespace App\Http\Requests;

use App\Models\Equipment;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateFestivalEditionEquipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', Equipment::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'festival_edition_id' => ['required', 'integer', 'exists:festival_editions,id'],
            'only_needed' => ['nullable', 'boolean'],
            'required_quantity' => ['nullable', 'integer', 'min:0', 'max:99999'],
            'stock_quantity' => ['nullable', 'integer', 'min:0', 'max:99999'],
            'bring_in_quantity' => ['nullable', 'integer', 'min:0', 'max:99999'],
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
            'required_quantity' => '必要数量',
            'stock_quantity' => '在庫数',
            'bring_in_quantity' => '持込数',
            'notes' => '年次メモ',
        ];
    }
}
