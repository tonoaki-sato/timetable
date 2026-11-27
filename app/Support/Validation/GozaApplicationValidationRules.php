<?php

namespace App\Support\Validation;

use App\Enums\Goza\GozaBoothCategory;
use App\Enums\Goza\GozaContactMethod;
use App\Enums\Goza\GozaFireUsageType;
use App\Enums\Goza\GozaFoodHygieneType;
use App\Enums\Goza\GozaMemberType;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class GozaApplicationValidationRules
{
    /**
     * 申込登録・補完編集の共通バリデーションルール
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public static function mutationRules(bool $isCreate = true, bool $canAdjustFee = false): array
    {
        $rules = [
            'festival_edition_id' => ['required', 'integer', 'exists:festival_editions,id'],
            'vendor_id' => ['nullable', 'integer', 'exists:vendors,id'],
            'new_vendor_name' => [$isCreate ? 'required_without:vendor_id' : 'nullable', 'nullable', 'string', 'max:255'],
            'new_vendor_contact_person' => ['nullable', 'string', 'max:255'],
            'new_vendor_contact' => ['nullable', 'string', 'max:50'],
            'new_vendor_email' => ['nullable', 'email:filter', 'max:255'],
            'new_vendor_contact_method' => ['nullable', Rule::enum(GozaContactMethod::class)],
            'new_vendor_address' => ['nullable', 'string', 'max:500'],
            'member_type' => ['required', Rule::enum(GozaMemberType::class)],
            'proxy_name' => ['nullable', 'string', 'max:255'],
            'expected_staff_count' => ['nullable', 'integer', 'min:1', 'max:100'],
            'participant_list_submitted' => ['boolean'],
            'participant_names' => ['nullable', 'string', 'max:2000'],
            'recommender_name' => ['nullable', 'string', 'max:255'],
            'items_summary' => ['nullable', 'string', 'max:255'],
            'item_details' => ['nullable', 'string', 'max:2000'],
            'food_hygiene_type' => ['required', Rule::enum(GozaFoodHygieneType::class)],
            'food_manager_name' => ['nullable', 'string', 'max:255'],
            'food_manager_phone' => ['nullable', 'string', 'max:50'],
            'cooking_process_notes' => ['nullable', 'string', 'max:2000'],
            'has_in_store_handwash' => ['boolean'],
            'food_labeling_confirmed' => ['boolean'],
            'ng_food_checked' => ['boolean'],
            'fire_usage_type' => ['required', Rule::enum(GozaFireUsageType::class)],
            'is_own_storefront' => ['boolean'],
            'heating_equipment_details' => ['nullable', 'string', 'max:1000'],
            'needs_three_side_screen' => ['boolean'],
            'brings_own_screen' => ['boolean'],
            'agreed_rules' => ['boolean'],
            'is_confirmed' => ['boolean'],
            'consultation_memo' => ['nullable', 'string', 'max:2000'],
            'applied_at' => ['nullable', 'date'],
            'lines' => ['required', 'array', 'min:1', 'max:10'],
            'lines.*.booth_category' => ['required', Rule::enum(GozaBoothCategory::class)],
            'lines.*.booth_units' => [
                'required',
                'numeric',
                'min:0.5',
                'max:20',
                static function (string $attribute, mixed $value, Closure $fail): void {
                    $tenths = round((float) $value * 10);
                    if (abs(fmod($tenths, 5.0)) > 0.001) {
                        $fail('区画数は0.5刻みで指定してください。');
                    }
                },
            ],
            'equipments' => ['nullable', 'array'],
            'equipments.*.goza_rental_item_id' => ['required_with:equipments.*.requested_qty', 'integer', 'exists:goza_rental_items,id'],
            'equipments.*.requested_qty' => ['nullable', 'integer', 'min:0', 'max:100'],
        ];

        if ($canAdjustFee) {
            $rules['fee_adjustment'] = ['nullable', 'integer', 'min:-500000', 'max:500000'];
            $rules['adjustment_reason'] = ['required_unless:fee_adjustment,0', 'nullable', 'string', 'max:255'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public static function attributes(): array
    {
        return [
            'festival_edition_id' => '開催回次',
            'vendor_id' => '出店者マスター',
            'new_vendor_name' => '新規屋号・団体名',
            'member_type' => '会員区分',
            'lines' => '出店区分明細',
            'lines.*.booth_category' => '店舗区分',
            'lines.*.booth_units' => '区画数',
            'fee_adjustment' => '特例個別調整額',
            'adjustment_reason' => '調整理由',
            'food_hygiene_type' => '食品衛生区分',
            'fire_usage_type' => '火気使用区分',
        ];
    }
}
