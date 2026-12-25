<?php

namespace App\Http\Controllers\Assignments;

use App\Actions\Section\DownloadSectionRollCallPdfAction;
use App\Actions\Section\DownloadSectionsPdfAction;
use App\Actions\Timetable\DownloadTimetableAssignmentsPdfAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Assignments\AssignmentPrintRequest;
use App\Models\EditionSection;
use App\Services\WorkspaceContextService;
use Illuminate\Http\Response;
use Illuminate\View\View;

class AssignmentPrintController extends Controller
{
    public function __construct(
        protected WorkspaceContextService $workspaceContextService,
    ) {}

    public function sectionsPdf(
        AssignmentPrintRequest $request,
        DownloadSectionsPdfAction $downloadSectionsPdfAction
    ): Response {
        $edition = $this->workspaceContextService->resolveEditionForRequestOrFail($request);

        return $downloadSectionsPdfAction->execute($edition);
    }

    public function assignmentsPdf(
        AssignmentPrintRequest $request,
        DownloadTimetableAssignmentsPdfAction $downloadAction
    ): Response|View {
        $edition = $this->workspaceContextService->resolveEditionForRequestOrFail($request);
        $targetDate = $request->targetDate()
            ?? $this->workspaceContextService->getSelectedTimetable($request)?->target_date?->copy()->startOfDay();

        if ($request->boolean('preview')) {
            return view('timetables.print_assignments', $downloadAction->buildViewData($edition, $targetDate));
        }

        return $downloadAction->execute($edition, $targetDate);
    }

    public function rollCallPdf(
        AssignmentPrintRequest $request,
        DownloadSectionRollCallPdfAction $rollCallPdfAction
    ): Response {
        $edition = $this->workspaceContextService->resolveEditionForRequestOrFail($request);
        $targetDate = $request->targetDate()
            ?? $this->workspaceContextService->getSelectedTimetable($request)?->target_date?->copy()->startOfDay();

        return $rollCallPdfAction->executeForEdition($edition, $targetDate);
    }

    public function sectionRollCallPdf(
        AssignmentPrintRequest $request,
        EditionSection $editionSection,
        DownloadSectionRollCallPdfAction $rollCallPdfAction
    ): Response {
        $this->authorize('view', $editionSection);

        $targetDate = $request->targetDate()
            ?? $this->workspaceContextService->getSelectedTimetable($request)?->target_date?->copy()->startOfDay();

        return $rollCallPdfAction->executeForEditionSection($editionSection, includeChildren: false, targetDate: $targetDate);
    }
}
