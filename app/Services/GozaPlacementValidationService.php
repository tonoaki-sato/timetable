<?php

namespace App\Services;

use App\Enums\BoothCategory;
use App\Enums\EquipmentCategory;
use App\Enums\Goza\GozaVendorRelationType;
use App\Models\GozaApplication;
use App\Models\GozaApplicationEquipment;
use App\Models\LayoutItem;
use App\Models\SiteMapPlacement;
use App\Models\Timetable;
use App\Models\VendorRelation;
use App\Repositories\Contracts\GozaExtinguisherRepositoryInterface;
use Illuminate\Support\Collection;

class GozaPlacementValidationService
{
    public function __construct(
        protected GozaExtinguisherRepositoryInterface $extinguisherRepository,
    ) {}

    /**
     * ブースコードを「プレフィックス・数値・枝番」に分解
     * 例: A05 -> ['prefix' => 'A', 'number' => 5, 'sub' => null]
     *     B09-2 -> ['prefix' => 'B', 'number' => 9, 'sub' => 2]
     *
     * @return array{prefix: string, number: ?int, sub: ?int}
     */
    public function parseBoothCode(string $code): array
    {
        $normalized = strtoupper(trim($code));
        if (preg_match('/^([A-Z]+)\s*0*(\d+)(?:-(\d+))?$/', $normalized, $matches) === 1) {
            return [
                'prefix' => $matches[1],
                'number' => (int) $matches[2],
                'sub' => isset($matches[3]) ? (int) $matches[3] : null,
            ];
        }

        return [
            'prefix' => $normalized,
            'number' => null,
            'sub' => null,
        ];
    }

    /**
     * 2つのブースコードが同エリア・隣接並びであるか判定
     */
    public function areCodesAdjacent(?int $areaA, string $codeA, ?int $areaB, string $codeB): bool
    {
        if ($areaA !== null && $areaB !== null && $areaA !== $areaB) {
            return false;
        }
        if (($areaA === null) !== ($areaB === null)) {
            return false;
        }

        $parsedA = $this->parseBoothCode($codeA);
        $parsedB = $this->parseBoothCode($codeB);

        if ($parsedA['prefix'] === '' || $parsedA['prefix'] !== $parsedB['prefix']) {
            return false;
        }
        if ($parsedA['number'] === null || $parsedB['number'] === null) {
            return false;
        }

        $diff = abs($parsedA['number'] - $parsedB['number']);
        if ($diff === 1) {
            return true;
        }

        // 例: B09 と B09-2 のように同一番号＋枝番違いが連続する場合
        return $diff === 0 && ($parsedA['sub'] !== $parsedB['sub']);
    }

    /**
     * 2つのブースコード間の番号距離を返す（比較不可の場合は null）
     */
    public function codeNumberDistance(?int $areaA, string $codeA, ?int $areaB, string $codeB): ?int
    {
        if ($areaA !== $areaB) {
            return null;
        }

        $parsedA = $this->parseBoothCode($codeA);
        $parsedB = $this->parseBoothCode($codeB);

        if ($parsedA['prefix'] === '' || $parsedA['prefix'] !== $parsedB['prefix']) {
            return null;
        }
        if ($parsedA['number'] === null || $parsedB['number'] === null) {
            return null;
        }

        return abs($parsedA['number'] - $parsedB['number']);
    }

    /**
     * 指定運行日の配置制約チェックを実行
     *
     * @return array{
     *   avoid_warnings: array<int, array<string, mixed>>,
     *   prefer_adjacent_guides: array<int, array<string, mixed>>,
     *   roadside_guides: array<int, array<string, mixed>>,
     *   screen_warnings: array<int, array<string, mixed>>,
     *   in_store_handwash_items: array<int, LayoutItem>,
     *   summary: array<string, int>
     * }
     */
    public function validateForTimetable(Timetable $timetable): array
    {
        $boothItems = $this->extinguisherRepository->getBoothItemsForTimetable($timetable);

        $placements = SiteMapPlacement::query()
            ->where('timetable_id', $timetable->id)
            ->whereNotNull('layout_item_id')
            ->get(['id', 'layout_item_id', 'pos_x', 'pos_y', 'width', 'height']);

        return $this->validateBoothItems($boothItems, $placements);
    }

    /**
     * 会場系タブバーおよび白地図エディタ向けの配置制約アラート件数サマリーを取得
     *
     * @return array{total: int, avoid_count: int, screen_warning_count: int, prefer_unmet_count: int}
     */
    public function getAlertBadgeSummary(Timetable $timetable): array
    {
        $result = $this->validateForTimetable($timetable);
        $summary = $result['summary'];
        $avoidCount = (int) ($summary['avoid_count'] ?? 0);
        $screenWarningCount = (int) ($summary['screen_warning_count'] ?? 0);
        $preferUnmetCount = (int) ($summary['prefer_unmet_count'] ?? 0);

        return [
            'total' => $avoidCount + $screenWarningCount + $preferUnmetCount,
            'avoid_count' => $avoidCount,
            'screen_warning_count' => $screenWarningCount,
            'prefer_unmet_count' => $preferUnmetCount,
        ];
    }

