<?php

namespace App\Repositories\Eloquent;

use App\Enums\SectionStaffRole;
use App\Enums\StaffAttribute;
use App\Models\Staff;
use App\Repositories\Contracts\StaffRepositoryInterface;
use App\Support\StaffNameNormalizer;
use App\Support\TableQueryOptions;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Override;

class StaffRepository implements StaffRepositoryInterface
{
    #[Override]
    public function findById(int $id): ?Staff
    {
        return Staff::find($id);
    }

    #[Override]
    public function findOrFail(int $id): Staff
    {
        return Staff::findOrFail($id);
    }

    #[Override]
    public function findByIds(array $ids): Collection
    {
        if (empty($ids)) {
            return new Collection;
        }

        return Staff::whereIn('id', $ids)->get();
    }

    #[Override]
    public function getAllSorted(?string $sort = null, ?string $direction = null): Collection
    {
        $resolved = TableQueryOptions::resolveSort(
            $sort,
            $direction,
            ['name', 'kana', 'affiliation', 'staff_attribute'],
            'name',
            'asc',
        );

        return Staff::query()
            ->orderBy($resolved['sort'], $resolved['direction'])
            ->orderBy('id', 'asc')
            ->get();
    }

    #[Override]
    public function getFiltered(
        ?string $search = null,
        ?bool $status = null,
        ?string $staffAttribute = null,
        ?string $sort = null,
        ?string $direction = null,
        ?int $festivalEditionId = null,
    ): Collection {
        $query = Staff::query();

        if ($search) {
            $query->search($search);
        }

        if ($status !== null) {
            $query->where('is_active', $status);
        }

        $this->applyAttributeFilter($query, $staffAttribute);

        if ($festivalEditionId !== null) {
            $query->whereHas('editionSections', static function (Builder $q) use ($festivalEditionId): void {
                $q->where('festival_edition_id', $festivalEditionId);
            });
        }

        if ($sort !== null) {
            $resolved = TableQueryOptions::resolveSort(
                $sort,
                $direction,
                ['name', 'kana', 'affiliation', 'staff_attribute'],
                'name',
                'asc',
            );

            return $query->orderBy($resolved['sort'], $resolved['direction'])
                ->orderBy('id', 'asc')
                ->get();
        }

        return $query->orderBy('kana', 'asc')->orderBy('name', 'asc')->get();
    }

    /**
     * スタッフ属性の絞り込み条件をクエリへ適用
     */
    private function applyAttributeFilter(Builder $query, ?string $staffAttribute): void
    {
        if ($staffAttribute === StaffAttribute::FILTER_EXECUTIVE_GROUP) {
            $query->whereIn('staff_attribute', StaffAttribute::executiveGroupValues());

            return;
        }

        if ($staffAttribute !== null && in_array($staffAttribute, StaffAttribute::values(), true)) {
            $query->where('staff_attribute', $staffAttribute);
        }
    }

    #[Override]
    public function getActiveStaffList(): Collection
    {
        return Staff::active()->orderBy('kana', 'asc')->orderBy('name', 'asc')->get();
    }

    #[Override]
    public function getActiveOrderedByAffiliation(): Collection
    {
        return Staff::active()->orderBy('affiliation', 'asc')->orderBy('name', 'asc')->get();
    }

    #[Override]
    public function getActiveByIds(?array $ids = null, ?int $festivalEditionId = null): Collection
    {
        $query = Staff::query()->where('is_active', true);

        if (! empty($ids)) {
            $query->whereIn('id', $ids);
        }

        if ($festivalEditionId !== null) {
            $query->whereHas('editionSections', static function (Builder $q) use ($festivalEditionId): void {
                $q->where('festival_edition_id', $festivalEditionId);
            });
        }

        return $query->orderBy('kana', 'asc')->get();
    }

    #[Override]
    public function getTotalCount(): int
    {
        return Staff::count();
    }

    #[Override]
    public function getActiveCount(): int
    {
        return Staff::where('is_active', true)->count();
    }

