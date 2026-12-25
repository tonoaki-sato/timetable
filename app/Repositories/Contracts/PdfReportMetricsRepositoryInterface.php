<?php

namespace App\Repositories\Contracts;

use App\Models\FestivalEdition;
use App\Models\SiteMap;
use App\Models\Timetable;
use App\Models\VisitorMap;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;

interface PdfReportMetricsRepositoryInterface
{
    /**
     * @return EloquentCollection<int, Timetable>
     */
    public function getTimetablesForEdition(int $festivalEditionId): EloquentCollection;

    /**
     * @return EloquentCollection<int, SiteMap>
     */
    public function getSiteMapsForEdition(int $festivalEditionId): EloquentCollection;

    /**
     * @return EloquentCollection<int, VisitorMap>
     */
    public function getVisitorMapsForEdition(int $festivalEditionId): EloquentCollection;

    /**
     * @return array{
     *     schedule_count: int,
     *     organization_count: int,
     *     active_staff_count: int,
     *     edition_staff_count: int,
     *     edition_section_count: int,
     *     equipment_requirement_count: int,
     *     rental_line_count: int,
     *     goza_total_count: int,
     *     goza_approved_count: int
     * }
     */
    public function getEditionCounts(FestivalEdition $edition): array;
}
