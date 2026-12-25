<?php

namespace App\Repositories\Eloquent;

use App\Enums\Goza\GozaApplicationStatus;
use App\Models\EditionSection;
use App\Models\FestivalEdition;
use App\Models\FestivalEditionEquipment;
use App\Models\GozaApplication;
use App\Models\OrganizationUnit;
use App\Models\RentalOrder;
use App\Models\RentalOrderLine;
use App\Models\Schedule;
use App\Models\SiteMap;
use App\Models\Staff;
use App\Models\Timetable;
use App\Models\VisitorMap;
use App\Repositories\Contracts\PdfReportMetricsRepositoryInterface;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Override;

class PdfReportMetricsRepository implements PdfReportMetricsRepositoryInterface
{
    #[Override]
    public function getTimetablesForEdition(int $festivalEditionId): EloquentCollection
    {
        return Timetable::where('festival_edition_id', $festivalEditionId)
            ->orderBy('target_date')
            ->orderBy('id')
            ->get();
    }

    #[Override]
    public function getSiteMapsForEdition(int $festivalEditionId): EloquentCollection
    {
        return SiteMap::with('siteBaseMap')
            ->where('festival_edition_id', $festivalEditionId)
            ->orderBy('map_type')
            ->orderBy('id')
            ->get();
    }

    #[Override]
    public function getVisitorMapsForEdition(int $festivalEditionId): EloquentCollection
    {
        return VisitorMap::where('festival_edition_id', $festivalEditionId)
            ->orderBy('id')
            ->get();
    }

    #[Override]
    public function getEditionCounts(FestivalEdition $edition): array
    {
        $editionYearStart = sprintf('%04d-01-01', (int) $edition->year);
        $editionYearEnd = sprintf('%04d-12-31', (int) $edition->year);

        $rentalOrder = RentalOrder::where('festival_edition_id', $edition->id)->first();
        $rentalLineCount = $rentalOrder !== null
            ? RentalOrderLine::where('rental_order_id', $rentalOrder->id)->count()
            : 0;

        return [
            'schedule_count' => Schedule::query()
                ->whereDate('start_date', '<=', $editionYearEnd)
                ->whereRaw('COALESCE(end_date, start_date) >= ?', [$editionYearStart])
                ->count(),
            'organization_count' => OrganizationUnit::count(),
            'active_staff_count' => Staff::where('is_active', true)->count(),
            'edition_staff_count' => Staff::where('is_active', true)
                ->whereHas('editionSections', static function ($q) use ($edition): void {
                    $q->where('festival_edition_id', $edition->id);
                })
                ->count(),
            'edition_section_count' => EditionSection::where('festival_edition_id', $edition->id)->count(),
            'equipment_requirement_count' => FestivalEditionEquipment::where('festival_edition_id', $edition->id)->count(),
            'rental_line_count' => $rentalLineCount,
            'goza_total_count' => GozaApplication::where('festival_edition_id', $edition->id)->count(),
            'goza_approved_count' => GozaApplication::where('festival_edition_id', $edition->id)
                ->where('status', GozaApplicationStatus::Approved->value)
                ->count(),
        ];
    }
}