    /**
     * ブース一覧・白地図配置座標を用いた純粋検証
     *
     * @param  Collection<int, LayoutItem>  $boothItems
     * @param  Collection<int, SiteMapPlacement>  $placements
     * @return array{
     *   avoid_warnings: array<int, array<string, mixed>>,
     *   prefer_adjacent_guides: array<int, array<string, mixed>>,
     *   roadside_guides: array<int, array<string, mixed>>,
     *   screen_warnings: array<int, array<string, mixed>>,
     *   in_store_handwash_items: array<int, LayoutItem>,
     *   summary: array<string, int>
     * }
     */
    public function validateBoothItems(Collection $boothItems, ?Collection $placements = null): array
    {
        $placementsByItemId = ($placements ?? collect())->groupBy('layout_item_id');
        $itemsByVendorId = $boothItems->filter(fn (LayoutItem $item): bool => $item->vendor_id !== null)
            ->groupBy('vendor_id');

        $avoidWarnings = [];
        $preferAdjacentGuides = [];
        $seenAvoidPairs = [];
        $seenPreferPairs = [];

        foreach ($boothItems as $item) {
            $vendor = $item->vendor;
            if (! $vendor) {
                continue;
            }

            $allRelations = $vendor->relations->concat($vendor->inverseRelations);

            /** @var VendorRelation $relation */
            foreach ($allRelations as $relation) {
                $otherVendorId = $relation->vendor_id === $vendor->id
                    ? $relation->related_vendor_id
                    : $relation->vendor_id;

                if (! $otherVendorId || ! $itemsByVendorId->has($otherVendorId)) {
                    continue;
                }

                $minVendor = min($vendor->id, $otherVendorId);
                $maxVendor = max($vendor->id, $otherVendorId);

                /** @var Collection<int, LayoutItem> $otherItems */
                $otherItems = $itemsByVendorId->get($otherVendorId);

                if ($relation->relation_type === GozaVendorRelationType::Avoid->value) {
                    foreach ($otherItems as $otherItem) {
                        $pairKey = min($item->id, $otherItem->id).':'.max($item->id, $otherItem->id);
                        if (isset($seenAvoidPairs[$pairKey])) {
                            continue;
                        }

                        $reason = $this->detectProximityReason($item, $otherItem, $placementsByItemId);
                        if ($reason === null) {
                            continue;
                        }

                        $seenAvoidPairs[$pairKey] = true;
                        $avoidWarnings[] = [
                            'first_item' => $item,
                            'second_item' => $otherItem,
                            'first_name' => $item->presenter()->displayName(),
                            'second_name' => $otherItem->presenter()->displayName(),
                            'proximity_reason' => $reason,
                            'relation_reason' => $relation->reason,
                        ];
                    }
                } elseif ($relation->relation_type === GozaVendorRelationType::PreferAdjacent->value) {
                    $vendorPairKey = $minVendor.':'.$maxVendor;
                    if (isset($seenPreferPairs[$vendorPairKey])) {
                        continue;
                    }
                    $seenPreferPairs[$vendorPairKey] = true;

                    $isSatisfied = false;
                    foreach ($otherItems as $otherItem) {
                        if ($this->areCodesAdjacent($item->layout_area_id, (string) $item->code, $otherItem->layout_area_id, (string) $otherItem->code)) {
                            $isSatisfied = true;
                            break;
                        }
                    }

                    $otherVendorName = $otherItems->first()?->vendor?->name ?? $otherItems->first()?->presenter()->displayName() ?? '';
                    $preferAdjacentGuides[] = [
                        'first_item' => $item,
                        'second_items' => $otherItems,
                        'first_name' => $vendor->name,
                        'second_name' => $otherVendorName,
                        'is_satisfied' => $isSatisfied,
                        'relation_reason' => $relation->reason,
                    ];
                }
            }
        }

        $roadsideGuides = [];
        $screenWarnings = [];
        $inStoreHandwashItems = [];

        foreach ($boothItems as $item) {
            /** @var GozaApplication|null $app */
            $app = $item->gozaApplication;
            $vendor = $item->vendor;

            $isOwnStorefront = (bool) $item->is_own_storefront || (bool) ($app?->is_own_storefront ?? false);
            $isRoadsideVendor = (bool) ($vendor?->is_roadside ?? false);
            $consultationMemo = trim((string) ($app?->consultation_memo ?? ''));

            if ($isOwnStorefront || $isRoadsideVendor || $consultationMemo !== '') {
                $roadsideGuides[] = [
                    'item' => $item,
                    'is_own_storefront' => $isOwnStorefront,
                    'is_roadside' => $isRoadsideVendor,
                    'roadside_landmark' => $vendor?->roadside_landmark,
                    'consultation_memo' => $consultationMemo !== '' ? $consultationMemo : null,
                ];
            }

            if ($this->hasInStoreHandwash($item)) {
                $inStoreHandwashItems[] = $item;
            }

            if ($this->isMissingThreeSideScreen($item)) {
                $screenWarnings[] = [
                    'item' => $item,
                    'application' => $app,
                    'reason' => '屋外調理・三方幕必須区分ですが、三方幕貸出および持参申告が未設定です。',
                ];
            }
        }

        $unmetPreferCount = collect($preferAdjacentGuides)->where('is_satisfied', false)->count();

        return [
            'avoid_warnings' => $avoidWarnings,
            'prefer_adjacent_guides' => $preferAdjacentGuides,
            'roadside_guides' => $roadsideGuides,
            'screen_warnings' => $screenWarnings,
            'in_store_handwash_items' => $inStoreHandwashItems,
            'summary' => [
                'avoid_count' => count($avoidWarnings),
                'prefer_total_count' => count($preferAdjacentGuides),
                'prefer_unmet_count' => $unmetPreferCount,
                'roadside_count' => count($roadsideGuides),
                'screen_warning_count' => count($screenWarnings),
                'in_store_handwash_count' => count($inStoreHandwashItems),
            ],
        ];
    }

