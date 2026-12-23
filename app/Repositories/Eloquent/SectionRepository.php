<?php

namespace App\Repositories\Eloquent;

use App\Models\FestivalEdition;
use App\Models\Section;
use App\Repositories\Contracts\SectionRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Override;

class SectionRepository implements SectionRepositoryInterface
{
    /**
     * 一覧・モーダル表示用の標準リレーション
     *
     * @var array<int|string, mixed>
     */
    private const array DETAIL_RELATIONS = [
        'parentSection',
        'childSections',
        'editionSections.festivalEdition',
    ];

    #[Override]
    public function getAllWithDetails(): Collection
    {
        return Section::query()
            ->with([
                'parentSection',
                'childSections',
                'editionSections.festivalEdition',
                'taskGroups' => function ($query): void {
                    $query->withCount('tasks')->ordered();
                },
            ])
            ->withCount(['childSections', 'editionSections', 'taskGroups', 'tasks'])
            ->ordered()
            ->get();
    }

    #[Override]
    public function getActiveOrdered(): Collection
    {
        return Section::active()->ordered()->get();
    }

    #[Override]
    public function getActiveOrderedWithParent(): Collection
    {
        return Section::active()->with('parentSection')->ordered()->get();
    }

    #[Override]
    public function findByIdsWithParent(array $ids): Collection
    {
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if ($cleanIds === []) {
            return new Collection;
        }

        return Section::query()
            ->with('parentSection')
            ->whereIn('id', $cleanIds)
            ->ordered()
            ->get();
    }

    #[Override]
    public function getParentCandidates(?int $excludeSectionId = null): Collection
    {
        return Section::parentCandidates($excludeSectionId)->get();
    }

    #[Override]
    public function getAvailableForEdition(FestivalEdition $edition): Collection
    {
        return Section::active()
            ->with('parentSection')
            ->whereDoesntHave('editionSections', function ($query) use ($edition): void {
                $query->where('festival_edition_id', $edition->id);
            })
            ->ordered()
            ->get();
    }

    #[Override]
    public function findById(int $id): ?Section
    {
        return Section::find($id);
    }

    #[Override]
    public function findByNameOrCleanName(string $name, string $cleanName): ?Section
    {
        return Section::query()
            ->where(function ($query) use ($name, $cleanName): void {
                $query->where('name', $name)->orWhere('name', $cleanName);
            })
            ->first();
    }

    #[Override]
    public function getMaxDisplayOrder(): int
    {
        return (int) (Section::max('display_order') ?? 0);
    }

    #[Override]
    public function create(array $attributes): Section
    {
        $section = Section::create($attributes);

        return $this->refreshWithDetails($section);
    }

    #[Override]
    public function update(Section $section, array $attributes): Section
    {
        $section->update($attributes);

        return $this->refreshWithDetails($section);
    }

    #[Override]
    public function delete(Section $section): bool
    {
        return (bool) $section->delete();
    }

    #[Override]
    public function countEditionSections(Section $section): int
    {
        return $section->editionSections()->count();
    }

    #[Override]
    public function countChildSections(Section $section): int
    {
        return $section->childSections()->count();
    }

    #[Override]
    public function reorder(array $sectionIds): void
    {
        $cleanIds = array_values(array_unique(array_map('intval', $sectionIds)));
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
            Section::whereIn('id', $cleanIds)->update([
                'display_order' => DB::raw($caseSql),
            ]);
        });
    }

    private function refreshWithDetails(Section $section): Section
    {
        return $section->fresh(array_merge(self::DETAIL_RELATIONS, [
            'taskGroups' => function ($query): void {
                $query->withCount('tasks')->ordered();
            },
        ]))?->loadCount(['childSections', 'editionSections', 'taskGroups', 'tasks']) ?? $section;
    }
}
