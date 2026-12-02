<?php

namespace App\Services;

use App\DTOs\LayoutItemFilterDTO;
use App\Enums\BoothCategory;
use App\Enums\BoothType;
use App\Enums\FacilityType;
use App\Enums\Goza\GozaApplicationStatus;
use App\Enums\Goza\GozaFireUsageType;
use App\Enums\LayoutItemType;
use App\Models\Equipment;
use App\Models\GozaApplication;
use App\Models\LayoutArea;
use App\Models\LayoutItem;
use App\Models\LayoutItemEquipment;
use App\Models\LayoutMap;
use App\Models\SiteBaseMap;
use App\Models\SiteMapPlacement;
use App\Models\Timetable;
use App\Repositories\Contracts\EquipmentRepositoryInterface;
use App\Repositories\Contracts\LayoutAreaRepositoryInterface;
use App\Repositories\Contracts\LayoutMapRepositoryInterface;
use App\Repositories\Contracts\SiteMapRepositoryInterface;
use App\Repositories\Contracts\VendorRepositoryInterface;
use App\Services\SiteMap\SiteMapPlacementResolver;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class SiteLayoutService
{
    public function __construct(
        protected LayoutMapRepositoryInterface $layoutMapRepository,
        protected LayoutAreaRepositoryInterface $layoutAreaRepository,
        protected VendorRepositoryInterface $vendorRepository,
        protected SiteMapRepositoryInterface $siteMapRepository,
        protected SiteMapPlacementResolver $placementResolver,
        protected ?EquipmentRepositoryInterface $equipmentRepository = null,
    ) {
        $this->equipmentRepository ??= app(EquipmentRepositoryInterface::class);
    }

    /**
     * タイムテーブルで使用中の白地図マスターを解決
     */
    public function resolveActiveBaseMap(Timetable $timetable): ?SiteBaseMap
    {
        if ($timetable->site_base_map_id !== null) {
            return $timetable->siteBaseMap()->first();
        }

        return SiteBaseMap::query()
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->first();
    }

    /**
     * タイムテーブルに紐づく現場配置図面を取得（なければ作成）
     */
    public function getLayoutMap(Timetable $timetable): LayoutMap
    {
        return $this->layoutMapRepository->getOrCreateForTimetable($timetable);
    }

    /**
     * 指定配置図面で利用対象となる会場エリア一覧を取得
     *
     * @return Collection<int, LayoutArea>
     */
    public function getAreasForMap(LayoutMap $map, bool $withScopedItems = false): Collection
    {
        return $this->layoutAreaRepository->getForLayoutMap($map, $withScopedItems);
    }

    /**
     * 指定配置図面における全体およびエリア別の配置アイテム件数を取得
     *
     * @return array{total_items: int, area_totals: array<int, int>}
     */
    public function getAreaItemCounts(LayoutMap $map): array
    {
        $aggregates = $this->layoutMapRepository->getSummaryAggregates($map->id);

        return [
            'total_items' => $aggregates['total_items'],
            'area_totals' => $aggregates['area_totals'],
        ];
    }

    /**
     * 配置計画サマリー集計データを生成
     *
     * @param  Collection<int, LayoutArea>  $areas
     * @return array{
     *   total_booths: int,
     *   total_facilities: int,
     *   total_items: int,
     *   placed_count: int,
     *   unplaced_count: int,
     *   categories: array<string, array{key: string, label: string, icon: string, count: int, badge: string}>,
     *   facilities: array<string, array{key: string, label: string, icon: string, count: int, badge: string}>,
     *   area_booth_types: array<int, array{area_id: int, area_name: string, is_active: bool, total_count: int, types: array<int, array{value: string, label: string, count: int}>}>
     * }
     */
    public function getSummary(LayoutMap $map, Collection $areas, ?SiteBaseMap $baseMap = null): array
    {
        $aggregates = $this->layoutMapRepository->getSummaryAggregates($map->id, $map->timetable_id, $baseMap?->id);

        $totalBooths = $aggregates['total_booths'];
        $totalFacilities = $aggregates['total_facilities'];
        $totalItems = $aggregates['total_items'];

        // 1. 出展区分別集計 (BoothCategory)
        $categoryCounts = [];
        foreach (BoothCategory::cases() as $case) {
            $categoryCounts[$case->value] = [
                'key' => $case->value,
                'label' => $case->label(),
                'icon' => $case->icon(),
                'count' => $aggregates['booth_categories'][$case->value] ?? 0,
                'badge' => $case->badgeClasses(),
            ];
        }

        // 2. 設備区分別集計 (FacilityType)
        $facilityCounts = [];
        foreach (FacilityType::cases() as $case) {
            $facilityCounts[$case->value] = [
                'key' => $case->value,
                'label' => $case->label(),
                'icon' => $case->icon(),
                'count' => $aggregates['facility_categories'][$case->value] ?? 0,
                'badge' => $case->badgeClasses(),
            ];
        }

        // 3. 所属エリア別のブース形態別集計
        $areaBoothTypes = [];
        foreach ($areas as $area) {
            $types = [];
            $areaTypeCounts = $aggregates['area_booth_types'][$area->id] ?? [];
            foreach (BoothType::cases() as $type) {
                $cnt = $areaTypeCounts[$type->value] ?? 0;
                if ($cnt > 0) {
                    $types[] = [
                        'value' => $type->value,
                        'label' => $type->label(),
                        'count' => $cnt,
                    ];
                }
            }
            $areaBoothTypes[] = [
                'area_id' => $area->id,
                'area_name' => $area->name,
                'is_active' => (bool) $area->is_active,
                'total_count' => $aggregates['area_totals'][$area->id] ?? 0,
                'types' => $types,
            ];
        }

        return [
            'total_booths' => $totalBooths,
            'total_facilities' => $totalFacilities,
            'total_items' => $totalItems,
            'placed_count' => $aggregates['placed_count'],
            'unplaced_count' => $aggregates['unplaced_count'],
            'categories' => $categoryCounts,
            'facilities' => $facilityCounts,
            'area_booth_types' => $areaBoothTypes,
        ];
    }

    /**
     * 配置アイテム一覧をページネーション取得
     */
    public function paginateItems(LayoutMap $map, LayoutItemFilterDTO $filter, ?SiteBaseMap $baseMap = null): LengthAwarePaginator
    {
        return $this->layoutMapRepository->paginateItems($map, $filter, $map->timetable_id, $baseMap?->id);
    }

    /**
     * エリア・設備種別別の「次の空き識別コード」候補を取得
     *
     * @param  Collection<int, LayoutArea>  $areas
     * @return array{
     *   by_area: array<int, string>,
     *   by_facility_type: array<string, string>,
     *   default_booth: string
     * }
     */
    public function getNextCodeSuggestions(LayoutMap $map, Collection $areas): array
    {
        return $this->placementResolver->suggestNextCodes($map, $areas);
    }

    /**
     * 承認済みござ市申込のうち、この配置台帳へ未割当の件数を取得
     */
    public function getUnassignedApprovedApplicationsCount(Timetable $timetable, LayoutMap $map): int
    {
        $assignedIds = LayoutItem::query()
            ->where('layout_map_id', $map->id)
            ->whereNotNull('goza_application_id')
            ->pluck('goza_application_id');

        return GozaApplication::query()
            ->where('status', GozaApplicationStatus::Approved->value)
            ->when(
                $timetable->festival_edition_id !== null,
                fn ($q) => $q->where('festival_edition_id', $timetable->festival_edition_id)
            )
            ->when(
                $assignedIds->isNotEmpty(),
                fn ($q) => $q->whereNotIn('id', $assignedIds->all())
            )
            ->count();
    }

    /**
     * 配置アイテムを新規登録
     *
     * @param  array<string, mixed>  $data
     */
    public function storeItem(LayoutMap $map, array $data): LayoutItem
    {
        $equipmentsData = is_array($data['equipments'] ?? null) ? $data['equipments'] : [];
        unset($data['equipments']);

        return DB::transaction(function () use ($map, $data, $equipmentsData): LayoutItem {
            $item = $this->layoutMapRepository->storeItem($map, $this->normalizeItemPayload($data));
            $this->syncItemEquipments($item, $equipmentsData);

            return $item->fresh(['area', 'vendor', 'gozaApplication', 'extinguisherAllocation', 'equipments.equipment']) ?? $item;
        });
    }

    /**
     * 配置アイテムの更新（白地図配置コード・区分色・使用資機材も自動同期）
     *
     * @param  array<string, mixed>  $data
     */
    public function updateItem(LayoutItem $item, array $data): LayoutItem
    {
        $item->loadMissing('vendor');
        $previousCode = (string) $item->code;
        $previousName = $item->presenter()->displayName();
        $hasEquipments = array_key_exists('equipments', $data);
        $equipmentsData = is_array($data['equipments'] ?? null) ? $data['equipments'] : [];
        unset($data['equipments']);

        return DB::transaction(function () use ($item, $data, $previousCode, $previousName, $hasEquipments, $equipmentsData): LayoutItem {
            $updated = $this->layoutMapRepository->updateItem($item, $this->normalizeItemPayload($data));
            if ($hasEquipments || $updated->goza_application_id !== null) {
                $this->syncItemEquipments($updated, $equipmentsData);
            }
            $this->placementResolver->syncPlacementsForLayoutItem($updated, $previousCode, $previousName);

            return $updated->fresh(['area', 'vendor', 'gozaApplication', 'extinguisherAllocation', 'equipments.equipment']) ?? $updated;
        });
    }

    /**
     * セレクトボックス用の資機材マスター一覧を取得
     *
     * @return Collection<int, Equipment>
     */
    public function getEquipmentsForSelect(): Collection
    {
        return $this->equipmentRepository->getAllOrdered();
    }

    /**
     * 配置アイテムの削除
     */
    public function deleteItem(LayoutItem $item): void
    {
        $this->layoutMapRepository->deleteItem($item);
    }

    /**
     * 全出展・出店者を取得（セレクトボックス用）
     */
    public function getVendorsForSelect(?Timetable $timetable = null): Collection
    {
        return $this->vendorRepository->getAllForSelect();
    }

    /**
     * 配置割当セレクト用の確定済ござ市申込一覧を取得
     *
     * @return Collection<int, GozaApplication>
     */
    public function getGozaApplicationsForSelect(Timetable $timetable): Collection
    {
        return GozaApplication::query()
            ->with(['vendor', 'lines'])
            ->where('status', GozaApplicationStatus::Approved->value)
            ->when(
                $timetable->festival_edition_id !== null,
                fn ($q) => $q->where('festival_edition_id', $timetable->festival_edition_id)
            )
            ->orderBy('application_code')
            ->orderBy('id')
            ->get();
    }

    /**
     * 別日程（例: 1日目→2日目）の配置一覧および白地図配置座標を複製する
     *
     * @return array{items: int, placements: int}
     */
    public function copyFromTimetable(
        Timetable $sourceTimetable,
        Timetable $targetTimetable,
        bool $overwrite = false,
        bool $copyMapPlacements = true,
    ): array {
        $sourceMap = $this->getLayoutMap($sourceTimetable);
        $targetMap = $this->getLayoutMap($targetTimetable);

        return DB::transaction(function () use ($sourceTimetable, $targetTimetable, $sourceMap, $targetMap, $overwrite, $copyMapPlacements): array {
            if ($overwrite) {
                LayoutItem::query()->where('layout_map_id', $targetMap->id)->delete();
            }

            $existingItemsByCode = LayoutItem::query()
                ->where('layout_map_id', $targetMap->id)
                ->get()
                ->keyBy(static fn (LayoutItem $i): string => strtoupper(trim((string) $i->code)));

            $sourceItems = LayoutItem::query()
                ->with('equipments')
                ->where('layout_map_id', $sourceMap->id)
                ->orderBy('display_order')
                ->orderBy('id')
                ->get();

            $copiedItemsCount = 0;
            /** @var array<int, int> $oldToNewItemId */
            $oldToNewItemId = [];

            foreach ($sourceItems as $item) {
                $normCode = strtoupper(trim((string) $item->code));
                if (! $overwrite && $existingItemsByCode->has($normCode)) {
                    $oldToNewItemId[$item->id] = $existingItemsByCode->get($normCode)->id;

                    continue;
                }

                $createdItem = LayoutItem::create([
                    'layout_map_id' => $targetMap->id,
                    'layout_area_id' => $item->layout_area_id,
                    'item_type' => $item->item_type,
                    'code' => $normCode,
                    'name' => $item->name,
                    'status' => $item->status,
                    'category' => $item->category,
                    'booth_type' => $item->booth_type,
                    'vendor_id' => $item->vendor_id,
                    'goza_application_id' => $item->goza_application_id,
                    'extinguisher_allocation_id' => null,
                    'booth_units' => $item->booth_units,
                    'fire_usage_type' => $item->fire_usage_type,
                    'is_own_storefront' => $item->is_own_storefront,
                    'has_in_store_handwash' => $item->has_in_store_handwash,
                    'location_description' => $item->location_description,
                    'notes' => $item->notes,
                    'display_order' => $item->display_order,
                ]);
                if ($createdItem->goza_application_id === null) {
                    foreach ($item->equipments as $equip) {
                        LayoutItemEquipment::create([
                            'layout_item_id' => $createdItem->id,
                            'equipment_id' => $equip->equipment_id,
                            'quantity' => $equip->quantity,
                            'notes' => $equip->notes,
                        ]);
                    }
                }
                $oldToNewItemId[$item->id] = $createdItem->id;
                $copiedItemsCount++;
            }

            $copiedPlacementsCount = 0;
            if ($copyMapPlacements) {
                $sourceBaseMap = $this->resolveActiveBaseMap($sourceTimetable);
                $targetBaseMap = $this->resolveActiveBaseMap($targetTimetable) ?? $sourceBaseMap;

                if ($sourceBaseMap !== null && $targetBaseMap !== null) {
                    $sourcePlacements = SiteMapPlacement::query()
                        ->where('timetable_id', $sourceTimetable->id)
                        ->where('site_base_map_id', $sourceBaseMap->id)
                        ->orderBy('z_index')
                        ->orderBy('id')
                        ->get();

                    if ($overwrite) {
                        SiteMapPlacement::query()
                            ->where('timetable_id', $targetTimetable->id)
                            ->where('site_base_map_id', $targetBaseMap->id)
                            ->delete();
                    }

                    $alreadyPlacedItemIds = SiteMapPlacement::query()
                        ->where('timetable_id', $targetTimetable->id)
                        ->where('site_base_map_id', $targetBaseMap->id)
                        ->whereNotNull('layout_item_id')
                        ->pluck('layout_item_id')
                        ->flip()
                        ->all();

                    foreach ($sourcePlacements as $sp) {
                        $newLayoutItemId = null;
                        if ($sp->layout_item_id !== null) {
                            $newLayoutItemId = $oldToNewItemId[$sp->layout_item_id] ?? null;
                            if ($newLayoutItemId === null || isset($alreadyPlacedItemIds[$newLayoutItemId])) {
                                continue;
                            }
                            $alreadyPlacedItemIds[$newLayoutItemId] = true;
                        }

                        SiteMapPlacement::create([
                            'timetable_id' => $targetTimetable->id,
                            'site_base_map_id' => $targetBaseMap->id,
                            'layout_item_id' => $newLayoutItemId,
                            'shape_type' => $sp->shape_type,
                            'display_text' => $sp->display_text,
                            'font_size' => $sp->font_size,
                            'color_theme' => $sp->color_theme,
                            'pos_x' => $sp->pos_x,
                            'pos_y' => $sp->pos_y,
                            'width' => $sp->width,
                            'height' => $sp->height,
                            'rotation' => $sp->rotation,
                            'is_rotation_locked' => $sp->is_rotation_locked,
                            'show_hygiene_circle' => $sp->show_hygiene_circle,
                            'arc_start_angle' => $sp->arc_start_angle,
                            'arc_end_angle' => $sp->arc_end_angle,
                            'z_index' => $sp->z_index,
                            'notes' => $sp->notes,
                            'meta_data' => $sp->meta_data,
                        ]);
                        $copiedPlacementsCount++;
                    }
                }
            }

            return [
                'items' => $copiedItemsCount,
                'placements' => $copiedPlacementsCount,
            ];
        });
    }

    /**
     * ござ市連動フィールドを整形（設備時はクリア・申込紐づけ時は初期補完）
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function normalizeItemPayload(array $data): array
    {
        if (isset($data['code'])) {
            $data['code'] = strtoupper(trim((string) $data['code']));
        }
        $itemType = $data['item_type'] ?? LayoutItemType::Booth->value;
        if ($itemType instanceof LayoutItemType) {
            $itemType = $itemType->value;
        }

        if ($itemType === LayoutItemType::Facility->value) {
            $data['vendor_id'] = null;
            $data['goza_application_id'] = null;
            $data['booth_units'] = 1.0;
            $data['fire_usage_type'] = GozaFireUsageType::None->value;
            $data['is_own_storefront'] = false;
            $data['has_in_store_handwash'] = false;

            return $data;
        }

        if (! empty($data['goza_application_id'])) {
            $application = GozaApplication::with('vendor')->find((int) $data['goza_application_id']);
            if ($application) {
                $data['vendor_id'] ??= $application->vendor_id;
                $data['booth_units'] ??= $application->total_booth_units;
                $data['fire_usage_type'] ??= $application->fire_usage_type;
                if (empty($data['name']) && $application->vendor) {
                    $data['name'] = $application->vendor->name;
                }
            }
        }

        $data['booth_units'] ??= 1.0;
        $data['fire_usage_type'] ??= GozaFireUsageType::None->value;

        return $data;
    }

    /**
     * 配置アイテムに紐づく使用資機材を同期（ござ市申込紐づき時は二重計上防止のため空にする）
     *
     * @param  array<int, array<string, mixed>>  $equipmentsData
     */
    protected function syncItemEquipments(LayoutItem $item, array $equipmentsData): void
    {
        $item->equipments()->delete();

        if ($item->goza_application_id !== null) {
            return;
        }

        $seenIds = [];
        foreach ($equipmentsData as $row) {
            if (! is_array($row)) {
                continue;
            }
            $equipId = isset($row['equipment_id']) ? (int) $row['equipment_id'] : 0;
            if ($equipId <= 0 || isset($seenIds[$equipId])) {
                continue;
            }
            $seenIds[$equipId] = true;

            $quantity = max(1, (int) ($row['quantity'] ?? 1));
            $notes = isset($row['notes']) && trim((string) $row['notes']) !== ''
                ? trim((string) $row['notes'])
                : null;

            $item->equipments()->create([
                'equipment_id' => $equipId,
                'quantity' => $quantity,
                'notes' => $notes,
            ]);
        }
    }
}
