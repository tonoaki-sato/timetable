<?php

namespace App\Services\VisitorMap;

use App\DTOs\VisitorMap\VisitorMapSyncDiffDTO;
use App\Enums\VisitorMap\VisitorFacilityKind;
use App\Enums\VisitorMap\VisitorMapSection;
use App\Models\VisitorMap;
use App\Models\VisitorMapCategory;
use App\Models\VisitorMapFacility;
use App\Models\VisitorMapSpot;
use App\Repositories\Contracts\VisitorMapRepositoryInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class VisitorMapSyncService
{
    public function __construct(
        protected VisitorMapRepositoryInterface $repository,
        protected VisitorMapCategorySeeder $categorySeeder,
        protected VisitorMapSourceExtractor $sourceExtractor,
        protected VisitorMapDiffCalculator $diffCalculator,
    ) {}

    /**
     * 標準5カテゴリが存在することを保証し code => model マップを返す
     *
     * @return Collection<string, VisitorMapCategory>
     */
    public function ensureDefaultCategories(VisitorMap $visitorMap): Collection
    {
        return $this->categorySeeder->ensureDefaultCategories($visitorMap);
    }

    /**
     * 指定開催年次の会場配置・白地図データから初回スポット＆施設を生成
     */
    public function initialPopulateFromEdition(VisitorMap $visitorMap): void
    {
        DB::transaction(function () use ($visitorMap): void {
            $categories = $this->categorySeeder->ensureDefaultCategories($visitorMap);
            $extracted = $this->sourceExtractor->extractExpectedEntries($visitorMap, $categories);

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
        $categories = $this->categorySeeder->ensureDefaultCategories($visitorMap);
        $extracted = $this->sourceExtractor->extractExpectedEntries($visitorMap, $categories);
        $existingSpots = $visitorMap->spots()->get();

        return $this->diffCalculator->calculate($visitorMap, $extracted, $existingSpots);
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
}
