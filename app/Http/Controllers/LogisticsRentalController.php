<?php

namespace App\Http\Controllers;

use App\Actions\Rental\CloneRentalOrderAction;
use App\Actions\Rental\DownloadRentalOrderPdfAction;
use App\Actions\Rental\ExportRentalOrderCsvAction;
use App\Http\Requests\Rental\BulkSaveRentalOrderLinesRequest;
use App\Http\Requests\Rental\CloneRentalOrderRequest;
use App\Http\Requests\Rental\StoreRentalOrderLineRequest;
use App\Http\Requests\Rental\UpdateRentalOrderLineRequest;
use App\Http\Requests\Rental\UpdateRentalOrderRequest;
use App\Models\FestivalEdition;
use App\Models\RentalOrder;
use App\Models\RentalOrderLine;
use App\Services\LogisticsOperationService;
use App\Services\RentalOrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LogisticsRentalController extends Controller
{
    public function __construct(
        protected LogisticsOperationService $logisticsService,
        protected RentalOrderService $rentalOrderService,
        protected CloneRentalOrderAction $cloneRentalOrderAction,
        protected ExportRentalOrderCsvAction $exportRentalOrderCsvAction,
        protected DownloadRentalOrderPdfAction $downloadRentalOrderPdfAction,
    ) {}

    /**
     * 開催回次別レンタル数量・料金管理画面の表示
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', RentalOrder::class);

        $edition = $this->logisticsService->resolveEdition(
            $request->integer('festival_edition_id') ?: null,
            $request
        );

        if ($edition === null) {
            return view('logistics.rentals', [
                'edition' => null,
                'order' => null,
                'equipmentLines' => collect(),
                'expenseLines' => collect(),
                'totals' => $this->rentalOrderService->calculateTotals(null),
                'rentalEquipments' => collect(),
                'availableEquipments' => collect(),
                'missingMasterCount' => 0,
                'gozaReferenceMap' => [],
                'gozaTotalQty' => 0,
                'gozaApprovedAppCount' => 0,
                'gozaPendingSyncCount' => 0,
                'priceDriftCount' => 0,
                'sourceEditions' => collect(),
            ]);
        }

        return view('logistics.rentals', $this->rentalOrderService->getIndexViewData($edition));
    }

    /**
     * 発注基本情報（発注先・ステータス・消費税率・全体メモ）を更新
     */
    public function updateOrder(UpdateRentalOrderRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $edition = FestivalEdition::findOrFail((int) $validated['festival_edition_id']);

        $this->rentalOrderService->updateOrder($edition, $validated, $request->user()?->id);

        return redirect()
            ->route('logistics.rentals.index', ['festival_edition_id' => $edition->id])
            ->with('status', 'レンタル発注の基本設定・消費税率を更新しました。');
    }

    /**
     * 資機材マスターのレンタル区分品目のうち未登録分を一括追加
     */
    public function initializeMaster(Request $request): RedirectResponse
    {
        $this->authorize('update', RentalOrder::class);

        $editionId = $request->integer('festival_edition_id');
        $edition = $this->logisticsService->resolveEdition($editionId > 0 ? $editionId : null, $request);
        abort_if($edition === null, 404, '開催回次が見つかりません。');

        $added = $this->rentalOrderService->initializeMissingMasterLines($edition, $request->user()?->id);
        $message = $added > 0
            ? "レンタル資機材マスターから未登録の {$added} 品目を追加しました。"
            : '追加すべき未登録のレンタル資機材はありませんでした。';

        return redirect()
            ->route('logistics.rentals.index', ['festival_edition_id' => $edition->id])
            ->with('status', $message);
    }

    /**
     * 明細行（資機材／諸経費／値引き）を新規追加
     */
    public function storeLine(StoreRentalOrderLineRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $edition = FestivalEdition::findOrFail((int) $validated['festival_edition_id']);

        $line = $this->rentalOrderService->storeLine($edition, $validated, $request->user()?->id);

        return redirect()
            ->route('logistics.rentals.index', ['festival_edition_id' => $edition->id])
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
            ->route('logistics.rentals.index', $editionId ? ['festival_edition_id' => $editionId] : [])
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
            ->route('logistics.rentals.index', $editionId ? ['festival_edition_id' => $editionId] : [])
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
            ->route('logistics.rentals.index', ['festival_edition_id' => $edition->id])
            ->with('status', "{$count} 件の資機材数量・適用単価を保存しました。");
    }

    /**
     * ござ市確定集計の必要数量をござ市分数量へ取り込み（運営分数量は保持）
     */
    public function syncGoza(Request $request): RedirectResponse
    {
        $this->authorize('update', RentalOrder::class);

        $editionId = $request->integer('festival_edition_id');
        $edition = $this->logisticsService->resolveEdition($editionId > 0 ? $editionId : null, $request);
        abort_if($edition === null, 404, '開催回次が見つかりません。');

        $result = $this->rentalOrderService->syncGozaQuantities($edition, $request->user()?->id);

        return redirect()
            ->route('logistics.rentals.index', ['festival_edition_id' => $edition->id])
            ->with('status', "ござ市確定集計を反映しました（更新 {$result['updated']} 件 / 新規追加 {$result['created']} 件）。");
    }

    /**
     * 現行マスター単価を回次明細へ一括反映
     */
    public function applyMasterPrices(Request $request): RedirectResponse
    {
        $this->authorize('update', RentalOrder::class);

        $editionId = $request->integer('festival_edition_id');
        $edition = $this->logisticsService->resolveEdition($editionId > 0 ? $editionId : null, $request);
        abort_if($edition === null, 404, '開催回次が見つかりません。');

        $updated = $this->rentalOrderService->applyCurrentMasterPrices($edition, $request->user()?->id);
        $message = $updated > 0
            ? "{$updated} 品目の適用単価を現行マスター単価へ更新しました。"
            : '現行マスター単価と差異のある品目はありませんでした。';

        return redirect()
            ->route('logistics.rentals.index', ['festival_edition_id' => $edition->id])
            ->with('status', $message);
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
            ->route('logistics.rentals.index', ['festival_edition_id' => $targetEdition->id])
            ->with(
                'status',
                "「{$sourceEdition->name}」から資機材 {$result['equipment_count']} 件・諸経費/調整 {$result['expense_count']} 件をコピーしました。"
            );
    }

    /**
     * CSV ダウンロード
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $this->authorize('viewAny', RentalOrder::class);

        $editionId = $request->integer('festival_edition_id');
        $edition = $this->logisticsService->resolveEdition($editionId > 0 ? $editionId : null, $request);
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
        $edition = $this->logisticsService->resolveEdition($editionId > 0 ? $editionId : null, $request);
        abort_if($edition === null, 404, '開催回次が見つかりません。');

        return $this->downloadRentalOrderPdfAction->execute($edition);
    }
}
