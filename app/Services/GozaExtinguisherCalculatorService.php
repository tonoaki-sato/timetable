<?php

namespace App\Services;

use App\Enums\Goza\GozaExtinguisherAllocationType;
use App\Enums\Goza\GozaFireUsageType;
use App\Models\GozaExtinguisherAllocation;
use App\Models\LayoutItem;
use App\Models\Timetable;
use App\Repositories\Contracts\GozaExtinguisherRepositoryInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class GozaExtinguisherCalculatorService
{
    public function __construct(
        protected GozaExtinguisherRepositoryInterface $extinguisherRepository,
        protected GozaPlacementValidationService $validationService,
    ) {}

    /**
     * 指定ブース配置に対して実効火気区分を解決
     */
    public function resolveEffectiveFireUsageType(LayoutItem $item): GozaFireUsageType
    {
        $raw = $item->fire_usage_type ?: $item->gozaApplication?->fire_usage_type;

        return GozaFireUsageType::tryFrom((string) $raw) ?? GozaFireUsageType::None;
    }

    /**
     * 指定ブース配置に対して実効「商店街自店前出店」判定を解決
     */
    public function resolveIsOwnStorefront(LayoutItem $item): bool
    {
        return (bool) $item->is_own_storefront
            || (bool) ($item->gozaApplication?->is_own_storefront ?? false);
    }

    /**
     * ブースが消火器配布算定の対象か判定（ルール1・ルール2）
     */
    public function isEligibleForExtinguisher(LayoutItem $item): bool
    {
        if ($this->resolveEffectiveFireUsageType($item) !== GozaFireUsageType::Fire) {
            return false;
        }

        if ($this->resolveIsOwnStorefront($item)) {
            return false;
        }

        return true;
    }

    /**
     * 4ルールに基づき消火器配置計画を計算する（DB非依存の純粋アルゴリズム）
     *
     * ルール1: 火気なし・電気調理機器のみ（かき氷等）→ 除外
     * ルール2: 商店街自店前（自店舗の消火器を使用）→ 除外
     * ルール3: 対象ブースで隣接対象なし → 単独配置（1本）
     * ルール4: 同エリア・隣接列に対象ブースが並ぶ場合 → 先頭から2店舗で1本共用（端数は単独）
     *
     * @param  Collection<int, LayoutItem>  $boothItems
     * @return array{
     *   allocations: array<int, array{extinguisher_code: string, allocation_type: string, layout_item_ids: array<int, int>, items: array<int, LayoutItem>, notes: ?string}>,
     *   excluded: array<int, array{item: LayoutItem, reason: string, reason_code: string}>
     * }
     */
    public function calculatePlan(Collection $boothItems): array
    {
        $eligible = collect();
        $excluded = [];

        foreach ($boothItems as $item) {
            $fireType = $this->resolveEffectiveFireUsageType($item);
            if ($fireType === GozaFireUsageType::None) {
                $excluded[] = [
                    'item' => $item,
                    'reason' => 'ルール1: 火気使用なし',
                    'reason_code' => 'no_fire',
                ];

                continue;
            }

            if ($fireType === GozaFireUsageType::ElectricityOnly) {
                $excluded[] = [
                    'item' => $item,
                    'reason' => 'ルール1: 電気調理機器のみ（かき氷等・対象外）',
                    'reason_code' => 'electricity_only',
                ];

                continue;
            }

            if ($this->resolveIsOwnStorefront($item)) {
                $excluded[] = [
                    'item' => $item,
                    'reason' => 'ルール2: 商店街自店前（自店消火器を使用）',
                    'reason_code' => 'own_storefront',
                ];

                continue;
            }

            $eligible->push($item);
        }

        $groupedByArea = $eligible->groupBy(fn (LayoutItem $item): string => (string) ($item->layout_area_id ?? 'unassigned'));
        $rawGroups = [];

        foreach ($groupedByArea as $areaItems) {
            $sorted = $this->sortItemsByBoothCode($areaItems);
            $count = $sorted->count();
            $idx = 0;

            while ($idx < $count) {
                /** @var LayoutItem $current */
                $current = $sorted[$idx];
                /** @var LayoutItem|null $next */
                $next = $sorted[$idx + 1] ?? null;

                if ($next !== null && $this->validationService->areCodesAdjacent(
                    $current->layout_area_id,
                    (string) $current->code,
                    $next->layout_area_id,
                    (string) $next->code
                )) {
                    $rawGroups[] = [
                        'allocation_type' => GozaExtinguisherAllocationType::SharedPair->value,
                        'items' => [$current, $next],
                    ];
                    $idx += 2;
                } else {
                    $rawGroups[] = [
                        'allocation_type' => GozaExtinguisherAllocationType::Single->value,
                        'items' => [$current],
                    ];
                    $idx += 1;
                }
            }
        }

        usort($rawGroups, function (array $a, array $b): int {
            return $this->compareBoothCodes((string) $a['items'][0]->code, (string) $b['items'][0]->code);
        });

        $allocations = [];
        foreach ($rawGroups as $index => $group) {
            $allocations[] = [
                'extinguisher_code' => sprintf('EX-%02d', $index + 1),
                'allocation_type' => $group['allocation_type'],
                'layout_item_ids' => array_map(static fn (LayoutItem $item): int => $item->id, $group['items']),
                'items' => $group['items'],
                'notes' => null,
            ];
        }

        return [
            'allocations' => $allocations,
            'excluded' => $excluded,
        ];
    }

    /**
     * 指定運行日の消火器配布計画を自動再算定し DB へ保存
     *
     * @return array{allocations: Collection<int, GozaExtinguisherAllocation>, excluded: array<int, array<string, mixed>>}
     */
    public function recalculateForTimetable(Timetable $timetable): array
    {
        $boothItems = $this->extinguisherRepository->getBoothItemsForTimetable($timetable);
        $plan = $this->calculatePlan($boothItems);
        $allocations = $this->extinguisherRepository->replaceAllocationsForTimetable($timetable, $plan['allocations']);

        return [
            'allocations' => $allocations,
            'excluded' => $plan['excluded'],
        ];
    }

    /**
     * 画面表示用の一式データを取得
     *
     * @return array{
     *   allocations: Collection<int, GozaExtinguisherAllocation>,
     *   eligible_items: Collection<int, LayoutItem>,
     *   excluded_items: array<int, array{item: LayoutItem, reason: string, reason_code: string}>,
     *   summary: array{total_extinguishers: int, single_count: int, shared_pair_count: int, target_booth_count: int, excluded_count: int},
     *   validation: array<string, mixed>
     * }
     */
    public function getScreenData(Timetable $timetable): array
    {
        $boothItems = $this->extinguisherRepository->getBoothItemsForTimetable($timetable);
        $allocations = $this->extinguisherRepository->getForTimetable($timetable);
        $plan = $this->calculatePlan($boothItems);

        $eligibleItems = $boothItems->filter(fn (LayoutItem $item): bool => $this->isEligibleForExtinguisher($item))->values();
        $singleCount = $allocations->where('allocation_type', GozaExtinguisherAllocationType::Single->value)->count();
        $sharedCount = $allocations->where('allocation_type', GozaExtinguisherAllocationType::SharedPair->value)->count();

        return [
            'allocations' => $allocations,
            'eligible_items' => $eligibleItems,
            'excluded_items' => $plan['excluded'],
            'summary' => [
                'total_extinguishers' => $allocations->count(),
                'single_count' => $singleCount,
                'shared_pair_count' => $sharedCount,
                'target_booth_count' => $eligibleItems->count(),
                'excluded_count' => count($plan['excluded']),
            ],
            'validation' => $this->validationService->validateForTimetable($timetable),
        ];
    }

    /**
     * 2つの火気使用対象ブースを手動で「隣接共用（2店舗で1本）」へ統合する
     */
    public function pairItems(Timetable $timetable, int $firstItemId, int $secondItemId, ?string $notes = null): GozaExtinguisherAllocation
    {
        if ($firstItemId === $secondItemId) {
            throw new InvalidArgumentException('異なる2つのブースを選択してください。');
        }

        $boothItems = $this->extinguisherRepository->getBoothItemsForTimetable($timetable)->keyBy('id');
        /** @var LayoutItem|null $firstItem */
        $firstItem = $boothItems->get($firstItemId);
        /** @var LayoutItem|null $secondItem */
        $secondItem = $boothItems->get($secondItemId);

        if (! $firstItem || ! $secondItem) {
            throw new InvalidArgumentException('選択されたブースはこの運行日に存在しません。');
        }

        if (! $this->isEligibleForExtinguisher($firstItem) || ! $this->isEligibleForExtinguisher($secondItem)) {
            throw new InvalidArgumentException('消火器配布対象外のブース（火気なし・電気のみ・自店前）は共用ペアに設定できません。');
        }

        return DB::transaction(function () use ($timetable, $firstItem, $secondItem, $notes): GozaExtinguisherAllocation {
            $oldAllocationIds = array_values(array_unique(array_filter([
                $firstItem->extinguisher_allocation_id,
                $secondItem->extinguisher_allocation_id,
            ])));

            $allocation = $this->extinguisherRepository->createAllocationWithItems(
                $timetable,
                'TMP-PAIR-'.uniqid(),
                GozaExtinguisherAllocationType::SharedPair->value,
                [$firstItem->id, $secondItem->id],
                $notes
            );

            // 旧割当の残存ブース数に応じて更新・削除
            foreach ($oldAllocationIds as $oldId) {
                $old = GozaExtinguisherAllocation::with('layoutItems')->find($oldId);
                if (! $old) {
                    continue;
                }
                if ($old->layoutItems->isEmpty()) {
                    $old->delete();
                } elseif ($old->layoutItems->count() === 1) {
                    $old->update(['allocation_type' => GozaExtinguisherAllocationType::Single->value]);
                }
            }

            $this->extinguisherRepository->renumberForTimetable($timetable);

            return $allocation->fresh(['layoutItems.area', 'layoutItems.vendor']);
        });
    }

    /**
     * 共用消火器割当を単独配置（各ブース1本）へ分割する
     */
    public function splitAllocation(Timetable $timetable, GozaExtinguisherAllocation $allocation): void
    {
        if ($allocation->timetable_id !== $timetable->id) {
            throw new InvalidArgumentException('指定された運行日に属さない消火器割当です。');
        }

        $items = $allocation->layoutItems()->orderBy('code')->get();
        if ($items->count() <= 1) {
            if ($allocation->allocation_type !== GozaExtinguisherAllocationType::Single->value) {
                $this->extinguisherRepository->updateAllocation($allocation, [
                    'allocation_type' => GozaExtinguisherAllocationType::Single->value,
                ]);
            }

            return;
        }

        DB::transaction(function () use ($timetable, $allocation, $items): void {
            $first = $items->first();
            $remaining = $items->slice(1);

            $this->extinguisherRepository->updateAllocation($allocation, [
                'allocation_type' => GozaExtinguisherAllocationType::Single->value,
            ]);

            foreach ($remaining as $index => $item) {
                $this->extinguisherRepository->createAllocationWithItems(
                    $timetable,
                    'TMP-SPLIT-'.$item->id.'-'.$index,
                    GozaExtinguisherAllocationType::Single->value,
                    [$item->id],
                    $allocation->notes
                );
            }

            $first->refresh();
            $this->extinguisherRepository->renumberForTimetable($timetable);
        });
    }

    /**
     * 消火器割当の配置場所メモを更新
     */
    public function updateNotes(GozaExtinguisherAllocation $allocation, ?string $notes): GozaExtinguisherAllocation
    {
        return $this->extinguisherRepository->updateAllocation($allocation, [
            'notes' => $notes !== null && trim($notes) !== '' ? trim($notes) : null,
        ]);
    }

    /**
     * @param  Collection<int, LayoutItem>  $items
     * @return Collection<int, LayoutItem>
     */
    protected function sortItemsByBoothCode(Collection $items): Collection
    {
        return $items->sort(function (LayoutItem $a, LayoutItem $b): int {
            $cmp = $this->compareBoothCodes((string) $a->code, (string) $b->code);

            return $cmp !== 0 ? $cmp : ($a->id <=> $b->id);
        })->values();
    }

    protected function compareBoothCodes(string $codeA, string $codeB): int
    {
        $parsedA = $this->validationService->parseBoothCode($codeA);
        $parsedB = $this->validationService->parseBoothCode($codeB);

        $prefixCmp = strcmp($parsedA['prefix'], $parsedB['prefix']);
        if ($prefixCmp !== 0) {
            return $prefixCmp;
        }

        if ($parsedA['number'] !== null && $parsedB['number'] !== null) {
            $numCmp = $parsedA['number'] <=> $parsedB['number'];
            if ($numCmp !== 0) {
                return $numCmp;
            }

            return ($parsedA['sub'] ?? 0) <=> ($parsedB['sub'] ?? 0);
        }

        return strcmp($codeA, $codeB);
    }
}
