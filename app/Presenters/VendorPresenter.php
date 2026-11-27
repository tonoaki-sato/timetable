<?php

namespace App\Presenters;

use App\Models\LayoutItem;
use App\Models\Vendor;
use App\Models\VendorEvaluation;
use App\Models\VendorRelation;

class VendorPresenter
{
    public function __construct(
        protected Vendor $vendor
    ) {}

    public function latestEvaluation(): ?VendorEvaluation
    {
        return $this->vendor->evaluations->sortByDesc('id')->first();
    }

    /**
     * 詳細モーダル表示用のブース情報配列を取得（site_layouts.booths 用）
     *
     * @return array<int, array<string, mixed>>
     */
    public function boothsDetailList(): array
    {
        return $this->vendor->items->map(function (LayoutItem $booth): array {
            $categoryLabel = $booth->boothCategory()?->label() ?? '';
            $categoryBadge = $booth->boothCategory()?->badgeClasses() ?? 'bg-slate-100 text-slate-700 border-slate-300';
            $typeLabel = $booth->boothType()?->label() ?? '';

            return [
                'id' => $booth->id,
                'code' => $booth->code,
                'name' => $booth->presenter()->displayName(),
                'area' => $booth->area?->name ?? '通り',
                'category_label' => $categoryLabel,
                'category_badge' => $categoryBadge,
                'type_label' => $typeLabel,
                'status_label' => $booth->status?->label() ?? '確定',
                'status_icon' => $booth->status?->icon() ?? '🟢',
                'status_badge' => $booth->status?->badgeClasses() ?? 'bg-emerald-50 text-emerald-700 border-emerald-300',
                'notes' => $booth->notes ?? '',
            ];
        })->values()->all();
    }

    /**
     * モーダル・画面表示用のペイロードを取得（viewer ロールには個人情報・評価・相性NG詳細をマスク）
     *
     * @return array<string, mixed>
     */
    public function toModalPayload(bool $includeSensitive = false): array
    {
        $latestEval = $this->latestEvaluation();

        $relations = $includeSensitive
            ? $this->vendor->relations->map(fn (VendorRelation $rel): array => [
                'id' => $rel->id,
                'related_vendor_id' => $rel->related_vendor_id,
                'related_vendor_name' => $rel->relatedVendor?->name ?? '不明',
                'relation_type' => $rel->relation_type,
                'relation_label' => $rel->relation_type_enum->label(),
                'badge_classes' => $rel->relation_type_enum->badgeClasses(),
                'reason' => $rel->reason ?? '',
                'destroy_url' => route('vendors.relations.destroy', [$this->vendor, $rel]),
            ])->values()->all()
            : [];

        $evaluations = $includeSensitive
            ? $this->vendor->evaluations->sortByDesc('id')->map(fn (VendorEvaluation $eval): array => [
                'id' => $eval->id,
                'festival_edition_id' => $eval->festival_edition_id,
                'edition_name' => $eval->festivalEdition?->name ?? '不明な回次',
                'grade' => $eval->grade,
                'grade_symbol' => $eval->grade_enum->symbol(),
                'grade_label' => $eval->grade_enum->label(),
                'badge_classes' => $eval->grade_enum->badgeClasses(),
                'issue_tags' => is_array($eval->issue_tags) ? $eval->issue_tags : [],
                'notes' => $eval->notes ?? '',
                'destroy_url' => route('vendors.evaluations.destroy', [$this->vendor, $eval]),
            ])->values()->all()
            : [];

        return [
            'id' => $this->vendor->id,
            'name' => $this->vendor->name,
            'name_kana' => $this->vendor->name_kana ?? '',
            'member_type' => $this->vendor->member_type ?? 'general',
            'member_type_label' => $this->vendor->member_type_enum->shortLabel(),
            'member_type_badge_classes' => $this->vendor->member_type_enum->badgeClasses(),
            'is_roadside' => (bool) $this->vendor->is_roadside,
            'roadside_landmark' => $this->vendor->roadside_landmark ?? '',
            'contact_person' => $includeSensitive ? ($this->vendor->contact_person ?? '') : '非公開（閲覧権限）',
            'contact' => $includeSensitive ? ($this->vendor->contact ?? '') : '非公開',
            'email' => $includeSensitive ? ($this->vendor->email ?? '') : '非公開',
            'contact_method' => $this->vendor->contact_method ?? 'email',
            'contact_method_label' => $this->vendor->contact_method_enum->label(),
            'contact_method_badge_classes' => $this->vendor->contact_method_enum->badgeClasses(),
            'address' => $includeSensitive ? ($this->vendor->address ?? '') : '非公開（閲覧権限）',
            'is_watchlisted' => $includeSensitive ? (bool) $this->vendor->is_watchlisted : false,
            'notes' => $includeSensitive ? ($this->vendor->notes ?? '') : '—',
            'latest_eval_symbol' => $includeSensitive && $latestEval !== null ? $latestEval->grade_enum->symbol() : '',
            'evaluations' => $evaluations,
            'relations' => $relations,
            'evaluation_store_url' => $includeSensitive ? route('vendors.evaluations.store', $this->vendor) : '',
            'relation_store_url' => $includeSensitive ? route('vendors.relations.store', $this->vendor) : '',
            'update_url' => route('vendors.update', $this->vendor),
        ];
    }
}
