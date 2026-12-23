<?php

namespace App\Repositories\Eloquent;

use App\Models\SiteBaseMap;
use App\Repositories\Contracts\SiteBaseMapRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Override;

class SiteBaseMapRepository implements SiteBaseMapRepositoryInterface
{
    #[Override]
    public function getAllWithCounts(): Collection
    {
        return SiteBaseMap::query()
            ->withCount('siteMaps')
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
    public function countSiteMapsUsing(SiteBaseMap $siteBaseMap): int
    {
        return $siteBaseMap->siteMaps()->count();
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
