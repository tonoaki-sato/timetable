<?php

namespace App\Http\Controllers;

use App\Actions\Goza\DownloadGozaRentalOrderPdfAction;
use App\Actions\Goza\ExportGozaRentalOrderCsvAction;
use App\Actions\Goza\SyncGozaLogisticsPlanAction;
use App\Http\Requests\Goza\SyncGozaLogisticsRequest;
use App\Models\Equipment;
use App\Models\FestivalEdition;
use App\Models\Timetable;
use App\Services\GozaEquipmentAggregationService;
use App\Services\WorkspaceContextService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GozaEquipmentSummaryController extends Controller
{
    public function __construct(
        protected GozaEquipmentAggregationService $aggregationService,
        protected ExportGozaRentalOrderCsvAction $exportRentalOrderCsvAction,
        protected DownloadGozaRentalOrderPdfAction $downloadRentalOrderPdfAction,
        protected SyncGozaLogisticsPlanAction $syncLogisticsPlanAction,
        protected WorkspaceContextService $workspaceContextService,
    ) {}

    /**
     * ござ市 確定貸出備品集計・不足購入判定・発注・搬出入連携画面
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Equipment::class);

        $editions = FestivalEdition::orderedDesc()->get();
        $selectedEdition = $this->resolveEdition($request->integer('festival_edition_id'), $editions, $request);
        $aggregated = $this->aggregationService->aggregateForEdition($selectedEdition);

        $timetables = $selectedEdition
            ? $selectedEdition->timetables()->get()
            : collect();
        if ($timetables->isEmpty()) {
            $timetables = Timetable::query()->orderByDesc('target_date')->orderBy('id')->get();
        }

        return view('goza.equipments.summary', [
            'editions' => $editions,
            'selectedEdition' => $selectedEdition,
            'timetables' => $timetables,
            'committeeItems' => $aggregated['committee_items'],
            'rentalItems' => $aggregated['rental_items'],
            'otherItems' => $aggregated['other_items'],
            'extinguisherByTimetable' => $aggregated['extinguisher_by_timetable'],
            'summary' => $aggregated['summary'],
        ]);
    }

    /**
     * レンタル会社発注リスト CSV 出力
     */
    public function exportRentalOrderCsv(Request $request): StreamedResponse
    {
        $this->authorize('viewAny', Equipment::class);

        $edition = $this->resolveEditionOrFail($request->integer('festival_edition_id'));

        return $this->exportRentalOrderCsvAction->execute($edition);
    }

    /**
     * レンタル会社発注リスト PDF 出力
     */
    public function downloadRentalOrderPdf(Request $request): Response
    {
        $this->authorize('viewAny', Equipment::class);

        $edition = $this->resolveEditionOrFail($request->integer('festival_edition_id'));

        return $this->downloadRentalOrderPdfAction->execute($edition);
    }

    /**
     * 委員会用意資機材・消火器数量を搬出入計画へ自動反映
     */
    public function syncLogistics(SyncGozaLogisticsRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $edition = FestivalEdition::findOrFail((int) $validated['festival_edition_id']);
        $timetable = Timetable::findOrFail((int) $validated['timetable_id']);

        $result = $this->syncLogisticsPlanAction->execute($edition, $timetable);

        return redirect()
            ->route('goza.equipments.summary', ['festival_edition_id' => $edition->id])
            ->with(
                'success',
                "「{$timetable->name}」の搬出入計画へ {$result['synced_equipment_count']} 品目（計 {$result['plan_count']} ステップ）を自動反映しました。"
            );
    }

    /**
     * @param  Collection<int, FestivalEdition>  $editions
     */
    protected function resolveEdition(int $editionId, $editions, ?Request $request = null): ?FestivalEdition
    {
        if ($editionId > 0) {
            $found = $editions->firstWhere('id', $editionId);
            if ($found) {
                return $found;
            }
        }

        $contextEdition = $this->workspaceContextService->getSelectedEdition($request);
        if ($contextEdition !== null) {
            $found = $editions->firstWhere('id', $contextEdition->id);
            if ($found) {
                return $found;
            }
        }

        return $editions->firstWhere('status', 'open')
            ?? $editions->firstWhere('status', 'active')
            ?? $editions->first();
    }

    protected function resolveEditionOrFail(int $editionId): FestivalEdition
    {
        if ($editionId > 0) {
            return FestivalEdition::findOrFail($editionId);
        }

        return $this->workspaceContextService->getSelectedEdition(request())
            ?? FestivalEdition::orderedDesc()->firstOrFail();
    }
}
