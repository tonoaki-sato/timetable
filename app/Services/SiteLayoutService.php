<?php

namespace App\Services;

use App\DTOs\LayoutItemFilterDTO;
use App\Enums\BoothCategory;
use App\Enums\BoothType;
use App\Enums\FacilityType;
use App\Enums\Goza\GozaApplicationStatus;
use App\Enums\Goza\GozaFireUsageType;
use App\Enums\LayoutItemType;
use App\Models\GozaApplication;
use App\Models\LayoutArea;
use App\Models\LayoutItem;
use App\Models\LayoutMap;
use App\Models\Timetable;
use App\Repositories\Contracts\LayoutAreaRepositoryInterface;
use App\Repositories\Contracts\LayoutMapRepositoryInterface;
use App\Repositories\Contracts\VendorRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class SiteLayoutService
{
    public function __construct(
        protected LayoutMapRepositoryInterface $layoutMapRepository,
        protected LayoutAreaRepositoryInterface $layoutAreaRepository,
        protected VendorRepositoryInterface $vendorRepository,
    ) {}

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
     *   categories: array<string, array{key: string, label: string, icon: string, count: int, badge: string}>,
     *   facilities: array<string, array{key: string, label: string, icon: string, count: int, badge: string}>,
     *   area_booth_types: array<int, array{area_id: int, area_name: string, is_active: bool, total_count: int, types: array<int, array{value: string, label: string, count: int}>}>
     * }
     */
    public function getSummary(LayoutMap $map, Collection $areas): array
    {
        $aggregates = $this->layoutMapRepository->getSummaryAggregates($map->id);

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
            'categories' => $categoryCounts,
            'facilities' => $facilityCounts,
            'area_booth_types' => $areaBoothTypes,
        ];
    }

    /**
     * 配置アイテム一覧をページネーション取得
     */
    public function paginateItems(LayoutMap $map, LayoutItemFilterDTO $filter): LengthAwarePaginator
    {
        return $this->layoutMapRepository->paginateItems($map, $filter);
    }

    /**
     * 配置アイテムを新規登録
     *
     * @param  array<string, mixed>  $data
     */
    public function storeItem(LayoutMap $map, array $data): LayoutItem
    {
        return $this->layoutMapRepository->storeItem($map, $this->normalizeItemPayload($data));
    }

    /**
     * 配置アイテムの更新
     *
     * @param  array<string, mixed>  $data
     */
    public function updateItem(LayoutItem $item, array $data): LayoutItem
    {
        return $this->layoutMapRepository->updateItem($item, $this->normalizeItemPayload($data));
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
     * 別日程（例: 1日目→2日目）の配置一覧を複製する
     */
    public function copyFromTimetable(Timetable $sourceTimetable, Timetable $targetTimetable, bool $overwrite = false): int
    {
        $sourceMap = $this->getLayoutMap($sourceTimetable);
        $targetMap = $this->getLayoutMap($targetTimetable);

        return DB::transaction(function () use ($sourceMap, $targetMap, $overwrite): int {
            if ($overwrite) {
                LayoutItem::query()->where('layout_map_id', $targetMap->id)->delete();
            }

            $existingCodes = LayoutItem::query()
                ->where('layout_map_id', $targetMap->id)
                ->pluck('code')
                ->flip()
                ->all();

            $sourceItems = LayoutItem::query()
                ->where('layout_map_id', $sourceMap->id)
                ->orderBy('display_order')
                ->orderBy('id')
                ->get();

            $copiedCount = 0;
            foreach ($sourceItems as $item) {
                if (! $overwrite && isset($existingCodes[$item->code])) {
                    continue;
                }

                LayoutItem::create([
                    'layout_map_id' => $targetMap->id,
                    'layout_area_id' => $item->layout_area_id,
                    'item_type' => $item->item_type,
                    'code' => $item->code,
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
                $copiedCount++;
            }

            return $copiedCount;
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
}
