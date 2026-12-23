<?php

namespace App\Repositories\Eloquent;

use App\Models\FestivalEdition;
use App\Models\LogisticsOperation;
use App\Models\Timetable;
use App\Repositories\Contracts\LogisticsOperationRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Override;

class LogisticsOperationRepository implements LogisticsOperationRepositoryInterface
{
    #[Override]
    public function getForEdition(FestivalEdition $edition): Collection
    {
        return LogisticsOperation::query()
            ->forEdition($edition)
            ->with([
                'items.equipment',
                'fromLocationModel.schedules',
                'toLocationModel.schedules',
                'section',
                'witnessStaff',
            ])
            ->ordered()
            ->get();
    }

    #[Override]
    public function getForEditionAndDate(int $editionId, string $targetDate): Collection
    {
        return LogisticsOperation::query()
            ->where('festival_edition_id', $editionId)
            ->whereDate('target_date', $targetDate)
            ->with(['items.equipment', 'section'])
            ->ordered()
            ->get();
    }

    #[Override]
    public function findBySourceKey(FestivalEdition $edition, string $sourceKey): ?LogisticsOperation
    {
        return LogisticsOperation::query()
            ->forEdition($edition)
            ->where('source_key', $sourceKey)
            ->with('items')
            ->first();
    }

    #[Override]
    public function create(array $attributes): LogisticsOperation
    {
        return LogisticsOperation::create($attributes);
    }

    #[Override]
    public function update(LogisticsOperation $operation, array $attributes): bool
    {
        return $operation->update($attributes);
    }

    #[Override]
    public function delete(LogisticsOperation $operation): bool
    {
        return (bool) $operation->delete();
    }

    #[Override]
    public function clearForEdition(FestivalEdition $edition): int
    {
        $query = LogisticsOperation::query()->forEdition($edition);
        $count = $query->count();
        $query->delete();

        return $count;
    }

    #[Override]
    public function getOperationsForLocations(array $locationIds, string $direction, ?Timetable $timetable = null): Collection
    {
        if ($locationIds === []) {
            return new Collection;
        }

        $column = $direction === 'from' ? 'from_location_id' : 'to_location_id';

        return LogisticsOperation::with(['items.equipment'])
            ->whereIn($column, $locationIds)
            ->when($timetable !== null && $timetable->festival_edition_id !== null, fn ($q) => $q->where('festival_edition_id', $timetable->festival_edition_id))
            ->orderBy('target_date', 'asc')
            ->orderBy('start_time', 'asc')
            ->get();
    }

    #[Override]
    public function countStatusesForEdition(FestivalEdition $edition): array
    {
        $counts = LogisticsOperation::query()
            ->forEdition($edition)
            ->selectRaw('status, COUNT(*) as aggregate_count')
            ->groupBy('status')
            ->pluck('aggregate_count', 'status');

        return [
            'planned' => (int) ($counts['planned'] ?? 0),
            'in_progress' => (int) ($counts['in_progress'] ?? 0),
            'completed' => (int) ($counts['completed'] ?? 0),
            'cancelled' => (int) ($counts['cancelled'] ?? 0),
        ];
    }
}
