<?php

namespace App\Http\Controllers;

use App\Actions\Goza\ExportGozaSettlementCsvAction;
use App\Enums\Vendor\VendorEvaluationGrade;
use App\Http\Requests\Goza\BulkSaveGozaEvaluationsRequest;
use App\Models\GozaApplication;
use App\Models\Vendor;
use App\Services\GozaSettlementService;
use App\Services\WorkspaceContextService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GozaSettlementController extends Controller
{
    public function __construct(
        protected GozaSettlementService $settlementService,
        protected WorkspaceContextService $workspaceContextService,
        protected ExportGozaSettlementCsvAction $settlementCsvAction,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Vendor::class);

        $selectedEdition = $this->workspaceContextService->resolveEditionForRequest($request);
        $data = $this->settlementService->getSettlementData($selectedEdition);
        $canViewSensitive = $request->user()?->can('viewSensitive', Vendor::class) ?? false;

        return view('goza.settlement.index', [
            'selectedEdition' => $selectedEdition,
            'rows' => $data['rows'],
            'unassignedItemSales' => $data['unassigned_item_sales'],
            'summary' => $data['summary'],
            'dayStats' => $data['day_stats'],
            'evaluationGrades' => VendorEvaluationGrade::cases(),
            'canViewSensitive' => $canViewSensitive,
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $this->authorize('viewAny', GozaApplication::class);

        $includeSensitive = $request->user()?->can('viewSensitive', Vendor::class) ?? false;

        return $this->settlementCsvAction->execute(
            $this->workspaceContextService->resolveEditionForRequestOrFail($request),
            $includeSensitive,
        );
    }

    public function bulkSaveEvaluations(BulkSaveGozaEvaluationsRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $edition = $this->workspaceContextService->resolveEditionForRequestOrFail($request, (int) $validated['festival_edition_id']);

        $count = $this->settlementService->bulkSaveEvaluations($edition, $validated['evaluations']);

        return redirect()
            ->route('goza.settlement.index', ['festival_edition_id' => $edition->id])
            ->with('success', "{$count} 件の出店者年度評価（○/●/★）を保存しました。次回募集の審査参考データとして引き継がれます。");
    }
}
