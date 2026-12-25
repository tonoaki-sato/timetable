<?php

namespace App\View\Components\Dashboard;

use App\Models\FestivalEdition;
use App\Repositories\Contracts\GozaApplicationRepositoryInterface;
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
        protected GozaApplicationRepositoryInterface $applicationRepository,
    ) {
        $this->edition = $this->workspaceContextService->getSelectedEdition();

        if ($this->edition !== null) {
            $counts = $this->applicationRepository->getOperationsCardCounts((int) $this->edition->id);
            $this->totalApplications = $counts['total'];
            $this->approvedApplications = $counts['approved'];
            $this->pendingReviewApplications = $counts['pending_review'];
            $this->unconfirmedApplications = $counts['unconfirmed'];
            $this->pendingNotificationApplications = $counts['pending_notification'];
        }
    }

    public function render(): View
    {
        return view('components.dashboard.goza-operations-card');
    }
}
