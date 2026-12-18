<?php

namespace App\View\Components\Dashboard;

use App\Enums\Goza\GozaApplicationStatus;
use App\Enums\Goza\GozaNotificationStatus;
use App\Models\FestivalEdition;
use App\Models\GozaApplication;
use App\Services\WorkspaceContextService;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class GozaOperationsCard extends Component
{
    public ?FestivalEdition $edition = null;

    public int $totalApplications = 0;

    public int $approvedApplications = 0;

    public int $pendingReviewApplications = 0;

    public int $unconfirmedApplications = 0;

    public int $pendingNotificationApplications = 0;

    public function __construct(
        protected WorkspaceContextService $workspaceContextService,
    ) {
        $this->edition = $this->workspaceContextService->getSelectedEdition();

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

            $this->unconfirmedApplications = GozaApplication::query()
                ->where('festival_edition_id', $this->edition->id)
                ->where('is_confirmed', false)
                ->whereNotIn('status', [GozaApplicationStatus::TestExcluded->value, GozaApplicationStatus::Cancelled->value])
                ->count();

            $this->pendingNotificationApplications = GozaApplication::query()
                ->where('festival_edition_id', $this->edition->id)
                ->where('notification_status', GozaNotificationStatus::Pending->value)
                ->whereIn('status', [
                    GozaApplicationStatus::Approved->value,
                    GozaApplicationStatus::Waitlisted->value,
                    GozaApplicationStatus::Rejected->value,
                ])
                ->count();
        }
    }

    public function render(): View
    {
        return view('components.dashboard.goza-operations-card');
    }
}
