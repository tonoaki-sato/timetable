<?php

namespace App\Http\Controllers;

use App\Enums\Goza\GozaEvaluationGrade;
use App\Http\Requests\Goza\BulkSaveGozaEvaluationsRequest;
use App\Models\FestivalEdition;
use App\Models\Vendor;
use App\Services\GozaSettlementService;
use App\Services\WorkspaceContextService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GozaSettlementController extends Controller
{
    public function __construct(
        protected GozaSettlementService $settlementService,
        protected WorkspaceContextService $workspaceContextService,
    ) {}

    /**
     * 事後収支集計・日別出欠・年度評価確定画面
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Vendor::class);

        $editions = FestivalEdition::orderedDesc()->get();
        $requestedId = $request->integer('festival_edition_id');
        if ($requestedId > 0) {
            $selectedEdition = $editions->firstWhere('id', $requestedId) ?? $editions->first();
        } else {
            $contextEdition = $this->workspaceContextService->getSelectedEdition($request);
            $selectedEdition = ($contextEdition ? $editions->firstWhere('id', $contextEdition->id) : null)
                ?? $editions->firstWhere('status', 'open')
                ?? $editions->firstWhere('status', 'active')
                ?? $editions->first();
        }

        $data = $this->settlementService->getSettlementData($selectedEdition);

        return view('goza.settlement.index', [
            'editions' => $editions,
            'selectedEdition' => $selectedEdition,
            'timetables' => $data['timetables'] ?? collect(),
            'rows' => $data['rows'],
            'unassignedItemSales' => $data['unassigned_item_sales'],
            'summary' => $data['summary'],
            'dayStats' => $data['day_stats'],
            'evaluationGrades' => GozaEvaluationGrade::cases(),
        ]);
    }

    /**
     * 事後振り返り評価を vendor_evaluations へ一括確定保存
     */
    public function bulkSaveEvaluations(BulkSaveGozaEvaluationsRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $edition = FestivalEdition::findOrFail((int) $validated['festival_edition_id']);

        $count = $this->settlementService->bulkSaveEvaluations($edition, $validated['evaluations']);

        return redirect()
            ->route('goza.settlement.index', ['festival_edition_id' => $edition->id])
            ->with('success', "{$count} 件の出店者年度評価（○/●/★）を保存しました。次回募集の審査参考データとして引き継がれます。");
    }
}
