<?php

namespace App\Services\VisitorMap;

use App\Enums\BoothFacilityCategory;
use App\Enums\SiteMapType;
use App\Enums\VisitorMap\VisitorFacilityKind;
use App\Models\BoothFacilityMaster;
use App\Models\SiteMapPlacement;
use App\Models\VisitorMap;
use App\Models\VisitorMapCategory;
use App\Repositories\Contracts\BoothFacilityMasterRepositoryInterface;
use App\Repositories\Contracts\FestivalEditionRepositoryInterface;
use App\Repositories\Contracts\SiteMapPlacementRepositoryInterface;
use App\Repositories\Contracts\SiteMapRepositoryInterface;
use Illuminate\Support\Collection;

class VisitorMapSourceExtractor
{
    public function __construct(
        protected SiteMapToVisitorCoordinateMapper $coordinateMapper,
        protected VisitorMapPinLayoutResolver $layoutResolver,
        protected BoothFacilityMasterRepositoryInterface $masterRepository,
        protected SiteMapRepositoryInterface $siteMapRepository,
        protected SiteMapPlacementRepositoryInterface $placementRepository,
        protected FestivalEditionRepositoryInterface $editionRepository,
    ) {}

    /**
     * 開催年次から来場者マップ掲載対象のスポット（隣接コマ統合・飛び地分離）・施設（水道・控室除外）を抽出
     *
     * @param  Collection<string, VisitorMapCategory>  $categories
     * @return array{spots: list<array<string, mixed>>, facilities: list<array<string, mixed>>}
     */
    public function extractExpectedEntries(VisitorMap $visitorMap, Collection $categories): array
    {
        $editionId = (int) $visitorMap->festival_edition_id;
        $edition = $visitorMap->festivalEdition ?? $this->editionRepository->findByIdOrFail($editionId);
        $items = $this->masterRepository->getForFestivalEdition($editionId);
        $boothSiteMaps = $this->siteMapRepository->getForEditionAndType($edition, SiteMapType::BoothFacility);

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

            $displayName = trim((string) ($item->name ?: $item->vendor?->name ?? ''));
            if ($displayName === '') {
                continue;
            }

            $boothItems[] = $item;
        }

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

            return $n >= 31 ? (1000 + (51 - $n)) : (3000 + (30 - $n));
        }
        if (preg_match('/^B(\d+)/', $upper, $m) === 1) {
            $n = (int) $m[1];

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
        $label = in_array($kind, [VisitorFacilityKind::Toilet, VisitorFacilityKind::ToiletPaid, VisitorFacilityKind::Nursing], true)
            ? $kind->label()
            : ($item->name ?: $kind->label());

        return [
            'booth_facility_master_id' => $item->id,
            'site_map_placement_id' => $placement?->id,
            'facility_kind' => $kind,
            'label' => $label,
            'map_section' => $mapped['map_section'],
            'pos_x' => $mapped['x'],
            'pos_y' => $mapped['y'],
            'color_hex' => $kind->defaultColor(),
            'show_in_legend' => true,
        ];
    }
}
