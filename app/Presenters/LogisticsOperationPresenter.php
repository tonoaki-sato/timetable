<?php

namespace App\Presenters;

use App\Enums\LogisticsOperationStatus;
use App\Models\LogisticsOperation;
use App\Models\LogisticsOperationItem;

class LogisticsOperationPresenter
{
    public function __construct(
        protected LogisticsOperation $operation
    ) {}

    /**
     * フェーズラベルを取得
     */
    public function phaseLabel(): string
    {
        return $this->operation->day_phase_enum->label();
    }

    /**
     * フェーズ略称を取得
     */
    public function phaseShortLabel(): string
    {
        return $this->operation->day_phase_enum->shortLabel();
    }

    /**
     * フェーズバッジCSSクラスを取得
     */
    public function phaseBadgeClass(): string
    {
        return $this->operation->day_phase_enum->badgeClasses();
    }

    /**
     * 作業種別ラベルを取得
     */
    public function operationTypeLabel(): string
    {
        return $this->operation->operation_type_enum->label();
    }

    /**
     * 作業種別略称を取得
     */
    public function operationTypeShortLabel(): string
    {
        return $this->operation->operation_type_enum->shortLabel();
    }

    /**
     * 作業主体ラベルを取得
     */
    public function operatorLabel(): string
    {
        return $this->operation->operator_type_enum->label();
    }

    /**
     * 作業主体略称を取得
     */
    public function operatorShortLabel(): string
    {
        return $this->operation->operator_type_enum->shortLabel();
    }

    /**
     * ステータスラベルを取得
     */
    public function statusLabel(): string
    {
        return $this->operation->status_enum->label();
    }

    /**
     * 出発場所表示名を取得
     */
    public function resolvedFromLocation(): string
    {
        return $this->operation->fromLocationModel?->name ?? $this->operation->from_location ?: '（指定なし）';
    }

    /**
     * 到着場所表示名を取得
     */
    public function resolvedToLocation(): string
    {
        return $this->operation->toLocationModel?->name ?? $this->operation->to_location ?: '（指定なし）';
    }

    /**
     * 時間帯表示フォーマットを取得
     */
    public function formattedTimeRange(): string
    {
        if (! $this->operation->start_time && ! $this->operation->end_time) {
            return '';
        }

        $start = $this->operation->start_time ? substr((string) $this->operation->start_time, 0, 5) : '';
        $end = $this->operation->end_time ? substr((string) $this->operation->end_time, 0, 5) : '';

        if ($start && $end) {
            return "{$start}〜{$end}";
        }

        return $start ?: $end;
    }

    /**
     * チェック済み明細数
     */
    public function checkedItemsCount(): int
    {
        return $this->operation->items->where('is_checked', true)->count();
    }

    /**
     * 対象機材・荷物明細総数
     */
    public function totalItemsCount(): int
    {
        return $this->operation->items->count();
    }

    /**
     * 検品進捗ラベルを取得
     */
    public function itemsProgressLabel(): string
    {
        $total = $this->totalItemsCount();
        if ($total === 0) {
            return '明細なし';
        }

        return "{$this->checkedItemsCount()}/{$total}品目 検品済";
    }

    /**
     * 一覧カード用の枠線・背景ハイライトCSSクラスを取得
     */
    public function cardHighlightClass(): string
    {
        if ($this->operation->isCompleted()) {
            return 'border-emerald-200 bg-emerald-50/20';
        }

        if ($this->operation->isCancelled()) {
            return 'border-slate-200 bg-slate-50/70 opacity-75';
        }

        if ($this->operation->needsTimeWarning()) {
            return 'border-amber-300 bg-amber-50/40';
        }

        if ($this->operation->status_enum === LogisticsOperationStatus::InProgress) {
            return 'border-indigo-300 bg-indigo-50/20';
        }

        return 'border-slate-200 bg-white';
    }

    /**
     * タイムラインガントブロックの配色CSSクラスを取得
     */
    public function ganttBadgeClass(): string
    {
        if ($this->operation->isCancelled()) {
            return 'bg-slate-100 border-slate-300 text-slate-500 opacity-75 line-through';
        }

        return $this->operation->operation_type_enum->ganttBadgeClass();
    }

    /**
     * モーダル表示・編集用のJSONペイロード配列を取得
     *
     * @return array<string, mixed>
     */
    public function toModalPayload(): array
    {
        $itemsPayload = $this->operation->items->map(static fn (LogisticsOperationItem $item): array => [
            'id' => $item->id,
            'equipment_id' => $item->equipment_id,
            'equipment_type' => $item->equipment?->type,
            'item_name' => $item->item_name,
            'quantity' => $item->quantity,
            'unit' => $item->unit,
            'quantity_note' => $item->quantity_note,
            'formatted_quantity' => $item->formattedQuantity(),
            'is_checked' => (bool) $item->is_checked,
        ])->values()->all();

        return [
            'id' => $this->operation->id,
            'festival_edition_id' => $this->operation->festival_edition_id,
            'day_phase' => $this->operation->day_phase,
            'phase_label' => $this->phaseLabel(),
            'phase_short_label' => $this->phaseShortLabel(),
            'phase_badge_class' => $this->phaseBadgeClass(),
            'operation_type' => $this->operation->operation_type,
            'operation_type_label' => $this->operationTypeLabel(),
            'operation_type_icon' => $this->operation->operation_type_enum->icon(),
            'title' => $this->operation->title,
            'target_date' => $this->operation->target_date?->format('Y-m-d') ?? '',
            'start_time' => $this->operation->start_time ? substr((string) $this->operation->start_time, 0, 5) : '',
            'end_time' => $this->operation->end_time ? substr((string) $this->operation->end_time, 0, 5) : '',
            'formatted_time_range' => $this->formattedTimeRange(),
            'from_location_id' => $this->operation->from_location_id,
            'from_location' => $this->operation->from_location,
            'resolved_from_location' => $this->resolvedFromLocation(),
            'to_location_id' => $this->operation->to_location_id,
            'to_location' => $this->operation->to_location,
            'resolved_to_location' => $this->resolvedToLocation(),
            'operator_type' => $this->operation->operator_type,
            'operator_label' => $this->operatorLabel(),
            'operator_short_label' => $this->operatorShortLabel(),
            'operator_badge_class' => $this->operation->operator_type_enum->badgeClasses(),
            'section_id' => $this->operation->section_id,
            'section_name' => $this->operation->section?->name ?? '',
            'section_icon' => $this->operation->section?->icon ?? '',
            'witness_required' => $this->operation->witness_required ? 1 : 0,
            'witness_staff_id' => $this->operation->witness_staff_id,
            'witness_staff_name' => $this->operation->witnessStaff?->name ?? '',
            'status' => $this->operation->status,
            'status_label' => $this->statusLabel(),
            'status_icon' => $this->operation->status_enum->icon(),
            'status_badge_class' => $this->operation->status_enum->badgeClasses(),
            'source_key' => $this->operation->source_key,
            'notes' => $this->operation->notes ?? '',
            'items' => $itemsPayload,
            'checked_items_count' => $this->checkedItemsCount(),
            'total_items_count' => $this->totalItemsCount(),
            'update_url' => route('logistics.operations.update', $this->operation),
            'destroy_url' => route('logistics.operations.destroy', $this->operation),
        ];
    }
}
