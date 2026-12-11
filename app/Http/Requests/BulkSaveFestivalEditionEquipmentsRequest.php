<?php

namespace App\Http\Requests;

use App\Models\Equipment;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class BulkSaveFestivalEditionEquipmentsRequest extends FormRequest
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
            'items' => ['required', 'array', 'min:1'],
            'items.*.equipment_id' => ['required', 'integer', 'exists:equipments,id'],
            'items.*.required_quantity' => ['nullable', 'integer', 'min:0', 'max:99999'],
            'items.*.stock_quantity' => ['nullable', 'integer', 'min:0', 'max:99999'],
            'items.*.bring_in_quantity' => ['nullable', 'integer', 'min:0', 'max:99999'],
            'items.*.notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'festival_edition_id' => '開催回次',
            'items' => '年次機材明細',
            'items.*.equipment_id' => '機材ID',
            'items.*.required_quantity' => '必要数量',
            'items.*.stock_quantity' => '在庫数',
            'items.*.bring_in_quantity' => '持込数',
            'items.*.notes' => '年次メモ',
        ];
    }
}
