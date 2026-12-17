<?php

namespace App\Services\VisitorMap;

use App\DTOs\VisitorMap\VisitorMapSyncDiffDTO;
use App\Enums\BoothFacilityCategory;
use App\Enums\SiteMapType;
use App\Enums\VisitorMap\VisitorCategoryIcon;
use App\Enums\VisitorMap\VisitorFacilityKind;
use App\Enums\VisitorMap\VisitorMapSection;
use App\Models\BoothFacilityMaster;
use App\Models\FestivalEdition;
use App\Models\SiteMapPlacement;
use App\Models\VisitorMap;
use App\Models\VisitorMapCategory;
use App\Models\VisitorMapFacility;
use App\Models\VisitorMapSpot;
use App\Repositories\Contracts\BoothFacilityMasterRepositoryInterface;
use App\Repositories\Contracts\SiteMapPlacementRepositoryInterface;
use App\Repositories\Contracts\SiteMapRepositoryInterface;
use App\Repositories\Contracts\VisitorMapRepositoryInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class VisitorMapSyncService
{
    /**
     * 標準カテゴリ定義
     *
     * @var list<array{code: string, name: string, color_hex: string, icon_key: VisitorCategoryIcon, display_order: int}>
     */
    private const array DEFAULT_CATEGORIES = [
        ['code' => 'outdoor_cooking', 'name' => '屋外調理', 'color_hex' => '#D9532F', 'icon_key' => VisitorCategoryIcon::Cooking, 'display_order' => 10],
        ['code' => 'cooked_food', 'name' => '食品・飲料', 'color_hex' => '#15803D', 'icon_key' => VisitorCategoryIcon::Food, 'display_order' => 20],
        ['code' => 'general_goods', 'name' => '雑貨・体験', 'color_hex' => '#0369A1', 'icon_key' => VisitorCategoryIcon::Goods, 'display_order' => 30],
        ['code' => 'corporate_kc', 'name' => 'キッチンカー・企業', 'color_hex' => '#EA580C', 'icon_key' => VisitorCategoryIcon::KitchenCar, 'display_order' => 40],
        ['code' => 'special_event', 'name' => '特設展示・イベント', 'color_hex' => '#7C3AED', 'icon_key' => VisitorCategoryIcon::Event, 'display_order' => 50],
    ];

    public function __construct(
        protected VisitorMapRepositoryInterface $repository,
        protected SiteMapToVisitorCoordinateMapper $coordinateMapper,
        protected VisitorMapPinLayoutResolver $layoutResolver,
        protected ?BoothFacilityMasterRepositoryInterface $masterRepository = null,
        protected ?SiteMapRepositoryInterface $siteMapRepository = null,
        protected ?SiteMapPlacementRepositoryInterface $placementRepository = null,
    ) {
        $this->masterRepository ??= app(BoothFacilityMasterRepositoryInterface::class);
        $this->siteMapRepository ??= app(SiteMapRepositoryInterface::class);
        $this->placementRepository ??= app(SiteMapPlacementRepositoryInterface::class);
    }

    /**
     * 標準5カテゴリが存在することを保証し code => model マップを返す
     *
     * @return Collection<string, VisitorMapCategory>
     */
    public function ensureDefaultCategories(VisitorMap $visitorMap): Collection
    {
        $existing = $visitorMap->categories()->get()->keyBy('code');

        foreach (self::DEFAULT_CATEGORIES as $def) {
            if (! $existing->has($def['code'])) {
                $created = $this->repository->createCategory($visitorMap, [
                    'code' => $def['code'],
                    'name' => $def['name'],
                    'color_hex' => $def['color_hex'],
                    'icon_key' => $def['icon_key'],
                    'display_order' => $def['display_order'],
                    'is_visible_in_legend' => true,
                ]);
                $existing->put($def['code'], $created);
            }
        }

        return $existing;
    }

    /**
     * 指定開催年次の会場配置・白地図データから初回スポット＆施設を生成
     */
    public function initialPopulateFromEdition(VisitorMap $visitorMap): void
    {
        DB::transaction(function () use ($visitorMap): void {
            $categories = $this->ensureDefaultCategories($visitorMap);
            $extracted = $this->extractExpectedEntries($visitorMap, $categories);

            $pinNumber = 1;
            $order = 10;
            foreach ($extracted['spots'] as $entry) {
                $this->repository->createSpot($visitorMap, [
                    'visitor_map_category_id' => $entry['category_id'],
                    'map_section' => $entry['map_section'],
                    'booth_facility_master_id' => $entry['booth_facility_master_id'],
                    'site_map_placement_id' => $entry['site_map_placement_id'],
                    'pin_number' => $pinNumber,
                    'booth_code' => $entry['booth_code'],
                    'name' => $entry['name'],
                    'sub_category' => $entry['sub_category'],
                    'description' => $entry['description'],
                    'is_cancelled' => $entry['is_cancelled'],
                    'show_on_map' => true,
                    'show_in_card_list' => true,
                    'pin_x' => $entry['pin_x'],
                    'pin_y' => $entry['pin_y'],
                    'display_order' => $order,
                ]);
                $pinNumber++;
                $order += 10;
            }

            foreach ($extracted['facilities'] as $fac) {
                $this->repository->createFacility($visitorMap, [
                    'map_section' => $fac['map_section'],
                    'booth_facility_master_id' => $fac['booth_facility_master_id'],
                    'site_map_placement_id' => $fac['site_map_placement_id'],
                    'facility_kind' => $fac['facility_kind'],
                    'label' => $fac['label'],
                    'pos_x' => $fac['pos_x'],
                    'pos_y' => $fac['pos_y'],
                    'scale' => 1.00,
                    'rotation' => 0,
                    'color_hex' => $fac['color_hex'],
                    'show_in_legend' => $fac['show_in_legend'],
                ]);
            }
        });
    }

    /**
     * 会場配置・白地図と現在の来場者マップの差分を算出（プレビュー用）
     */
    public function previewDiff(VisitorMap $visitorMap): VisitorMapSyncDiffDTO
    {
        $visitorMap->loadMissing('festivalEdition');
        $categories = $this->ensureDefaultCategories($visitorMap);
        $extracted = $this->extractExpectedEntries($visitorMap, $categories);
        $existingSpots = $visitorMap->spots()->get();
        $existingByMasterId = $existingSpots->whereNotNull('booth_facility_master_id')->keyBy('booth_facility_master_id');

        $diffItems = [];
        $added = 0;
        $updated = 0;
        $moved = 0;
        $removed = 0;
        $matchedSpotIds = [];

        foreach ($extracted['spots'] as $entry) {
            /** @var VisitorMapSpot|null $current */
            $current = $existingByMasterId->get($entry['booth_facility_master_id']);
            if ($current === null && $entry['booth_code'] !== null && $entry['booth_code'] !== '') {
                $current = $existingSpots->first(function (VisitorMapSpot $s) use ($entry): bool {
                    return $s->booth_code !== null && $s->booth_code === $entry['booth_code'];
                });
            }

            if ($current === null) {
                $added++;
                $diffItems[] = [
                    'key' => 'add_'.$entry['booth_facility_master_id'],
                    'action' => 'add',
                    'action_label' => '新規追加',
                    'spot_id' => null,
                    'booth_facility_master_id' => $entry['booth_facility_master_id'],
                    'site_map_placement_id' => $entry['site_map_placement_id'],
                    'booth_code' => $entry['booth_code'],
                    'name' => $entry['name'],
                    'current_name' => null,
                    'description' => $entry['description'],
                    'sub_category' => $entry['sub_category'],
                    'category_id' => $entry['category_id'],
                    'map_section' => $entry['map_section']->value,
                    'pin_x' => $entry['pin_x'],
                    'pin_y' => $entry['pin_y'],
                    'is_cancelled' => $entry['is_cancelled'],
                ];

                continue;
            }

            $matchedSpotIds[] = $current->id;
            $posChanged = abs((float) $current->pin_x - $entry['pin_x']) > 4.0
                || abs((float) $current->pin_y - $entry['pin_y']) > 4.0
                || ($current->map_section?->value !== $entry['map_section']->value);
            $metaChanged = $current->name !== $entry['name']
                || $current->booth_code !== $entry['booth_code']
                || (bool) $current->is_cancelled !== $entry['is_cancelled'];

            if ($posChanged || $metaChanged) {
                $action = $posChanged ? 'move' : 'update';
                if ($posChanged) {
                    $moved++;
                } else {
                    $updated++;
                }

                $diffItems[] = [
                    'key' => $action.'_'.$current->id,
                    'action' => $action,
                    'action_label' => $posChanged ? '位置・情報更新' : '店舗情報変更',
                    'spot_id' => $current->id,
                    'booth_facility_master_id' => $entry['booth_facility_master_id'],
                    'site_map_placement_id' => $entry['site_map_placement_id'],
                    'booth_code' => $entry['booth_code'],
                    'name' => $entry['name'],
                    'current_name' => $current->name,
                    'description' => $entry['description'],
                    'sub_category' => $entry['sub_category'],
                    'category_id' => $entry['category_id'],
                    'map_section' => $entry['map_section']->value,
                    'pin_x' => $entry['pin_x'],
                    'pin_y' => $entry['pin_y'],
                    'is_cancelled' => $entry['is_cancelled'],
                ];
            }
        }

        // マスター台帳上で削除になった連動スポットを検知
        foreach ($existingSpots as $existing) {
            if ($existing->booth_facility_master_id !== null && ! in_array($existing->id, $matchedSpotIds, true)) {
                $removed++;
                $diffItems[] = [
                    'key' => 'remove_'.$existing->id,
                    'action' => 'remove',
                    'action_label' => '元データから削除/取消',
                    'spot_id' => $existing->id,
                    'booth_facility_master_id' => $existing->booth_facility_master_id,
                    'site_map_placement_id' => null,
                    'booth_code' => $existing->booth_code,
                    'name' => $existing->name,
                    'current_name' => $existing->name,
                    'description' => $existing->description,
                    'sub_category' => $existing->sub_category,
                    'category_id' => $existing->visitor_map_category_id,
                    'map_section' => ($existing->map_section ?? VisitorMapSection::North)->value,
                    'pin_x' => (float) $existing->pin_x,
                    'pin_y' => (float) $existing->pin_y,
                    'is_cancelled' => true,
                ];
            }
        }

        return new VisitorMapSyncDiffDTO(
            festivalEditionId: (int) $visitorMap->festival_edition_id,
            festivalEditionName: (string) ($visitorMap->festivalEdition?->name ?? '開催回次'),
            items: $diffItems,
            facilityItems: array_map(static function (array $f): array {
                return [
                    'booth_facility_master_id' => $f['booth_facility_master_id'],
                    'site_map_placement_id' => $f['site_map_placement_id'],
                    'facility_kind' => $f['facility_kind']->value,
                    'label' => $f['label'],
                    'map_section' => $f['map_section']->value,
                    'pos_x' => $f['pos_x'],
                    'pos_y' => $f['pos_y'],
                    'color_hex' => $f['color_hex'],
                    'show_in_legend' => $f['show_in_legend'],
                ];
            }, $extracted['facilities']),
            addedCount: $added,
            updatedCount: $updated,
            movedCount: $moved,
            removedCount: $removed,
        );
    }

    /**
     * 差分一覧のうち選択された項目をマージ適用（手動編集保護オプション付き）
     *
     * @param  list<string>|null  $selectedKeys
     */
    public function applyDiff(
        VisitorMap $visitorMap,
        ?array $selectedKeys = null,
        bool $protectManualEdits = true,
        bool $syncFacilities = true,
    ): int {
        $diff = $this->previewDiff($visitorMap);
        $appliedCount = 0;

        DB::transaction(function () use ($visitorMap, $diff, $selectedKeys, $protectManualEdits, $syncFacilities, &$appliedCount): void {
            $nextPin = $this->repository->getNextPinNumber($visitorMap);

            foreach ($diff->items as $item) {
                if ($selectedKeys !== null && ! in_array($item['key'], $selectedKeys, true)) {
                    continue;
                }

                if ($item['action'] === 'add') {
                    $this->repository->createSpot($visitorMap, [
                        'visitor_map_category_id' => $item['category_id'],
                        'map_section' => VisitorMapSection::from($item['map_section']),
                        'booth_facility_master_id' => $item['booth_facility_master_id'],
                        'site_map_placement_id' => $item['site_map_placement_id'],
                        'pin_number' => $nextPin++,
                        'booth_code' => $item['booth_code'],
                        'name' => $item['name'],
                        'sub_category' => $item['sub_category'],
                        'description' => $item['description'],
                        'is_cancelled' => (bool) $item['is_cancelled'],
                        'show_on_map' => true,
                        'show_in_card_list' => true,
                        'pin_x' => $item['pin_x'],
                        'pin_y' => $item['pin_y'],
                        'display_order' => $nextPin * 10,
                    ]);
                    $appliedCount++;

                    continue;
                }

                $spot = $visitorMap->spots()->find($item['spot_id']);
                if (! $spot instanceof VisitorMapSpot) {
                    continue;
                }

                if ($item['action'] === 'remove') {
                    $this->repository->updateSpot($spot, ['is_cancelled' => true]);
                    $appliedCount++;

                    continue;
                }

                $updatePayload = [
                    'booth_facility_master_id' => $item['booth_facility_master_id'],
                    'site_map_placement_id' => $item['site_map_placement_id'],
                    'booth_code' => $item['booth_code'],
                    'name' => $item['name'],
                    'is_cancelled' => (bool) $item['is_cancelled'],
                    'visitor_map_category_id' => $item['category_id'],
                ];

                if (! $protectManualEdits) {
                    $updatePayload['description'] = $item['description'];
                    $updatePayload['sub_category'] = $item['sub_category'];
                    $updatePayload['map_section'] = VisitorMapSection::from($item['map_section']);
                    $updatePayload['pin_x'] = $item['pin_x'];
                    $updatePayload['pin_y'] = $item['pin_y'];
                } elseif ($item['action'] === 'move') {
                    $updatePayload['map_section'] = VisitorMapSection::from($item['map_section']);
                    $updatePayload['pin_x'] = $item['pin_x'];
                    $updatePayload['pin_y'] = $item['pin_y'];
                }

                $this->repository->updateSpot($spot, $updatePayload);
                $appliedCount++;
            }

            if ($syncFacilities) {
                $existingFacs = $visitorMap->facilities()->whereNotNull('booth_facility_master_id')->get()->keyBy('booth_facility_master_id');
                foreach ($diff->facilityItems as $facItem) {
                    $fac = $existingFacs->get($facItem['booth_facility_master_id']);
                    if ($fac instanceof VisitorMapFacility) {
                        if (! $protectManualEdits) {
                            $this->repository->updateFacility($fac, [
                                'map_section' => VisitorMapSection::from($facItem['map_section']),
                                'pos_x' => $facItem['pos_x'],
                                'pos_y' => $facItem['pos_y'],
                                'label' => $facItem['label'],
                            ]);
                        }
                    } else {
                        $this->repository->createFacility($visitorMap, [
                            'map_section' => VisitorMapSection::from($facItem['map_section']),
                            'booth_facility_master_id' => $facItem['booth_facility_master_id'],
                            'site_map_placement_id' => $facItem['site_map_placement_id'],
                            'facility_kind' => VisitorFacilityKind::from($facItem['facility_kind']),
                            'label' => $facItem['label'],
                            'pos_x' => $facItem['pos_x'],
                            'pos_y' => $facItem['pos_y'],
                            'scale' => 1.00,
                            'rotation' => 0,
                            'color_hex' => $facItem['color_hex'],
                            'show_in_legend' => $facItem['show_in_legend'],
                        ]);
                    }
                }
            }

        });

        return $appliedCount;
    }

    /**
     * 開催年次から来場者マップ掲載対象のスポット（隣接コマ統合・飛び地分離）・施設（水道・控室除外）を抽出
     *
     * @param  Collection<string, VisitorMapCategory>  $categories
     * @return array{spots: list<array<string, mixed>>, facilities: list<array<string, mixed>>}
     */
    protected function extractExpectedEntries(VisitorMap $visitorMap, Collection $categories): array
    {
        $editionId = (int) $visitorMap->festival_edition_id;
        $items = $this->masterRepository->getForFestivalEdition($editionId);
        $boothSiteMaps = $this->siteMapRepository->getForEditionAndType(
            $visitorMap->festivalEdition ?? FestivalEdition::findOrFail($editionId),
            SiteMapType::BoothFacility
        );

        $allPlacements = new Collection;
        foreach ($boothSiteMaps as $boothSiteMap) {
            foreach ($this->placementRepository->getForSiteMap($boothSiteMap) as $pl) {
                $allPlacements->push($pl);
            }
        }

        $placementsByMasterId = new Collection;
        foreach ($allPlacements as $pl) {
            $mid = (int) $pl->booth_facility_master_id;
            $existing = $placementsByMasterId->get($mid);
            $hasCode = trim((string) ($pl->code ?? '')) !== '';
            $existingHasCode = $existing !== null && trim((string) ($existing->code ?? '')) !== '';
            if ($existing === null || (! $existingHasCode && $hasCode)) {
                $placementsByMasterId->put($mid, $pl);
            }
        }

        $placementByText = [];
        foreach ($allPlacements as $pl) {
            $key = mb_strtolower(trim($pl->presenter()->displayText()));
            if ($key !== '' && ! isset($placementByText[$key])) {
                $placementByText[$key] = $pl;
            }
        }

        // ブースと設備に分離
        $boothItems = [];
        $facilityItems = [];

        foreach ($items as $item) {
            if ($item->isFacility()) {
                $mappedFacility = $this->buildFacilityEntry($item, $allPlacements, $placementsByMasterId, $placementByText);
                if ($mappedFacility !== null) {
                    $facilityItems[] = $mappedFacility;
                }

                continue;
            }

            // 空きコマ除外
            $displayName = trim((string) ($item->name ?: $item->vendor?->name ?? ''));
            if ($displayName === '') {
                continue;
            }

            $boothItems[] = $item;
        }

        // 隣接コマ結合・飛び地分離してスポット配列生成
        $groupedSpots = $this->groupAdjacentBooths($boothItems, $categories, $placementsByMasterId, $placementByText);

        return $this->layoutResolver->resolveExtractedEntries($groupedSpots, $facilityItems);
    }

    /**
     * 隣接する同一出店者コマのみ結合し、非隣接（飛び地）は別ピンへ分離
     *
     * @param  list<BoothFacilityMaster>  $boothItems
     * @param  Collection<string, VisitorMapCategory>  $categories
     * @param  Collection<int, SiteMapPlacement>  $placementsByMasterId
     * @param  array<string, SiteMapPlacement>  $placementByText
     * @return list<array<string, mixed>>
     */
    protected function groupAdjacentBooths(
        array $boothItems,
        Collection $categories,
        Collection $placementsByMasterId,
        array $placementByText,
    ): array {
        $resolveCode = static fn (BoothFacilityMaster $m): string => strtoupper(trim((string) ($placementsByMasterId->get($m->id)?->code ?? '')));

        // A列・B列・駐車場の視認しやすい順序で整列
        usort($boothItems, function (BoothFacilityMaster $a, BoothFacilityMaster $b) use ($resolveCode): int {
            $codeA = $resolveCode($a);
            $codeB = $resolveCode($b);

            return $this->sortWeightForCode($codeA) <=> $this->sortWeightForCode($codeB)
                ?: strcmp($codeA !== '' ? $codeA : 'ZZZZ', $codeB !== '' ? $codeB : 'ZZZZ')
                ?: ($a->id <=> $b->id);
        });

        $groups = [];
        foreach ($boothItems as $item) {
            $name = trim((string) ($item->name ?: $item->vendor?->name ?? ''));
            $code = $resolveCode($item);
            $lastIdx = count($groups) - 1;

            if ($lastIdx >= 0 && $this->isAdjacentToPreviousGroup($groups[$lastIdx]['items'], $item, $name, $code, $resolveCode)) {
                $groups[$lastIdx]['items'][] = $item;
            } else {
                $groups[] = [
                    'name' => $name,
                    'items' => [$item],
                ];
            }
        }

        $result = [];
        foreach ($groups as $group) {
            /** @var list<BoothFacilityMaster> $groupItems */
            $groupItems = $group['items'];
            $primary = $groupItems[0];
            $codes = array_values(array_filter(array_map($resolveCode, $groupItems), static fn (string $c): bool => $c !== ''));
            $boothCode = $codes !== [] ? $this->formatMergedBoothCode($codes) : null;

            /** @var SiteMapPlacement|null $placement */
            $placement = $placementsByMasterId->get($primary->id)
                ?? ($resolveCode($primary) !== '' ? ($placementByText[mb_strtolower($resolveCode($primary))] ?? null) : null)
                ?? ($placementByText[mb_strtolower(trim((string) $group['name']))] ?? null);

            $mappedPos = $this->coordinateMapper->map($placement, $primary);
            $categoryCode = $this->resolveCategoryCode($primary);
            $categoryModel = $categories->get($categoryCode) ?? $categories->first();

            $description = trim((string) $primary->notes);
            if ($description === '') {
                $description = trim((string) ($primary->vendor?->handling_items ?? ''));
            }
            if ($description === '') {
                $description = trim((string) ($primary->location_description ?? ''));
            }

            $result[] = [
                'booth_facility_master_id' => $primary->id,
                'site_map_placement_id' => $placement?->id,
                'category_id' => $categoryModel?->id,
                'map_section' => $mappedPos['map_section'],
                'booth_code' => $boothCode,
                'name' => $group['name'],
                'sub_category' => $primary->area?->name ?? $primary->location_description,
                'description' => $description !== '' ? $description : null,
                'is_cancelled' => false,
                'pin_x' => $mappedPos['x'],
                'pin_y' => $mappedPos['y'],
            ];
        }

        return $result;
    }

    /**
     * @param  list<BoothFacilityMaster>  $prevItems
     * @param  callable(BoothFacilityMaster): string  $resolveCode
     */
    protected function isAdjacentToPreviousGroup(array $prevItems, BoothFacilityMaster $current, string $name, string $code, callable $resolveCode): bool
    {
        if ($code === '') {
            return false;
        }

        $prev = $prevItems[count($prevItems) - 1];
        $prevName = trim((string) ($prev->name ?: $prev->vendor?->name ?? ''));
        if ($prevName !== $name) {
            return false;
        }

        if ($current->vendor_id !== null && $prev->vendor_id !== null && $current->vendor_id !== $prev->vendor_id) {
            return false;
        }

        $prevCode = $resolveCode($prev);
        if (preg_match('/^([AB])(\d+)$/', $prevCode, $pm) === 1 && preg_match('/^([AB])(\d+)$/', $code, $cm) === 1) {
            return $pm[1] === $cm[1] && abs((int) $pm[2] - (int) $cm[2]) === 1;
        }

        return false;
    }

    /**
     * @param  list<string>  $codes
     */
    protected function formatMergedBoothCode(array $codes): string
    {
        if (count($codes) === 1) {
            return $codes[0];
        }

        $first = $codes[0];
        $last = $codes[count($codes) - 1];
        if (preg_match('/^([AB])(\d+)$/', $first, $fm) === 1 && preg_match('/^([AB])(\d+)$/', $last, $lm) === 1 && $fm[1] === $lm[1]) {
            $nums = [(int) $fm[2], (int) $lm[2]];
            sort($nums);

            return $fm[1].str_pad((string) $nums[0], 2, '0', STR_PAD_LEFT).'-'.str_pad((string) $nums[1], 2, '0', STR_PAD_LEFT);
        }

        return implode('・', $codes);
    }

    protected function sortWeightForCode(string $code): int
    {
        $upper = strtoupper(trim($code));
        if (preg_match('/^A(\d+)/', $upper, $m) === 1) {
            $n = (int) $m[1];

            // A51..A31 (North: 1000..1020), A30..A01 (South: 3000..3030)
            return $n >= 31 ? (1000 + (51 - $n)) : (3000 + (30 - $n));
        }
        if (preg_match('/^B(\d+)/', $upper, $m) === 1) {
            $n = (int) $m[1];

            // B30..B18 (North: 1500..1512), B17..B01 (South: 3500..3517)
            return $n >= 18 ? (1500 + (30 - $n)) : (3500 + (17 - $n));
        }
        if (str_starts_with($upper, 'SS-')) {
            return 2000;
        }
        if (str_starts_with($upper, 'KC-')) {
            return 2500;
        }
        if (str_starts_with($upper, 'TAX-')) {
            return 4000;
        }

        return 5000;
    }

    protected function resolveCategoryCode(BoothFacilityMaster $item): string
    {
        $category = $item->categoryEnum();
        $boothType = (string) $item->booth_type;

        if ($boothType === 'kitchen_car' || $category === BoothFacilityCategory::CorporateBooth) {
            return 'corporate_kc';
        }
        if (in_array($category, [BoothFacilityCategory::SpecialEvent, BoothFacilityCategory::SpecialDirect], true)) {
            return 'special_event';
        }
        if ($category === BoothFacilityCategory::GozaOutdoorCooking) {
            return 'outdoor_cooking';
        }
        if ($category === BoothFacilityCategory::GozaCookedFood) {
            return 'cooked_food';
        }
        if ($category === BoothFacilityCategory::GozaGeneralGoods) {
            return 'general_goods';
        }

        return 'cooked_food';
    }

    /**
     * 施設アイテムの変換（水道設備・スタッフ控室・ごみ集積場は除外、本陣等は動的施設ピンへ変換）
     *
     * @param  Collection<int, SiteMapPlacement>  $allPlacements
     * @param  Collection<int, SiteMapPlacement>  $placementsByMasterId
     * @param  array<string, SiteMapPlacement>  $placementByText
     * @return array<string, mixed>|null
     */
    protected function buildFacilityEntry(
        BoothFacilityMaster $item,
        Collection $allPlacements,
        Collection $placementsByMasterId,
        array $placementByText,
    ): ?array {
        $category = $item->categoryEnum();

        // 水道設備・スタッフ控室・ごみ集積場は来場者向けマップに表示しない
        if (
            $category === null
            || in_array($category, [
                BoothFacilityCategory::WaterSupply,
                BoothFacilityCategory::StaffRoom,
                BoothFacilityCategory::GarbageStation,
            ], true)
        ) {
            return null;
        }

        $kind = match ($category) {
            BoothFacilityCategory::Headquarters => VisitorFacilityKind::Headquarters,
            BoothFacilityCategory::ToiletFree => VisitorFacilityKind::Toilet,
            BoothFacilityCategory::ToiletPaid => VisitorFacilityKind::ToiletPaid,
            BoothFacilityCategory::NursingRoom => VisitorFacilityKind::Nursing,
            BoothFacilityCategory::FirstAid => VisitorFacilityKind::FirstAid,
            default => null,
        };

        if ($kind === null) {
            return null;
        }

        $placement = $placementsByMasterId->get($item->id);
        if ($placement === null && $kind === VisitorFacilityKind::Headquarters) {
            $placement = $allPlacements->first(static fn (SiteMapPlacement $p): bool => str_contains($p->presenter()->displayText(), '本陣'))
                ?? ($placementByText['本陣詰所'] ?? null);
        } elseif ($placement === null && $kind === VisitorFacilityKind::FirstAid) {
            $placement = $allPlacements->first(static fn (SiteMapPlacement $p): bool => str_contains($p->presenter()->displayText(), '救護所'));
        }

        $mapped = $this->coordinateMapper->map($placement, $item);

        return [
            'booth_facility_master_id' => $item->id,
            'site_map_placement_id' => $placement?->id,
            'facility_kind' => $kind,
            'label' => $item->name ?: $kind->label(),
            'map_section' => $mapped['map_section'],
            'pos_x' => $mapped['x'],
            'pos_y' => $mapped['y'],
            'color_hex' => $kind->defaultColor(),
            'show_in_legend' => true,
        ];
    }
}
