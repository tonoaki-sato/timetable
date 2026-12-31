<?php

namespace App\Repositories\Eloquent;

use App\Enums\PdfReportKey;
use App\Models\EditionPdfSnapshot;
use App\Repositories\Contracts\EditionPdfSnapshotRepositoryInterface;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Override;

class EditionPdfSnapshotRepository implements EditionPdfSnapshotRepositoryInterface
{
    #[Override]
    public function getForEdition(
        int $festivalEditionId,
        ?string $category = null,
        ?string $batchKey = null,
        ?string $search = null,
    ): EloquentCollection {
        $query = EditionPdfSnapshot::with('creator')
            ->where('festival_edition_id', $festivalEditionId);

        if ($category !== null && $category !== '') {
            $query->where('category', $category);
        }

        if ($batchKey !== null && $batchKey !== '') {
            $query->where('batch_key', $batchKey);
        }

        if ($search !== null && $search !== '') {
            $escaped = addcslashes($search, '%_\\');
            $query->where(static function ($sub) use ($escaped): void {
                $sub->where('report_title', 'like', "%{$escaped}%")
                    ->orWhere('version_label', 'like', "%{$escaped}%")
                    ->orWhere('target_label', 'like', "%{$escaped}%")
                    ->orWhere('notes', 'like', "%{$escaped}%");
            });
        }

        return $query->orderByDesc('created_at')->orderByDesc('id')->get();
    }

    #[Override]
    public function getLatestByReportAndTargetForEdition(int $festivalEditionId): EloquentCollection
    {
        $all = EditionPdfSnapshot::with('creator')
            ->where('festival_edition_id', $festivalEditionId)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $latest = new EloquentCollection;
        $seen = [];

        foreach ($all as $snapshot) {
            $key = EditionPdfSnapshot::lookupKey($snapshot->report_key, $snapshot->target_type, $snapshot->target_id);
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $latest->put($key, $snapshot);
        }

        return $latest;
    }

    #[Override]
    public function countByReportAndTargetForEdition(int $festivalEditionId): array
    {
        $rows = EditionPdfSnapshot::query()
            ->where('festival_edition_id', $festivalEditionId)
            ->selectRaw('report_key, target_type, target_id, COUNT(*) as aggregate_count')
            ->groupBy('report_key', 'target_type', 'target_id')
            ->get();

        $counts = [];
        foreach ($rows as $row) {
            $key = EditionPdfSnapshot::lookupKey(
                (string) $row->report_key,
                $row->target_type !== null ? (string) $row->target_type : null,
                $row->target_id !== null ? (int) $row->target_id : null,
            );
            $counts[$key] = (int) $row->aggregate_count;
        }

        return $counts;
    }

    #[Override]
    public function getDistinctBatchesForEdition(int $festivalEditionId): Collection
    {
        return EditionPdfSnapshot::query()
            ->where('festival_edition_id', $festivalEditionId)
            ->whereNotNull('batch_key')
            ->selectRaw('batch_key, MAX(version_label) as version_label, COUNT(*) as aggregate_count, MAX(created_at) as latest_created_at')
            ->groupBy('batch_key')
            ->orderByDesc('latest_created_at')
            ->get()
            ->map(static fn ($row): array => [
                'batch_key' => (string) $row->batch_key,
                'version_label' => (string) $row->version_label,
                'count' => (int) $row->aggregate_count,
                'created_at_label' => $row->latest_created_at ? date('m/d H:i', strtotime((string) $row->latest_created_at)) : '',
            ])
            ->values();
    }

    #[Override]
    public function getSummaryForEdition(int $festivalEditionId): array
    {
        $base = EditionPdfSnapshot::query()->where('festival_edition_id', $festivalEditionId);
        $total = (clone $base)->count();
        $locked = (clone $base)->where('is_locked', true)->count();
        $latest = (clone $base)->with('creator')->orderByDesc('created_at')->orderByDesc('id')->first();

        return [
            'total' => $total,
            'locked' => $locked,
            'latest' => $latest,
        ];
    }

    #[Override]
    public function getAllStoragePathsForEdition(int $festivalEditionId): array
    {
        return EditionPdfSnapshot::query()
            ->where('festival_edition_id', $festivalEditionId)
            ->get(['storage_disk', 'storage_path'])
            ->map(static fn (EditionPdfSnapshot $snapshot): array => [
                'disk' => (string) $snapshot->storage_disk,
                'path' => (string) $snapshot->storage_path,
            ])
            ->values()
            ->all();
    }

    #[Override]
    public function create(array $attributes): EditionPdfSnapshot
    {
        return EditionPdfSnapshot::create($attributes);
    }

    #[Override]
    public function update(EditionPdfSnapshot $snapshot, array $attributes): bool
    {
        return $snapshot->update($attributes);
    }

    #[Override]
    public function delete(EditionPdfSnapshot $snapshot): bool
    {
        return (bool) $snapshot->delete();
    }

    #[Override]
    public function countByReportKey(PdfReportKey $reportKey): int
    {
        return EditionPdfSnapshot::query()
            ->where('report_key', $reportKey->value)
            ->count();
    }
}
