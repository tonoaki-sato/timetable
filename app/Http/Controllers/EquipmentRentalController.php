<?php

namespace App\Http\Controllers;

use App\Actions\Rental\CloneRentalOrderAction;
use App\Actions\Rental\DownloadRentalBreakdownPdfAction;
use App\Actions\Rental\DownloadRentalOrderPdfAction;
use App\Actions\Rental\ExportRentalOrderCsvAction;
use App\Http\Requests\Rental\BulkSaveRentalOrderLinesRequest;
use App\Http\Requests\Rental\CloneRentalOrderRequest;
use App\Http\Requests\Rental\RentalEditionActionRequest;
use App\Http\Requests\Rental\ReorderRentalOrderLinesRequest;
use App\Http\Requests\Rental\StoreRentalOrderLineRequest;
use App\Http\Requests\Rental\UpdateRentalOrderLineRequest;
use App\Http\Requests\Rental\UpdateRentalOrderRequest;
use App\Models\FestivalEdition;
use App\Models\RentalOrder;
use App\Models\RentalOrderLine;
use App\Services\Rental\RentalBreakdownGroupManager;
use App\Services\Rental\RentalBreakdownService;
use App\Services\RentalOrderService;
use App\Services\WorkspaceContextService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EquipmentRentalController extends Controller
{
    public function __construct(
        protected RentalOrderService $rentalOrderService,
        protected WorkspaceContextService $workspaceContextService,
        protected CloneRentalOrderAction $cloneRentalOrderAction,
        protected ExportRentalOrderCsvAction $exportRentalOrderCsvAction,
        protected DownloadRentalOrderPdfAction $downloadRentalOrderPdfAction,
        protected RentalBreakdownService $rentalBreakdownService,
        protected RentalBreakdownGroupManager $rentalBreakdownGroupManager,
        protected DownloadRentalBreakdownPdfAction $downloadRentalBreakdownPdfAction,
    ) {}

    /**
     * 開催回次別レンタル数量・料金管理画面の表示
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', RentalOrder::class);

        $edition = $this->resolveEdition(
            $request->integer('festival_edition_id') ?: null,
            $request
        );

        if ($edition === null) {
            return view('equipments.rentals', [
                'edition' => null,
                'order' => null,
                'equipmentLines' => collect(),
                'expenseLines' => collect(),
                'totals' => $this->rentalOrderService->calculateTotals(null),
                'availableEquipments' => collect(),
                'missingMasterCount' => 0,
                'priceDriftCount' => 0,
                'requiredQtyByEquipmentId' => [],
                'requirementDiffCount' => 0,
                'missingRequiredCount' => 0,
                'sourceEditions' => collect(),
            ]);
        }

        return view('equipments.rentals', $this->rentalOrderService->getIndexViewData($edition));
    }

    /**
     * 手配先・消費税率・全体メモを更新
     */
    public function updateOrder(UpdateRentalOrderRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $edition = FestivalEdition::findOrFail((int) $validated['festival_edition_id']);

        $this->rentalOrderService->updateOrder($edition, $validated, $request->user()?->id);

        return redirect()
            ->route('equipments.rentals.index', ['festival_edition_id' => $edition->id])
            ->with('status', 'レンタル手配の基本設定・消費税率を更新しました。');
    }

    /**
     * 資機材マスターのレンタル区分品目のうち未登録分を一括追加
     */
    public function initializeMaster(RentalEditionActionRequest $request): RedirectResponse
    {
        $edition = FestivalEdition::findOrFail((int) $request->validated('festival_edition_id'));

        $added = $this->rentalOrderService->initializeMissingMasterLines($edition, $request->user()?->id);
        $message = $added > 0
            ? "レンタル資機材マスターから未登録の {$added} 品目を追加しました。"
            : '追加すべき未登録のレンタル資機材はありませんでした。';

        return redirect()
            ->route('equipments.rentals.index', ['festival_edition_id' => $edition->id])
            ->with('status', $message);
    }

    /**
     * 明細行（資機材／労務費等／定率経費／値引き）を新規追加
     */
    public function storeLine(StoreRentalOrderLineRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $edition = FestivalEdition::findOrFail((int) $validated['festival_edition_id']);

        $line = $this->rentalOrderService->storeLine($edition, $validated, $request->user()?->id);

        return redirect()
            ->route('equipments.rentals.index', ['festival_edition_id' => $edition->id])
            ->with('status', "明細「{$line->name}」を追加しました。");
    }

    /**
     * 明細行の個別更新
     */
    public function updateLine(UpdateRentalOrderLineRequest $request, RentalOrderLine $line): RedirectResponse
    {
        $editionId = $line->rentalOrder?->festival_edition_id;
        $updated = $this->rentalOrderService->updateLine($line, $request->validated(), $request->user()?->id);

        return redirect()
            ->route('equipments.rentals.index', $editionId ? ['festival_edition_id' => $editionId] : [])
            ->with('status', "明細「{$updated->name}」を更新しました。");
    }

    /**
     * 明細行の削除
     */
    public function destroyLine(Request $request, RentalOrderLine $line): RedirectResponse
    {
        $this->authorize('update', RentalOrder::class);

        $name = $line->name;
        $editionId = $line->rentalOrder?->festival_edition_id;
        $this->rentalOrderService->deleteLine($line, $request->user()?->id);

        return redirect()
            ->route('equipments.rentals.index', $editionId ? ['festival_edition_id' => $editionId] : [])
            ->with('status', "明細「{$name}」を削除しました。");
    }

    /**
     * 資機材明細の数量・適用単価を一括保存
     */
    public function bulkSaveLines(BulkSaveRentalOrderLinesRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $edition = FestivalEdition::findOrFail((int) $validated['festival_edition_id']);

        $count = $this->rentalOrderService->bulkSaveEquipmentLines(
            $edition,
            $validated['lines'],
            $request->user()?->id
        );

        return redirect()
            ->route('equipments.rentals.index', ['festival_edition_id' => $edition->id])
            ->with('status', "{$count} 件の資機材数量・適用単価を保存しました。");
    }

    /**
     * 現行マスター単価を回次明細へ一括反映
     */
    public function applyMasterPrices(RentalEditionActionRequest $request): RedirectResponse
    {
        $edition = FestivalEdition::findOrFail((int) $request->validated('festival_edition_id'));

        $updated = $this->rentalOrderService->applyCurrentMasterPrices($edition, $request->user()?->id);
        $message = $updated > 0
            ? "{$updated} 品目の適用単価を現行マスター単価へ更新しました。"
            : '現行マスター単価と差異のある品目はありませんでした。';

        return redirect()
            ->route('equipments.rentals.index', ['festival_edition_id' => $edition->id])
            ->with('status', $message);
    }

    /**
     * 年次資機材必要数・在庫管理のレンタル必要数から数量を一括同期（案A）
     */
    public function syncFromRequirements(RentalEditionActionRequest $request): RedirectResponse
    {
        $edition = FestivalEdition::findOrFail((int) $request->validated('festival_edition_id'));

        $result = $this->rentalOrderService->syncFromRequirements($edition, $request->user()?->id);
        $message = ($result['added'] === 0 && $result['updated'] === 0)
            ? '年次必要数と既に一致しているため、変更はありませんでした。'
            : "年次必要数から資機材を同期しました（新規追加 {$result['added']} 件・数量更新 {$result['updated']} 件）。";

        return redirect()
            ->route('equipments.rentals.index', ['festival_edition_id' => $edition->id])
            ->with('status', $message);
    }

    /**
     * 明細行の表示順を一括更新
     */
    public function reorderLines(ReorderRentalOrderLinesRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $edition = FestivalEdition::findOrFail((int) $validated['festival_edition_id']);

        $this->rentalOrderService->reorderLines(
            $edition,
            (string) $validated['group'],
            $validated['line_ids'],
            $request->user()?->id
        );

        return response()->json([
            'success' => true,
            'message' => '明細の表示順を更新しました。',
        ]);
    }

    /**
     * 過去回次からレンタル数量・構成をコピー
     */
    public function cloneFromEdition(CloneRentalOrderRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $targetEdition = FestivalEdition::findOrFail((int) $validated['festival_edition_id']);
        $sourceEdition = FestivalEdition::findOrFail((int) $validated['source_edition_id']);

        $result = $this->cloneRentalOrderAction->execute(
            targetEdition: $targetEdition,
            sourceEdition: $sourceEdition,
            priceMode: (string) $validated['price_mode'],
            includeExpenses: (bool) ($validated['include_expenses'] ?? true),
            overwrite: (bool) ($validated['overwrite'] ?? false),
            userId: $request->user()?->id
        );

        return redirect()
            ->route('equipments.rentals.index', ['festival_edition_id' => $targetEdition->id])
            ->with(
                'status',
                "「{$sourceEdition->name}」から資機材 {$result['equipment_count']} 件・労務費等/営業経費/調整 {$result['expense_count']} 件をコピーしました。"
            );
    }

    /**
     * CSV ダウンロード
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $this->authorize('viewAny', RentalOrder::class);

        $editionId = $request->integer('festival_edition_id');
        $edition = $this->resolveEdition($editionId > 0 ? $editionId : null, $request);
        abort_if($edition === null, 404, '開催回次が見つかりません。');

        return $this->exportRentalOrderCsvAction->execute($edition);
    }

    /**
     * A4縦 PDF ダウンロード
     */
    public function exportPdf(Request $request): Response
    {
        $this->authorize('viewAny', RentalOrder::class);

        $editionId = $request->integer('festival_edition_id');
        $edition = $this->resolveEdition($editionId > 0 ? $editionId : null, $request);
        abort_if($edition === null, 404, '開催回次が見つかりません。');

        return $this->downloadRentalOrderPdfAction->execute($edition);
    }

    /**
     * レンタル資機材 数量・レンタル料内訳表画面の表示
     */
    public function breakdown(Request $request): View
    {
        $this->authorize('viewAny', RentalOrder::class);

        $edition = $this->resolveEdition(
            $request->integer('festival_edition_id') ?: null,
            $request
        );

        if ($edition === null) {
            return view('equipments.rental_breakdown', [
                'edition' => null,
                'matrix' => null,
                'editorPayload' => null,
            ]);
        }

        $includeZeroColumns = $request->has('include_zero_columns')
            ? $request->boolean('include_zero_columns')
            : true;

        return view('equipments.rental_breakdown', [
            'edition' => $edition,
            'matrix' => $this->rentalBreakdownService->buildMatrix($edition, $includeZeroColumns),
            'editorPayload' => $request->user()?->can('update', RentalOrder::class)
                ? $this->rentalBreakdownGroupManager->getEditorPayload($edition)
                : null,
        ]);
    }

    /**
     * レンタル資機材 数量・レンタル料内訳表 A4横複数ページPDFダウンロード
     */
    public function exportBreakdownPdf(Request $request): Response
    {
        $this->authorize('viewAny', RentalOrder::class);

        $editionId = $request->integer('festival_edition_id');
        $edition = $this->resolveEdition($editionId > 0 ? $editionId : null, $request);
        abort_if($edition === null, 404, '開催回次が見つかりません。');

        $includeZeroColumns = $request->has('include_zero_columns')
            ? $request->boolean('include_zero_columns')
            : true;

        return $this->downloadRentalBreakdownPdfAction->execute($edition, $includeZeroColumns);
    }

    /**
     * 対象開催回次を解決（明示指定 → ワークスペース選択中 → 最新回次）
     */
    protected function resolveEdition(?int $requestedEditionId, Request $request): ?FestivalEdition
    {
        return $this->workspaceContextService->resolveEditionForRequest($request, $requestedEditionId);
    }
}
