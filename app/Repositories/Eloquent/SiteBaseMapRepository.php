<?php

namespace App\Repositories\Eloquent;

use App\Models\SiteBaseMap;
use App\Models\Timetable;
use App\Repositories\Contracts\SiteBaseMapRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Override;

class SiteBaseMapRepository implements SiteBaseMapRepositoryInterface
{
    #[Override]
    public function getAllWithCounts(): Collection
    {
        return SiteBaseMap::query()
            ->withCount(['timetables', 'placements'])
            ->orderByDesc('is_default')
            ->orderByDesc('is_active')
            ->orderBy('id')
            ->get();
    }

    #[Override]
    public function getActiveOrdered(): Collection
    {
        return SiteBaseMap::query()
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->get();
    }

    #[Override]
    public function findById(int $id): ?SiteBaseMap
    {
        return SiteBaseMap::find($id);
    }

    #[Override]
    public function getOrCreateDefault(): SiteBaseMap
    {
        $siteBaseMap = SiteBaseMap::query()
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->first();

        if (! $siteBaseMap) {
            $siteBaseMap = SiteBaseMap::create([
                'name' => '保土ヶ谷宿場まつり 平面図 1/400 A3',
                'cad_version' => '260927',
                'paper_size' => 'A3',
                'scale_ratio' => 7.0866,
                'width_meters' => 118.80,
                'height_meters' => 168.00,
                'svg_path' => 'maps/shopping_street_base_map_260813.svg',
                'pdf_path' => 'maps/shopping_street_base_map_260813.pdf',
                'viewbox' => '0 0 842 1191',
                'is_default' => true,
                'is_active' => true,
            ]);
        }

        return $siteBaseMap;
    }

    #[Override]
    public function resolveForTimetable(Timetable $timetable): SiteBaseMap
    {
        if ($timetable->site_base_map_id !== null) {
            $assigned = $timetable->siteBaseMap()->first();
            if ($assigned !== null) {
                return $assigned;
            }
        }

        return $this->getOrCreateDefault();
    }

    #[Override]
    public function findForTimetableOrFail(Timetable $timetable): SiteBaseMap
    {
        if ($timetable->site_base_map_id !== null) {
            $assigned = $timetable->siteBaseMap()->first();
            if ($assigned !== null) {
                return $assigned;
            }
        }

        return SiteBaseMap::query()
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->firstOrFail();
    }

    #[Override]
    public function create(array $data): SiteBaseMap
    {
        return SiteBaseMap::create($data);
    }

    #[Override]
    public function update(SiteBaseMap $siteBaseMap, array $data): SiteBaseMap
    {
        $siteBaseMap->update($data);

        return $siteBaseMap->fresh();
    }

    #[Override]
    public function delete(SiteBaseMap $siteBaseMap): bool
    {
        return (bool) $siteBaseMap->delete();
    }

    #[Override]
    public function clearDefaultFlagExcept(?int $exceptId = null): void
    {
        SiteBaseMap::query()
            ->when($exceptId !== null, fn ($q) => $q->where('id', '!=', $exceptId))
            ->where('is_default', true)
            ->update(['is_default' => false]);
    }

    #[Override]
    public function countTimetablesUsing(SiteBaseMap $siteBaseMap): int
    {
        return $siteBaseMap->timetables()->count();
    }

    #[Override]
    public function hasDefault(): bool
    {
        return SiteBaseMap::where('is_default', true)->exists();
    }

    #[Override]
    public function findFallbackActive(int $excludeId): ?SiteBaseMap
    {
        return SiteBaseMap::query()
            ->where('id', '!=', $excludeId)
            ->where('is_active', true)
            ->orderBy('id')
            ->first();
    }

    #[Override]
    public function isAssetPathUsed(string $relativePath): bool
    {
        return SiteBaseMap::query()
            ->where('svg_path', $relativePath)
            ->orWhere('pdf_path', $relativePath)
            ->exists();
    }
}
