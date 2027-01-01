<?php

namespace App\Services\Rental;

use App\Enums\EquipmentType;
use App\Enums\RentalBreakdownAggregationMode;
use App\Enums\RentalBreakdownDisplayMode;
use App\Models\BoothFacilityMaster;
use App\Models\FestivalEdition;
use App\Models\RentalBreakdownGroup;
use App\Repositories\Contracts\BoothFacilityMasterRepositoryInterface;
use App\Repositories\Contracts\RentalBreakdownGroupRepositoryInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RentalBreakdownGroupManager
{
    public function __construct(
        protected RentalBreakdownGroupRepositoryInterface $groupRepository,
        protected BoothFacilityMasterRepositoryInterface $masterRepository,
    ) {}

    /**
     * グループ設定モーダル用の構造化データを構築
     *
     * @return array<string, mixed>
     */
    public function getEditorPayload(FestivalEdition $edition): array
    {
        $groups = $this->groupRepository->getForEdition($edition->id);
        $editionMasters = $this->masterRepository->getForFestivalEdition($edition->id);
        $assignedMap = $this->groupRepository->getAssignedMasterGroupMap($edition->id);

        $gozaCount = $editionMasters->filter(
            static fn (BoothFacilityMaster $m): bool => $m->categoryEnum()?->isGozaCategory() ?? false
        )->count();

        $masterCandidates = [];
        foreach ($editionMasters as $master) {
            $category = $master->categoryEnum();
            if ($category === null || $category->isGozaCategory()) {
                continue;
            }

            $rentalQtySum = self::calculateMasterRentalQtySum($master);
            $resolvedLabels = self::resolveMasterHeaderLabels($master);
            $assignedInfo = $assignedMap[(int) $master->id] ?? null;

            $masterCandidates[] = [
                'id' => (int) $master->id,
                'name' => $master->presenter()->displayName(),
                'vendor_name' => trim((string) ($master->vendor?->name ?? '')),
                'label_top' => $resolvedLabels['top'],
                'label_bottom' => $resolvedLabels['bottom'],
                'area_name' => $master->area?->name ?? 'エリア未設定',
                'category_label' => $master->presenter()->categoryLabel(),
                'category_icon' => $master->presenter()->categoryIcon(),
                'rental_qty_sum' => $rentalQtySum,
                'assigned_group_id' => $assignedInfo['group_id'] ?? null,
                'assigned_group_label' => $assignedInfo['label'] ?? null,
            ];
        }

        $groupPayloads = $groups->map(static function (RentalBreakdownGroup $group) use ($gozaCount): array {
            $displayMode = $group->display_mode_enum;
            $aggMode = $group->aggregation_mode_enum;
            $items = $group->boothFacilityMasters
                ->map(static fn (BoothFacilityMaster $master): array => [
                    'booth_facility_master_id' => (int) $master->id,
                    'is_visible' => (bool) ($master->pivot?->is_visible ?? true),
                    'custom_header_top' => (string) ($master->pivot?->custom_header_top ?? ''),
                    'custom_header_bottom' => (string) ($master->pivot?->custom_header_bottom ?? ''),
                ])
                ->values()
                ->all();

            $hiddenCount = count(array_filter(
                $items,
                static fn (array $item): bool => ! $item['is_visible']
            ));

            if ($group->auto_include_goza) {
                $sourceSummary = "ござ市自動対象（{$gozaCount}件・{$aggMode->shortLabel()}）";
            } elseif ($hiddenCount > 0) {
                $sourceSummary = count($items)."件所属（うち{$hiddenCount}件非表示）";
            } else {
                $sourceSummary = count($items).'件所属';
            }

            return [
                'id' => (int) $group->id,
                'sub_label' => (string) ($group->sub_label ?? ''),
                'name' => (string) $group->name,
                'display_mode' => $displayMode->value,
                'display_mode_label' => $displayMode->shortLabel(),
                'display_mode_badge' => $displayMode->badgeClasses(),
                'aggregation_mode' => $aggMode->value,
                'aggregation_mode_label' => $aggMode->shortLabel(),
                'show_summary_column' => (bool) $group->show_summary_column,
                'auto_include_goza' => (bool) $group->auto_include_goza,
                'display_order' => (int) $group->display_order,
                'is_visible' => (bool) $group->is_visible,
                'items' => $items,
                'source_summary' => $sourceSummary,
                'update_url' => route('equipments.rentals.breakdown.groups.update', $group),
                'destroy_url' => route('equipments.rentals.breakdown.groups.destroy', $group),
            ];
        })->values()->all();

        return [
            'edition_id' => (int) $edition->id,
            'goza_count' => $gozaCount,
            'groups' => $groupPayloads,
            'master_candidates' => $masterCandidates,
            'display_modes' => array_map(static fn (RentalBreakdownDisplayMode $m): array => [
                'value' => $m->value,
                'label' => $m->label(),
                'short_label' => $m->shortLabel(),
            ], RentalBreakdownDisplayMode::cases()),
            'aggregation_modes' => array_map(static fn (RentalBreakdownAggregationMode $m): array => [
                'value' => $m->value,
                'label' => $m->label(),
                'short_label' => $m->shortLabel(),
            ], RentalBreakdownAggregationMode::cases()),
            'endpoints' => [
                'store_group' => route('equipments.rentals.breakdown.groups.store'),
                'reorder_groups' => route('equipments.rentals.breakdown.groups.reorder'),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    public function createGroup(FestivalEdition $edition, array $validated): RentalBreakdownGroup
    {
        $autoGoza = (bool) ($validated['auto_include_goza'] ?? false);
        $items = $this->validateMasterAssignments($edition->id, $autoGoza, $validated, null);

        return DB::transaction(function () use ($edition, $validated, $autoGoza, $items): RentalBreakdownGroup {
            $maxOrder = $this->groupRepository->getMaxDisplayOrder($edition->id);
            $displayMode = $autoGoza
                ? RentalBreakdownDisplayMode::Aggregate->value
                : (string) $validated['display_mode'];
            $aggregationMode = (string) ($validated['aggregation_mode'] ?? RentalBreakdownAggregationMode::Sum->value);

            $group = $this->groupRepository->create([
                'festival_edition_id' => $edition->id,
                'sub_label' => $this->nullableTrim($validated['sub_label'] ?? null),
                'name' => trim((string) $validated['name']),
                'display_mode' => $displayMode,
                'aggregation_mode' => $aggregationMode,
                'show_summary_column' => (bool) ($validated['show_summary_column'] ?? true),
                'auto_include_goza' => $autoGoza,
                'display_order' => $maxOrder + 10,
                'is_visible' => (bool) ($validated['is_visible'] ?? true),
            ]);

            $this->groupRepository->syncMasters($group, $items);

            return $group;
        });
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    public function updateGroup(RentalBreakdownGroup $group, array $validated): RentalBreakdownGroup
    {
        $editionId = (int) $group->festival_edition_id;
        $autoGoza = (bool) ($validated['auto_include_goza'] ?? false);
        $items = $this->validateMasterAssignments($editionId, $autoGoza, $validated, (int) $group->id);

        return DB::transaction(function () use ($group, $validated, $autoGoza, $items): RentalBreakdownGroup {
            $displayMode = $autoGoza
                ? RentalBreakdownDisplayMode::Aggregate->value
                : (string) $validated['display_mode'];
            $aggregationMode = (string) ($validated['aggregation_mode'] ?? RentalBreakdownAggregationMode::Sum->value);

            $this->groupRepository->update($group, [
                'sub_label' => $this->nullableTrim($validated['sub_label'] ?? null),
                'name' => trim((string) $validated['name']),
                'display_mode' => $displayMode,
                'aggregation_mode' => $aggregationMode,
                'show_summary_column' => (bool) ($validated['show_summary_column'] ?? true),
                'auto_include_goza' => $autoGoza,
                'is_visible' => (bool) ($validated['is_visible'] ?? true),
            ]);

            $this->groupRepository->syncMasters($group, $items);

            return $group->fresh() ?? $group;
        });
    }

    public function deleteGroup(RentalBreakdownGroup $group): bool
    {
        return $this->groupRepository->delete($group);
    }

    /**
     * @param  array<int, int|string>  $orderedGroupIds
     */
    public function reorderGroups(FestivalEdition $edition, array $orderedGroupIds): int
    {
        return DB::transaction(
            fn (): int => $this->groupRepository->reorder($edition->id, $orderedGroupIds)
        );
    }

    /**
     * 単一ブース・設備マスターから2段ヘッダー見出しを解決
     *
     * @return array{top: string, bottom: string}
     */
    public static function resolveMasterHeaderLabels(BoothFacilityMaster $master): array
    {
        $name = trim((string) ($master->name ?? ''));
        $vendorName = trim((string) ($master->vendor?->name ?? ''));
        $notes = trim((string) ($master->notes ?? ''));
        $areaName = trim((string) ($master->area?->name ?? ''));
        $categoryLabel = $master->presenter()->categoryLabel();
        $displayName = $master->presenter()->displayName();

        if ($vendorName !== '' && $name !== '' && $name !== $vendorName) {
            return ['top' => $vendorName, 'bottom' => $name];
        }

        if ($vendorName !== '') {
            return [
                'top' => $name !== '' ? $name : $vendorName,
                'bottom' => $notes !== '' ? $notes : $categoryLabel,
            ];
        }

        return [
            'top' => $displayName,
            'bottom' => $notes !== '' ? $notes : ($areaName !== '' ? $areaName : $categoryLabel),
        ];
    }

    public static function calculateMasterRentalQtySum(BoothFacilityMaster $master): int
    {
        $sum = 0;
        foreach ($master->equipments as $eqRow) {
            if ($eqRow->equipment?->type === EquipmentType::Rental->value && (int) $eqRow->quantity > 0) {
                $sum += (int) $eqRow->quantity;
            }
        }

        return $sum;
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return list<array{booth_facility_master_id: int, is_visible: bool, custom_header_top: ?string, custom_header_bottom: ?string}>
     */
    protected function validateMasterAssignments(
        int $editionId,
        bool $autoIncludeGoza,
        array $validated,
        ?int $excludeGroupId,
    ): array {
        if ($autoIncludeGoza) {
            if ($this->groupRepository->existsAutoGozaGroup($editionId, $excludeGroupId)) {
                throw ValidationException::withMessages([
                    'auto_include_goza' => ['同じ開催回次に「ござ市区分を自動対象」とするグループは1つのみ設定できます。'],
                ]);
            }

            return [];
        }

        $rawItems = is_array($validated['items'] ?? null) ? $validated['items'] : [];
        if ($rawItems === []) {
            return [];
        }

        $normalized = [];
        $seenIds = [];
        foreach ($rawItems as $rawItem) {
            if (! is_array($rawItem)) {
                continue;
            }
            $masterId = (int) ($rawItem['booth_facility_master_id'] ?? 0);
            if ($masterId <= 0 || isset($seenIds[$masterId])) {
                continue;
            }
            $seenIds[$masterId] = true;

            $normalized[] = [
                'booth_facility_master_id' => $masterId,
                'is_visible' => array_key_exists('is_visible', $rawItem)
                    ? filter_var($rawItem['is_visible'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? true
                    : true,
                'custom_header_top' => $this->nullableTrim($rawItem['custom_header_top'] ?? null),
                'custom_header_bottom' => $this->nullableTrim($rawItem['custom_header_bottom'] ?? null),
            ];
        }

        if ($normalized === []) {
            return [];
        }

        $rawIds = array_column($normalized, 'booth_facility_master_id');

        /** @var Collection<int, BoothFacilityMaster> $masters */
        $masters = BoothFacilityMaster::query()
            ->whereIn('id', $rawIds)
            ->get()
            ->keyBy('id');

        $assignedMap = $this->groupRepository->getAssignedMasterGroupMap($editionId, $excludeGroupId);
        $hasAutoGozaGroup = $this->groupRepository->existsAutoGozaGroup($editionId, $excludeGroupId);
        $errors = [];

        foreach ($rawIds as $masterId) {
            /** @var BoothFacilityMaster|null $master */
            $master = $masters->get($masterId);
            if ($master === null || (int) $master->festival_edition_id !== $editionId) {
                $errors[] = '選択されたブース・設備に対象開催回次以外のデータが含まれています。';

                continue;
            }

            if ($hasAutoGozaGroup && ($master->categoryEnum()?->isGozaCategory() ?? false)) {
                $label = $master->presenter()->displayName();
                $errors[] = "「{$label}」はござ市自動対象グループに含まれるため重複割当できません。";

                continue;
            }

            if (isset($assignedMap[$masterId])) {
                $label = $master->presenter()->displayName();
                $errors[] = "「{$label}」は既にグループ「{$assignedMap[$masterId]['label']}」に所属しています（二重計上防止）。";
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages([
                'items' => array_values(array_unique($errors)),
            ]);
        }

        return $normalized;
    }

    protected function nullableTrim(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim((string) $value);

        return $trimmed !== '' ? $trimmed : null;
    }
}
