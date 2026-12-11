<?php

namespace App\Http\Controllers;

use App\Actions\Equipment\DownloadEquipmentRequirementsPdfAction;
use App\Actions\Equipment\ExportEquipmentRequirementsCsvAction;
use App\Http\Requests\BulkSaveFestivalEditionEquipmentsRequest;
use App\Http\Requests\CloneFestivalEditionEquipmentsRequest;
use App\Models\Equipment;
use App\Models\FestivalEdition;
use App\Services\EquipmentRequirementAggregationService;
use App\Services\FestivalEditionEquipmentService;
use App\Services\WorkspaceContextService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EquipmentRequirementController extends Controller
{
    public function __construct(
        protected EquipmentRequirementAggregationService $aggregationService,
        protected FestivalEditionEquipmentService $editionEquipmentService,
        protected ExportEquipmentRequirementsCsvAction $exportCsvAction,
        protected DownloadEquipmentRequirementsPdfAction $downloadPdfAction,
        protected WorkspaceContextService $workspaceContextService,
    ) {}

    /**
     * 年次 資機材必要数・在庫管理画面
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Equipment::class);

        $editions = FestivalEdition::orderedDesc()->get();
        $selectedEdition = $this->resolveEdition($request->integer('festival_edition_id'), $editions, $request);
        $onlyNeeded = $request->boolean('only_needed', false);

        $aggregated = $this->aggregationService->aggregateForEdition($selectedEdition);

        $filterItems = static fn (array $items): array => $onlyNeeded
            ? array_values(array_filter(
                $items,
                static fn ($item): bool => $item->totalRequiredQuantity > 0
                    || $item->stockQuantity !== null
                    || $item->bringInQuantity !== null
            ))
            : $items;

        $sourceEditions = $selectedEdition !== null
            ? $this->editionEquipmentService->getCloneSourceEditions($selectedEdition->id)
            : collect();

        return view('equipments.requirements', [
            'editions' => $editions,
            'selectedEdition' => $selectedEdition,
            'sourceEditions' => $sourceEditions,
            'onlyNeeded' => $onlyNeeded,
            'committeeItems' => $filterItems($aggregated['committee_items']),
            'rentalItems' => $filterItems($aggregated['rental_items']),
            'personalItems' => $filterItems($aggregated['personal_items']),
            'dailyBreakdown' => $aggregated['daily_breakdown'],
            'summary' => $aggregated['summary'],
        ]);
    }

    /**
     * 年次機材数量・在庫数・持込数の一括保存
     */
    public function bulkSave(BulkSaveFestivalEditionEquipmentsRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $edition = FestivalEdition::findOrFail((int) $validated['festival_edition_id']);

        $savedCount = $this->editionEquipmentService->bulkSave(
            $edition,
            $validated['items'],
            $request->user()?->id
        );

        return redirect()
            ->route('equipments.requirements.index', [
                'festival_edition_id' => $edition->id,
                'only_needed' => $request->boolean('only_needed') ? 1 : null,
            ])
            ->with('status', "{$savedCount} 件の年次機材数量・在庫情報を保存しました。");
    }

    /**
     * 自動算定値（ござ市＋現場配置＋配置図＋消火器）を年次必要数量へ反映
     */
    public function syncAuto(Request $request): RedirectResponse
    {
        $this->authorize('update', Equipment::class);

        $edition = $this->resolveEditionOrFail($request->integer('festival_edition_id'), $request);
        $updatedCount = $this->editionEquipmentService->syncAutoRequirements($edition, $request->user()?->id);

        $message = $updatedCount > 0
            ? "{$updatedCount} 品目の必要数量に自動算定結果を反映しました。"
            : '自動算定結果から新たに反映する変更はありませんでした。';

        return redirect()
            ->route('equipments.requirements.index', [
                'festival_edition_id' => $edition->id,
                'only_needed' => $request->boolean('only_needed') ? 1 : null,
            ])
            ->with('status', $message);
    }

    /**
     * 過去開催回次から年次機材数量・在庫数・持込数をコピー
     */
    public function cloneFromEdition(CloneFestivalEditionEquipmentsRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $targetEdition = FestivalEdition::findOrFail((int) $validated['festival_edition_id']);
        $sourceEdition = FestivalEdition::findOrFail((int) $validated['source_edition_id']);

        $copiedCount = $this->editionEquipmentService->cloneFromEdition(
            $targetEdition,
            $sourceEdition,
            (bool) ($validated['overwrite'] ?? false),
            $request->user()?->id
        );

        return redirect()
            ->route('equipments.requirements.index', ['festival_edition_id' => $targetEdition->id])
            ->with('status', "「{$sourceEdition->name}」から {$copiedCount} 件の年次機材データをコピーしました。");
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