    /**
     * 店内手洗い設備対応（20m手洗い円チェック例外対象）か判定
     */
    public function hasInStoreHandwash(LayoutItem $item): bool
    {
        return (bool) $item->has_in_store_handwash
            || (bool) ($item->gozaApplication?->has_in_store_handwash ?? false);
    }

    /**
     * 屋外調理区分または三方幕必須申込において三方幕が不足しているか判定
     */
    public function isMissingThreeSideScreen(LayoutItem $item): bool
    {
        $app = $item->gozaApplication;
        if (! $app) {
            return false;
        }

        if ($app->brings_own_screen) {
            return false;
        }

        $needsScreen = $this->doesBoothItemNeedThreeSideScreen($item, $app);

        if (! $needsScreen) {
            return false;
        }

        return ! $app->equipments->contains(function (GozaApplicationEquipment $eq): bool {
            return (int) $eq->requested_qty > 0
                && $eq->rentalItem?->equipment?->category === EquipmentCategory::GozaScreen->value;
        });
    }

    /**
     * 当該ブースコマが三方幕必須区分（現地屋外調理）に該当するか判定
     */
    protected function doesBoothItemNeedThreeSideScreen(LayoutItem $item, GozaApplication $app): bool
    {
        if ($item->category === BoothCategory::GozaOutdoorCooking->value) {
            return true;
        }

        // 非調理区分（一般物販・調理済食品等）が明示されているコマは、混在申込でも三方幕対象外
        if ($item->category !== null && $item->category !== '') {
            return false;
        }

        return (bool) $app->needs_three_side_screen;
    }

    /**
     * 相性NG 2ブースの近接度判定
     *
     * @param  Collection<int, Collection<int, SiteMapPlacement>>  $placementsByItemId
     */
    protected function detectProximityReason(LayoutItem $first, LayoutItem $second, Collection $placementsByItemId): ?string
    {
        $dist = $this->codeNumberDistance($first->layout_area_id, (string) $first->code, $second->layout_area_id, (string) $second->code);
        if ($dist !== null && $dist <= 3) {
            return $dist <= 1
                ? '同エリアで隣接配置（コード差 '.$dist.'）'
                : '同エリアで近接配置（コード差 '.$dist.'）';
        }

        if ($dist === null && $first->layout_area_id !== null && $first->layout_area_id === $second->layout_area_id) {
            return '同一エリアに同席配置';
        }

        /** @var Collection<int, SiteMapPlacement>|null $firstPlacements */
        $firstPlacements = $placementsByItemId->get($first->id);
        /** @var Collection<int, SiteMapPlacement>|null $secondPlacements */
        $secondPlacements = $placementsByItemId->get($second->id);

        if ($firstPlacements && $secondPlacements) {
            foreach ($firstPlacements as $fp) {
                foreach ($secondPlacements as $sp) {
                    $fx = (float) $fp->pos_x + (float) $fp->width / 2;
                    $fy = (float) $fp->pos_y + (float) $fp->height / 2;
                    $sx = (float) $sp->pos_x + (float) $sp->width / 2;
                    $sy = (float) $sp->pos_y + (float) $sp->height / 2;
                    $ptDist = hypot($fx - $sx, $fy - $sy);
                    if ($ptDist <= 100.0) {
                        return sprintf('白地図上で近接（約 %.1fm）', $ptDist / 7.0866);
                    }
                }
            }
        }

        return null;
    }
}
