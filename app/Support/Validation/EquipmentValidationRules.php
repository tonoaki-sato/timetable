<?php

namespace App\Support\Validation;

use App\Enums\EquipmentCategory;
use App\Enums\EquipmentCheckoutRule;
use App\Enums\EquipmentType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class EquipmentValidationRules
{
    /**
     * 資機材マスターの共通バリデーションルールを取得
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public static function rules(?int $ignoreEquipmentId = null): array
    {
        $uniqueCodeRule = Rule::unique('equipments', 'code');
        if ($ignoreEquipmentId !== null) {
            $uniqueCodeRule->ignore($ignoreEquipmentId);
        }

        return [
            'code' => ['nullable', 'string', 'max:40', $uniqueCodeRule],
            'name' => ['required', 'string', 'max:255'],
            'specification' => ['nullable', 'string', 'max:100'],
            'category' => ['sometimes', 'required', Rule::enum(EquipmentCategory::class)],
            'type' => ['required', Rule::enum(EquipmentType::class)],
            'checkout_rule' => ['nullable', Rule::enum(EquipmentCheckoutRule::class)],
            'quantity' => ['required_unless:type,rental', 'nullable', 'integer', 'min:1'],
            'is_approximate_quantity' => ['boolean'],
            'unit' => ['required', 'string', 'max:20'],
            'is_purchasable_on_shortage' => ['sometimes', 'boolean'],
            'storage_location_id' => ['nullable', 'integer', 'exists:locations,id'],
            'description' => ['nullable', 'string', 'max:2000'],
            'display_order' => ['nullable', 'integer', 'min:0'],
            'rental_unit_price' => ['nullable', 'integer', 'min:0', 'max:99999999'],
            'rental_price_revised_at' => ['nullable', 'date'],
            'rental_price_revision_note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * 属性名の日本語化配列を取得
     *
     * @return array<string, string>
     */
    public static function attributes(): array
    {
        return [
            'code' => '資材管理コード',
            'name' => '備品名',
            'specification' => '規格・寸法',
            'category' => '用途分類',
            'type' => '区分',
            'checkout_rule' => '持ち出しルール',
            'quantity' => '保有数量',
            'is_approximate_quantity' => '概数フラグ',
            'unit' => '単位',
            'is_purchasable_on_shortage' => '不足時新規購入判定対象',
            'storage_location_id' => '定常保管場所',
            'description' => '備考',
            'rental_unit_price' => '現行レンタル参考単価（税抜）',
            'rental_price_revised_at' => '単価改定日',
            'rental_price_revision_note' => '単価改定メモ',
        ];
    }
}
