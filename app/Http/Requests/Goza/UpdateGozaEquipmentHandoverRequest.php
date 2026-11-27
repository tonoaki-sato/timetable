<?php

namespace App\Http\Requests\Goza;

use App\Models\GozaDayCheckin;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateGozaEquipmentHandoverRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', GozaDayCheckin::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'items' => ['required', 'array'],
            'items.*.goza_application_equipment_id' => ['required', 'integer', 'exists:goza_application_equipments,id'],
            'items.*.delivered_qty' => ['required', 'integer', 'min:0', 'max:500'],
            'items.*.returned_qty' => ['required', 'integer', 'min:0', 'max:500'],
            'items.*.condition_notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'items' => '備品引渡・返却明細',
            'items.*.delivered_qty' => '引渡済数量',
            'items.*.returned_qty' => '返却済数量',
            'items.*.condition_notes' => '状態・破損メモ',
        ];
    }
}