    #[Override]
    public function getActiveLeaderCount(): int
    {
        return Staff::where('is_active', true)
            ->whereHas('editionSectionAssignments', static fn (Builder $query): Builder => $query->where('role', SectionStaffRole::Leader->value))
            ->distinct()
            ->count('id');
    }

    #[Override]
    public function create(array $attributes): Staff
    {
        return Staff::create($attributes);
    }

    #[Override]
    public function update(Staff $staff, array $attributes): bool
    {
        return $staff->update($attributes);
    }

    #[Override]
    public function delete(Staff $staff): bool
    {
        return (bool) $staff->delete();
    }

    #[Override]
    public function searchQuick(string $keyword, int $limit = 5): Collection
    {
        return Staff::query()
            ->search($keyword)
            ->orderByDesc('is_active')
            ->orderBy('kana', 'asc')
            ->orderBy('name', 'asc')
            ->limit($limit)
            ->get();
    }

    #[Override]
    public function findByAccessToken(string $token): ?Staff
    {
        return Staff::where('access_token', $token)
            ->where('is_active', true)
            ->first();
    }

    #[Override]
    public function hasPotentialDuplicate(string $name, ?string $kana = null): bool
    {
        $nameKey = StaffNameNormalizer::comparisonKey($name);
        $kanaKey = StaffNameNormalizer::comparisonKey($kana);

        if ($nameKey === '' && $kanaKey === '') {
            return false;
        }

        $staffList = Staff::query()->get(['id', 'name', 'kana']);

        foreach ($staffList as $staff) {
            if ($nameKey !== '' && StaffNameNormalizer::comparisonKey($staff->name) === $nameKey) {
                return true;
            }

            if ($kanaKey !== '' && StaffNameNormalizer::comparisonKey($staff->kana) === $kanaKey) {
                return true;
            }
        }

        return false;
    }

    #[Override]
    public function chunkAllOrderedById(int $chunkSize, callable $callback): bool
    {
        return Staff::orderBy('id')->chunk($chunkSize, $callback);
    }

    #[Override]
    public function loadShiftRelationsAndGetLedEditionSections(Staff $staff): Collection
    {
        $sectionRelations = [
            'festivalEdition',
            'section.parentSection',
            'section.childSections',
            'staffAssignments.staff',
        ];

        $today = Carbon::now()->toDateString();

        $staff->load([
            'editionSectionAssignments' => function ($query) use ($sectionRelations, $today): void {
                $query->whereHas('editionSection.festivalEdition.timetables', function ($tq) use ($today): void {
                    $tq->whereDate('target_date', '>=', $today);
                })
                    ->with([
                        'editionSection' => static function ($elQuery) use ($sectionRelations): void {
                            $elQuery->with($sectionRelations);
                        },
                    ]);
            },
            'dayCheckins' => function ($query) use ($today): void {
                $query->whereDate('target_date', '>=', $today);
            },
            'sectionDispatches' => function ($query) use ($today): void {
                $query->whereDate('target_date', '>=', $today)
                    ->active()
                    ->with([
                        'festivalEdition',
                        'sourceSection',
                        'targetSection.parentSection',
                    ]);
            },
        ]);

        return $staff->editionSectionAssignments
            ->filter(static fn ($assignment): bool => $assignment->isLeader() && $assignment->editionSection !== null)
            ->map(static fn ($assignment) => $assignment->editionSection)
            ->unique('id')
            ->sortBy(static fn ($el): array => [$el->display_order, (int) $el->section_id])
            ->values();
    }

    #[Override]
    public function getActiveStaffMinimal(): Collection
    {
        return Staff::active()
            ->orderBy('kana')
            ->orderBy('name')
            ->get(['id', 'name', 'kana', 'staff_attribute']);
    }

    #[Override]
    public function getForTokenRotation(bool $onlyActive = false, ?array $staffIds = null): Collection
    {
        $query = Staff::query();

        if ($onlyActive) {
            $query->where('is_active', true);
        }

        if ($staffIds !== null && $staffIds !== []) {
            $query->whereIn('id', $staffIds);
        }

        return $query->orderBy('id')->get();
    }

    #[Override]
    public function existsByAccessToken(string $token): bool
    {
        return Staff::query()->where('access_token', $token)->exists();
    }
}
