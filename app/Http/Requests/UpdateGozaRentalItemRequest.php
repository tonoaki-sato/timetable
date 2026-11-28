<?php

namespace App\Http\Requests;

use App\Enums\EquipmentCategory;
use App\Models\GozaRentalItem;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGozaRentalItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage', GozaRentalItem::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $selfId = $this->route('rentalItem')?->id;

        return [
            'equipment_id' => [
                'required',
                'integer',
                Rule::exists('equipments', 'id')->where(function ($query): void {
                    $query->whereNotIn('category', EquipmentCategory::gozaDisallowedValues());
                }),
            ],
            'bundled_rental_item_id' => array_values(array_filter([
                'nullable',
                'integer',
                Rule::exists('goza_rental_items', 'id'),
                $selfId !== null ? Rule::notIn([$selfId]) : null,
            ])),
            'name' => ['required', 'string', 'max:100'],
            'unit_price' => ['required', 'integer', 'min:0', 'max:1000000'],
            'unit_pack_size' => ['required', 'integer', 'min:1', 'max:100'],
            'unit_label' => ['required', 'string', 'max:20'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['boolean'],
            'display_order' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'revised_at' => ['nullable', 'date'],
            'revision_note' => ['nullable', 'string', 'max:255'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_active' => $this->boolean('is_active'),
            'bundled_rental_item_id' => $this->input('bundled_rental_item_id') ?: null,
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'equipment_id.exists' => '選択した資機材が存在しないか、パイプテント・パイプテント用三方幕などござ市貸出対象外の資機材です。',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'equipment_id' => '紐づく資機材マスター',
            'bundled_rental_item_id' => '基本セット付属貸出品',
            'name' => '貸出品表示名',
            'unit_price' => '貸出単価（2日分込み）',
            'unit_pack_size' => '在庫換算係数',
            'unit_label' => '貸出表示単位',
            'description' => '単位・運用ガイドメモ',
            'is_active' => '受付中フラグ',
            'display_order' => '表示順',
            'revised_at' => '改定日',
            'revision_note' => '時世改定メモ',
        ];
    }
}
