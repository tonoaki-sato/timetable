<?php

namespace App\View\Components\Dashboard;

use App\Enums\Goza\GozaApplicationStatus;
use App\Models\FestivalEdition;
use App\Models\GozaApplication;
use App\Services\GozaEquipmentAggregationService;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class GozaOperationsCard extends Component
{
    public ?FestivalEdition $edition = null;

    public int $totalApplications = 0;

    public int $approvedApplications = 0;

    public int $pendingReviewApplications = 0;

    public int $committeeRequiredQty = 0;

    public int $maxExtinguisherCount = 0;

    public function __construct(
        protected GozaEquipmentAggregationService $aggregationService,
    ) {
        $editions = FestivalEdition::orderedDesc()->get();
        $this->edition = $editions->firstWhere('status', 'open')
            ?? $editions->firstWhere('status', 'active')
            ?? $editions->first();

        if ($this->edition) {
            $counts = GozaApplication::query()
                ->where('festival_edition_id', $this->edition->id)
                ->selectRaw('status, COUNT(*) as aggregate_count')
                ->groupBy('status')
                ->pluck('aggregate_count', 'status');

            $this->totalApplications = (int) $counts->sum();
            $this->approvedApplications = (int) ($counts->get(GozaApplicationStatus::Approved->value) ?? 0);
            $this->pendingReviewApplications = (int) ($counts->get(GozaApplicationStatus::Received->value) ?? 0)
                + (int) ($counts->get(GozaApplicationStatus::Reviewing->value) ?? 0);

            $agg = $this->aggregationService->aggregateForEdition($this->edition);
            $this->committeeRequiredQty = (int) ($agg['summary']['committee_total_physical_qty'] ?? 0);
            $this->maxExtinguisherCount = (int) ($agg['summary']['max_extinguisher_count'] ?? 0);
        }
    }

    public function render(): View
    {
        return view('components.dashboard.goza-operations-card');
    }
}
