<?php

namespace App\Http\Requests\Rental;

use App\Enums\RentalBreakdownAggregationMode;
use App\Enums\RentalBreakdownDisplayMode;
use App\Models\RentalOrder;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRentalBreakdownGroupRequest extends FormRequest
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
            'sub_label' => ['nullable', 'string', 'max:100'],
            'name' => ['required', 'string', 'max:100'],
            'display_mode' => ['required', 'string', Rule::in(RentalBreakdownDisplayMode::values())],
            'aggregation_mode' => ['nullable', 'string', Rule::in(RentalBreakdownAggregationMode::values())],
            'show_summary_column' => ['nullable', 'boolean'],
            'auto_include_goza' => ['nullable', 'boolean'],
            'is_visible' => ['nullable', 'boolean'],
            'items' => ['nullable', 'array'],
            'items.*.booth_facility_master_id' => ['required', 'integer', 'distinct', 'exists:booth_facility_masters,id'],
            'items.*.is_visible' => ['nullable', 'boolean'],
            'items.*.custom_header_top' => ['nullable', 'string', 'max:100'],
            'items.*.custom_header_bottom' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'festival_edition_id' => '開催回次',
            'sub_label' => '上段見出し',
            'name' => 'グループ名',
            'display_mode' => '表示方式',
            'aggregation_mode' => '集計方式',
            'show_summary_column' => 'グループ計列の表示',
            'auto_include_goza' => 'ござ市自動対象',
            'is_visible' => '表示フラグ',
            'items' => '所属ブース・設備',
            'items.*.booth_facility_master_id' => 'ブース・設備ID',
            'items.*.is_visible' => '個別列の表示フラグ',
            'items.*.custom_header_top' => '個別表示名（1段目）',
            'items.*.custom_header_bottom' => '個別表示名（2段目）',
        ];
    }
}
