<?php

namespace App\Http\Requests\Logistics;

use App\Enums\LogisticsDayPhase;
use App\Enums\LogisticsOperationStatus;
use App\Enums\LogisticsOperationType;
use App\Enums\LogisticsOperatorType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

abstract class LogisticsOperationFormRequest extends FormRequest
{
    /**
     * 空文字列の外部キー・時刻やチェックボックス値を正規化
     */
    protected function prepareForValidation(): void
    {
        foreach (['from_location_id', 'to_location_id', 'section_id', 'witness_staff_id', 'target_date', 'start_time', 'end_time'] as $nullableKey) {
            if ($this->has($nullableKey) && $this->input($nullableKey) === '') {
                $this->merge([$nullableKey => null]);
            }
        }

        $this->merge([
            'witness_required' => $this->boolean('witness_required'),
        ]);

        if ($this->has('items') && is_array($this->input('items'))) {
            $filtered = [];
            foreach ($this->input('items') as $row) {
                if (! is_array($row)) {
                    continue;
                }
                $eqId = $row['equipment_id'] ?? null;
                $name = trim((string) ($row['item_name'] ?? ''));
                if (($eqId === null || $eqId === '') && $name === '') {
                    continue;
                }
                $row['equipment_id'] = ($eqId !== null && $eqId !== '') ? $eqId : null;
                $row['quantity'] = isset($row['quantity']) && $row['quantity'] !== '' ? $row['quantity'] : null;
                $filtered[] = $row;
            }
            $this->merge(['items' => $filtered]);
        }
    }

    /**
     * 共通バリデーションルール
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    protected function baseRules(): array
    {
        return [
            'day_phase' => ['required', 'string', Rule::in(LogisticsDayPhase::values())],
            'operation_type' => ['required', 'string', Rule::in(LogisticsOperationType::values())],
            'title' => ['required', 'string', 'max:120'],
            'target_date' => ['nullable', 'date'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i', 'after_or_equal:start_time'],
            'from_location_id' => ['nullable', 'integer', 'exists:locations,id'],
            'from_location' => ['nullable', 'string', 'max:120'],
            'to_location_id' => ['nullable', 'integer', 'exists:locations,id'],
            'to_location' => ['nullable', 'string', 'max:120'],
            'operator_type' => ['required', 'string', Rule::in(LogisticsOperatorType::values())],
            'section_id' => ['nullable', 'integer', 'exists:sections,id'],
            'witness_required' => ['boolean'],
            'witness_staff_id' => ['nullable', 'integer', 'exists:staff,id'],
            'status' => ['required', 'string', Rule::in(LogisticsOperationStatus::values())],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['nullable', 'array'],
            'items.*.id' => ['nullable', 'integer'],
            'items.*.equipment_id' => ['nullable', 'integer', 'exists:equipments,id'],
            'items.*.item_name' => ['required_without:items.*.equipment_id', 'nullable', 'string', 'max:120'],
            'items.*.quantity' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'items.*.unit' => ['nullable', 'string', 'max:20'],
            'items.*.quantity_note' => ['nullable', 'string', 'max:120'],
            'items.*.is_checked' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'festival_edition_id' => '開催回次',
            'day_phase' => '実施フェーズ',
            'operation_type' => '作業種別',
            'title' => '作業（便）タイトル',
            'target_date' => '実施予定日',
            'start_time' => '開始予定時刻',
            'end_time' => '完了目標時刻',
            'from_location_id' => '出発拠点',
            'from_location' => '出発場所',
            'to_location_id' => '到着拠点',
            'to_location' => '到着場所',
            'operator_type' => '作業主体',
            'section_id' => '主担当班',
            'witness_staff_id' => '立会・責任者',
            'status' => '進捗ステータス',
            'notes' => '注意事項・申し送りメモ',
            'items.*.item_name' => '品目名',
            'items.*.quantity' => '数量',
            'items.*.unit' => '単位',
            'items.*.quantity_note' => '補足メモ',
        ];
    }
}
