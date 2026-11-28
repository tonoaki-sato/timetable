<?php

namespace App\Presenters;

use App\Enums\Goza\GozaEvaluationGrade;
use App\Models\GozaApplication;
use App\Models\GozaApplicationEquipment;
use App\Models\GozaApplicationLine;
use App\Models\VendorEvaluation;
use App\Models\VendorRelation;

class GozaApplicationPresenter
{
    public function __construct(
        protected GozaApplication $application
    ) {}

    public function boothSummaryText(): string
    {
        if ($this->application->lines->isEmpty()) {
            return '未設定';
        }

        return $this->application->lines
            ->map(static fn (GozaApplicationLine $line): string => $line->booth_category_enum->shortLabel().' '.number_format((float) $line->booth_units, 1).'区画')
            ->implode(' ＋ ');
    }

    public function equipmentSummaryText(): string
    {
        $items = $this->application->equipments->filter(static fn (GozaApplicationEquipment $eq): bool => $eq->requested_qty > 0);
        if ($items->isEmpty()) {
            return 'なし';
        }

        return $items
            ->map(static function (GozaApplicationEquipment $eq): string {
                $name = $eq->rentalItem?->name ?? '備品';
                $bundled = (int) $eq->bundled_qty;
                $suffix = '';
                if ($bundled > 0) {
                    $suffix = $bundled >= (int) $eq->requested_qty
                        ? '（セット込）'
                        : "（うちセット込{$bundled}{$eq->unit_label}）";
                }

                return "{$name}×{$eq->requested_qty}{$eq->unit_label}{$suffix}";
            })
            ->implode(' / ');
    }

    public function latestVendorEvaluation(): ?VendorEvaluation
    {
        return $this->application->vendor?->evaluations->sortByDesc('id')->first();
    }

    public function hasWatchlistOrCaution(): bool
    {
        if ($this->application->vendor?->is_watchlisted) {
            return true;
        }

        return $this->latestVendorEvaluation()?->grade === GozaEvaluationGrade::Caution->value;
    }

