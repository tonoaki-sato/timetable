<?php

namespace App\Repositories\Eloquent;

use App\Models\OrganizationUnit;
use App\Repositories\Contracts\OrganizationUnitRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Override;

class OrganizationUnitRepository implements OrganizationUnitRepositoryInterface
{
    /**
     * IDによる組織ユニットの取得
     */
    #[Override]
    public function findById(int $id): ?OrganizationUnit
    {
        return OrganizationUnit::find($id);
    }

    /**
     * 最上位（ルート）組織ユニットを深さ無制限の子孫組織および担当スタッフ込みで取得
     *
     * @return Collection<int, OrganizationUnit>
     */
    #[Override]
    public function getTreeWithStaff(): Collection
    {
        $allUnits = OrganizationUnit::with(['staff', 'parent'])
            ->orderBy('display_order')
            ->orderBy('id')
            ->get();

        $grouped = $allUnits->groupBy(fn (OrganizationUnit $unit) => $unit->parent_id ?? 0);

        foreach ($allUnits as $unit) {
            /** @var Collection<int, OrganizationUnit> $children */
            $children = $grouped->get($unit->id, new Collection);
            $unit->setRelation('children', $children);
        }

        /** @var Collection<int, OrganizationUnit> $roots */
        $roots = $grouped->get(0, new Collection);

        return $roots;
    }

    /**
     * 組織ユニットの作成
     *
     * @param  array<string, mixed>  $attributes
     */
    #[Override]
    public function create(array $attributes): OrganizationUnit
    {
        if (! isset($attributes['display_order'])) {
            $maxOrder = (int) OrganizationUnit::max('display_order');
            $attributes['display_order'] = $maxOrder + 10;
        }

        return OrganizationUnit::create($attributes);
    }

    /**
     * 組織ユニットの更新
     *
     * @param  array<string, mixed>  $attributes
     */
    #[Override]
    public function update(OrganizationUnit $organizationUnit, array $attributes): bool
    {
        return $organizationUnit->update($attributes);
    }

    /**
     * 組織ユニットの削除
     */
    #[Override]
    public function delete(OrganizationUnit $organizationUnit): bool
    {
        return (bool) $organizationUnit->delete();
    }

    /**
     * 組織ユニットの表示順序を一括更新
     *
     * @param  array<int, int>  $orderedIds
     */
    #[Override]
    public function updateDisplayOrders(array $orderedIds): void
    {
        $cleanIds = array_values(array_unique(array_map('intval', $orderedIds)));
        if ($cleanIds === []) {
            return;
        }

        $cases = [];
        $order = 10;
        foreach ($cleanIds as $id) {
            $cases[] = "WHEN {$id} THEN {$order}";
            $order += 10;
        }
        $caseSql = 'CASE id '.implode(' ', $cases).' ELSE display_order END';

        DB::transaction(function () use ($cleanIds, $caseSql): void {
            OrganizationUnit::whereIn('id', $cleanIds)->update([
                'display_order' => DB::raw($caseSql),
            ]);
        });
    }

    /**
     * 組織ユニットの担当スタッフをDnD並び順を保持して同期
     *
     * @param  array<int, int|array{staff_id: int, role?: ?string, display_order?: int}>  $staffAssignments
     */
    #[Override]
    public function syncStaff(OrganizationUnit $organizationUnit, array $staffAssignments): void
    {
        $syncData = [];

        foreach (array_values($staffAssignments) as $index => $item) {
            $staffId = is_array($item) ? (int) ($item['staff_id'] ?? 0) : (int) $item;
            if ($staffId <= 0) {
                continue;
            }

            $role = is_array($item) && isset($item['role']) && $item['role'] !== '' ? (string) $item['role'] : null;
            $displayOrder = is_array($item) && isset($item['display_order'])
                ? (int) $item['display_order']
                : ($index + 1) * 10;

            $syncData[$staffId] = [
                'role' => $role,
                'display_order' => $displayOrder,
            ];
        }

        $organizationUnit->staff()->sync($syncData);
    }
}
