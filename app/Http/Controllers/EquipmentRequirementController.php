<?php

namespace App\Http\Controllers;

use App\Actions\Equipment\DownloadEquipmentRequirementsPdfAction;
use App\Actions\Equipment\ExportEquipmentRequirementsCsvAction;
use App\Models\Equipment;
use App\Models\FestivalEdition;
use App\Services\EquipmentRequirementAggregationService;
use App\Services\WorkspaceContextService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EquipmentRequirementController extends Controller
{
    public function __construct(
        protected EquipmentRequirementAggregationService $aggregationService,
        protected ExportEquipmentRequirementsCsvAction $exportCsvAction,
        protected DownloadEquipmentRequirementsPdfAction $downloadPdfAction,
        protected WorkspaceContextService $workspaceContextService,
    ) {}

    /**
     * 年次 資機材必要数一覧画面（自動集計・閲覧専用）
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Equipment::class);

        $editions = FestivalEdition::orderedDesc()->get();
        $selectedEdition = $this->resolveEdition($request->integer('festival_edition_id'), $editions, $request);
        $onlyNeeded = $request->boolean('only_needed', false);

        $aggregated = $this->aggregationService->aggregateForEdition($selectedEdition);

        $filterItems = static fn (array $items): array => $onlyNeeded
            ? array_values(array_filter($items, static fn ($item): bool => $item->totalRequiredQuantity > 0))
            : $items;

        return view('equipments.requirements', [
            'editions' => $editions,
            'selectedEdition' => $selectedEdition,
            'onlyNeeded' => $onlyNeeded,
            'committeeItems' => $filterItems($aggregated['committee_items']),
            'rentalItems' => $filterItems($aggregated['rental_items']),
            'personalItems' => $filterItems($aggregated['personal_items']),
            'dailyBreakdown' => $aggregated['daily_breakdown'],
            'summary' => $aggregated['summary'],
        ]);
    }

    /**
     * 年次 資機材必要数一覧 CSV エクスポート
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $this->authorize('viewAny', Equipment::class);

        $edition = $this->resolveEditionOrFail($request->integer('festival_edition_id'), $request);

        return $this->exportCsvAction->execute($edition);
    }

    /**
     * 年次 資機材必要数一覧 PDF ダウンロード
     */
    public function exportPdf(Request $request): Response
    {
        $this->authorize('viewAny', Equipment::class);

        $edition = $this->resolveEditionOrFail($request->integer('festival_edition_id'), $request);

        return $this->downloadPdfAction->execute($edition);
    }

    /**
     * @param  Collection<int, FestivalEdition>  $editions
     */
    protected function resolveEdition(int $editionId, Collection $editions, ?Request $request = null): ?FestivalEdition
    {
        if ($editionId > 0) {
            $found = $editions->firstWhere('id', $editionId);
            if ($found !== null) {
                return $found;
            }
        }

        $contextEdition = $this->workspaceContextService->getSelectedEdition($request);
        if ($contextEdition !== null) {
            $found = $editions->firstWhere('id', $contextEdition->id);
            if ($found !== null) {
                return $found;
            }
        }

        return $editions->firstWhere('status', 'open')
            ?? $editions->firstWhere('status', 'active')
            ?? $editions->first();
    }

    protected function resolveEditionOrFail(int $editionId, ?Request $request = null): FestivalEdition
    {
        if ($editionId > 0) {
            return FestivalEdition::findOrFail($editionId);
        }

        return $this->workspaceContextService->getSelectedEdition($request)
            ?? FestivalEdition::orderedDesc()->firstOrFail();
    }
}
