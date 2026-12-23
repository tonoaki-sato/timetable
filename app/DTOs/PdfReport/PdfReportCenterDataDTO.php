<?php

namespace App\DTOs\PdfReport;

use App\Models\EditionPdfSnapshot;
use App\Models\FestivalEdition;
use App\Models\Timetable;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

readonly class PdfReportCenterDataDTO
{
    /**
     * @param  EloquentCollection<int, FestivalEdition>  $editions
     * @param  array<int, PdfReportGroupDTO>  $groups
     * @param  EloquentCollection<int, EditionPdfSnapshot>  $snapshots
     * @param  Collection<int, array{batch_key: string, version_label: string, count: int, created_at_label: string}>  $batches
     * @param  array{total: int, locked: int, latest: ?EditionPdfSnapshot}  $snapshotSummary
     * @param  EloquentCollection<int, Timetable>  $timetables
     */
    public function __construct(
        public FestivalEdition $edition,
        public EloquentCollection $editions,
        public array $groups,
        public EloquentCollection $snapshots,
        public Collection $batches,
        public int $totalReportTypes,
        public int $totalSelectableItems,
        public array $snapshotSummary,
        public EloquentCollection $timetables,
        public string $staffScope,
        public ?string $targetDate,
        public string $activeTab,
        public bool $canCreateSnapshot,
        public bool $canViewSensitive,
        public bool $canLockSnapshot,
        public bool $canDeleteSnapshot,
    ) {}
}