    /**
     * モーダル表示・編集用の安全ペイロード（viewer には個人情報・評価・相性理由をマスク）
     *
     * @return array<string, mixed>
     */
    public function toModalPayload(bool $includeSensitive = false): array
    {
        $vendor = $this->application->vendor;
        $latestEval = $includeSensitive ? $this->latestVendorEvaluation() : null;

        $evaluations = $includeSensitive && $vendor !== null
            ? $vendor->evaluations->sortByDesc('id')->map(static fn (VendorEvaluation $ev): array => [
                'edition_name' => $ev->festivalEdition?->name ?? '—',
                'grade_label' => $ev->grade_enum->label(),
                'grade_symbol' => $ev->grade_enum->symbol(),
                'badge_classes' => $ev->grade_enum->badgeClasses(),
                'issue_tags' => is_array($ev->issue_tags) ? $ev->issue_tags : [],
                'notes' => $ev->notes ?? '',
            ])->values()->all()
            : [];

        $relations = $includeSensitive && $vendor !== null
            ? $vendor->relations->map(static fn (VendorRelation $rel): array => [
                'related_vendor_name' => $rel->relatedVendor?->name ?? '—',
                'relation_label' => $rel->relation_type_enum->label(),
                'badge_classes' => $rel->relation_type_enum->badgeClasses(),
                'reason' => $rel->reason ?? '',
            ])->values()->all()
            : [];

        return [
            'id' => $this->application->id,
            'festival_edition_id' => $this->application->festival_edition_id,
            'edition_name' => $this->application->festivalEdition?->name ?? '—',
            'vendor_id' => $this->application->vendor_id,
            'vendor_name' => $vendor?->name ?? '（未紐づけ）',
            'vendor_is_roadside' => (bool) ($vendor?->is_roadside ?? false),
            'vendor_is_watchlisted' => $includeSensitive && (bool) ($vendor?->is_watchlisted ?? false),
            'vendor_contact_method' => $vendor?->contact_method ?? 'email',
            'vendor_contact_method_label' => $vendor?->contact_method_enum->label() ?? 'メール可',
            'vendor_contact_person' => $includeSensitive ? ($vendor?->contact_person ?? '') : '非公開',
            'vendor_contact' => $includeSensitive ? ($vendor?->contact ?? '') : '非公開',
            'vendor_email' => $includeSensitive ? ($vendor?->email ?? '') : '非公開',
            'vendor_address' => $includeSensitive ? ($vendor?->address ?? '') : '非公開',
            'application_code' => $this->application->application_code,
            'source' => $this->application->source,
            'source_label' => $this->application->source_enum->label(),
            'external_csv_id' => $this->application->external_csv_id ?? '',
            'member_type' => $this->application->member_type,
            'member_type_label' => $this->application->member_type_enum->label(),
            'proxy_name' => $includeSensitive ? ($this->application->proxy_name ?? '') : '非公開',
            'expected_staff_count' => $this->application->expected_staff_count,
            'participant_list_submitted' => (bool) $this->application->participant_list_submitted,
            'participant_names' => $includeSensitive ? ($this->application->participant_names ?? '') : '非公開',
            'recommender_name' => $this->application->recommender_name ?? '',
            'items_summary' => $this->application->items_summary ?? '',
            'item_details' => $this->application->item_details ?? '',
            'food_hygiene_type' => $this->application->food_hygiene_type,
            'food_hygiene_label' => $this->application->food_hygiene_type_enum->label(),
            'food_manager_name' => $includeSensitive ? ($this->application->food_manager_name ?? '') : '非公開',
            'food_manager_phone' => $includeSensitive ? ($this->application->food_manager_phone ?? '') : '非公開',
            'cooking_process_notes' => $this->application->cooking_process_notes ?? '',
            'has_in_store_handwash' => (bool) $this->application->has_in_store_handwash,
            'food_labeling_confirmed' => (bool) $this->application->food_labeling_confirmed,
            'ng_food_checked' => (bool) $this->application->ng_food_checked,
            'fire_usage_type' => $this->application->fire_usage_type,
            'fire_usage_label' => $this->application->fire_usage_type_enum->label(),
            'is_own_storefront' => (bool) $this->application->is_own_storefront,
            'heating_equipment_details' => $this->application->heating_equipment_details ?? '',
            'needs_three_side_screen' => (bool) $this->application->needs_three_side_screen,
            'brings_own_screen' => (bool) $this->application->brings_own_screen,
            'agreed_rules' => (bool) $this->application->agreed_rules,
            'total_booth_units' => (float) $this->application->total_booth_units,
            'booth_fee_subtotal' => $this->application->booth_fee_subtotal,
            'rental_fee_subtotal' => $this->application->rental_fee_subtotal,
            'fee_adjustment' => $this->application->fee_adjustment,
            'adjustment_reason' => $this->application->adjustment_reason ?? '',
            'total_fee' => $this->application->total_fee,
            'priority_rank' => $this->application->priority_rank,
            'status' => $this->application->status,
            'status_label' => $this->application->status_enum->label(),
            'status_badge_classes' => $this->application->status_enum->badgeClasses(),
            'is_confirmed' => (bool) $this->application->is_confirmed,
            'notification_status' => $this->application->notification_status,
            'notification_status_label' => $this->application->notification_status_enum->label(),
            'notification_badge_classes' => $this->application->notification_status_enum->badgeClasses(),
            'notified_at' => $this->application->notified_at?->format('Y-m-d H:i') ?? '',
            'consultation_memo' => $includeSensitive ? ($this->application->consultation_memo ?? '') : '非公開',
            'applied_at' => $this->application->applied_at?->format('Y-m-d H:i') ?? '',
            'lines' => $this->application->lines->map(static fn (GozaApplicationLine $line): array => [
                'booth_category' => $line->booth_category,
                'booth_category_label' => $line->booth_category_enum->shortLabel(),
                'booth_units' => (float) $line->booth_units,
                'unit_fee' => $line->unit_fee,
                'subtotal_fee' => $line->subtotal_fee,
            ])->values()->all(),
            'equipments' => $this->application->equipments->map(static fn (GozaApplicationEquipment $eq): array => [
                'goza_rental_item_id' => $eq->goza_rental_item_id,
                'name' => $eq->rentalItem?->name ?? '備品',
                'requested_qty' => $eq->requested_qty,
                'bundled_qty' => (int) $eq->bundled_qty,
                'unit_price' => $eq->unit_price,
                'unit_label' => $eq->unit_label,
                'subtotal_fee' => $eq->subtotal_fee,
            ])->values()->all(),
            'latest_eval_symbol' => $latestEval?->grade_enum->symbol() ?? '',
            'vendor_evaluations' => $evaluations,
            'vendor_relations' => $relations,
            'update_url' => route('goza.applications.update', $this->application),
            'review_url' => route('goza.applications.review', $this->application),
        ];
    }
}
