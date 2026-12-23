<?php

namespace App\Http\Controllers;

use App\Actions\Logistics\CloneEditionLogisticsAction;
use App\Actions\Logistics\DownloadLogisticsPdfAction;
use App\Actions\Logistics\GenerateStandardLogisticsAction;
use App\Http\Requests\Logistics\CloneLogisticsOperationsRequest;
use App\Http\Requests\Logistics\GenerateStandardLogisticsRequest;
use App\Http\Requests\Logistics\StoreLogisticsOperationRequest;
use App\Http\Requests\Logistics\ToggleLogisticsItemCheckRequest;
use App\Http\Requests\Logistics\UpdateLogisticsOperationRequest;
use App\Http\Requests\Logistics\UpdateLogisticsOperationStatusRequest;
use App\Models\FestivalEdition;
use App\Models\LogisticsOperation;
use App\Models\LogisticsOperationItem;
use App\Services\LogisticsOperationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class LogisticsOperationController extends Controller
{
    public function __construct(
        protected LogisticsOperationService $logisticsService,
        protected DownloadLogisticsPdfAction $downloadPdfAction,
        protected CloneEditionLogisticsAction $cloneEditionAction,
        protected GenerateStandardLogisticsAction $generateStandardAction,
    ) {}

    /**
     * 搬入出計画ボード（フェーズ別・便単位一覧）の表示
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', LogisticsOperation::class);

        $edition = $this->logisticsService->resolveEdition(
            $request->integer('festival_edition_id') ?: null,
            $request
        );

        if ($edition === null) {
            return view('logistics.index', [
                'edition' => null,
                'operations' => collect(),
                'phaseGroups' => [],
                'stats' => [
                    'total' => 0,
                    'active_total' => 0,
                    'planned' => 0,
                    'in_progress' => 0,
                    'completed' => 0,
                    'cancelled' => 0,
                    'progress_percent' => 0,
                    'items_total' => 0,
                    'items_checked' => 0,
                    'witness_total' => 0,
                    'witness_pending' => 0,
                    'time_unspecified' => 0,
                ],
                'equipments' => collect(),
                'quickGroups' => ['warehouse' => [], 'goza' => [], 'rental' => []],
                'locations' => collect(),
                'sections' => collect(),
                'staffs' => collect(),
                'sourceEditions' => collect(),
                'editionDates' => [],
                'filters' => [
                    'phase' => 'all',
                    'section_id' => null,
                    'operator_type' => 'all',
                    'witness_only' => false,
                    'q' => '',
                ],
            ]);
        }

        $filters = [
            'phase' => $request->query('phase', 'all'),
            'section_id' => $request->filled('section_id') ? $request->integer('section_id') : null,
            'operator_type' => $request->query('operator_type', 'all'),
            'witness_only' => $request->boolean('witness_only'),
            'q' => $request->query('q', ''),
        ];

        return view('logistics.index', $this->logisticsService->getBoardViewData($edition, $filters));
    }

    /**
     * A4縦 搬入出指示書兼現場チェックリストPDFダウンロード
     */
    public function print(Request $request): Response
    {
        $this->authorize('viewAny', LogisticsOperation::class);

        $edition = $this->logisticsService->resolveEdition(
            $request->integer('festival_edition_id') ?: null,
            $request
        );
        abort_if($edition === null, 404, '開催回次が見つかりません。');

        return $this->downloadPdfAction->execute($request, $edition);
    }

    /**
     * 搬入出作業（便）の新規登録
     */
    public function store(StoreLogisticsOperationRequest $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();
        $editionId = isset($validated['festival_edition_id']) ? (int) $validated['festival_edition_id'] : null;
        $edition = $this->logisticsService->resolveEdition($editionId, $request);
        abort_if($edition === null, 404, '開催回次が見つかりません。');

        $operation = $this->logisticsService->createOperation($edition, $validated, $request->user()?->id);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "搬入出作業「{$operation->title}」を登録しました。",
                'operation' => $operation->presenter()->toModalPayload(),
                'stats' => $this->logisticsService->countStatsForEdition($edition),
            ]);
        }

        return redirect()
            ->route('logistics.index', ['festival_edition_id' => $edition->id])
            ->with('status', "搬入出作業「{$operation->title}」を登録しました。");
    }

    /**
     * 搬入出作業（便）の更新
     */
    public function update(UpdateLogisticsOperationRequest $request, LogisticsOperation $operation): RedirectResponse|JsonResponse
    {
        $updated = $this->logisticsService->updateOperation($operation, $request->validated());
        $edition = $updated->festivalEdition;

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "搬入出作業「{$updated->title}」を更新しました。",
                'operation' => $updated->presenter()->toModalPayload(),
                'stats' => $edition ? $this->logisticsService->countStatsForEdition($edition) : [],
            ]);
        }

        return redirect()
            ->route('logistics.index', ['festival_edition_id' => $updated->festival_edition_id])
            ->with('status', "搬入出作業「{$updated->title}」を更新しました。");
    }

    /**
     * 搬入出作業の進捗ステータスのみを1タップ即時更新（JsonResponse専用）
     */
    public function updateStatus(UpdateLogisticsOperationStatusRequest $request, LogisticsOperation $operation): JsonResponse
    {
        $updated = $this->logisticsService->updateStatus($operation, (string) $request->validated('status'));
        $presenter = $updated->presenter();
        $edition = $updated->festivalEdition;

        return response()->json([
            'success' => true,
            'message' => "「{$updated->title}」を「{$presenter->statusLabel()}」に更新しました。",
            'status' => $updated->status,
            'status_label' => $presenter->statusLabel(),
            'status_icon' => $updated->status_enum->icon(),
            'status_badge_class' => $updated->status_enum->badgeClasses(),
            'card_highlight_class' => $presenter->cardHighlightClass(),
            'operation' => $presenter->toModalPayload(),
            'stats' => $edition ? $this->logisticsService->countStatsForEdition($edition) : [],
        ]);
    }

    /**
     * 対象機材明細の検品チェック状態を1タップ切替（JsonResponse専用）
     */
    public function toggleItemCheck(
        ToggleLogisticsItemCheckRequest $request,
        LogisticsOperation $operation,
        LogisticsOperationItem $item
    ): JsonResponse {
        abort_if((int) $item->logistics_operation_id !== (int) $operation->id, 404);

        $checkedInput = $request->has('is_checked') ? $request->boolean('is_checked') : null;
        $updatedItem = $this->logisticsService->toggleItemCheck($item, $checkedInput);
        $freshOperation = $operation->fresh(['items.equipment', 'fromLocationModel', 'toLocationModel', 'section', 'witnessStaff']) ?? $operation;
        $edition = $freshOperation->festivalEdition;

        return response()->json([
            'success' => true,
            'item_id' => $updatedItem->id,
            'is_checked' => (bool) $updatedItem->is_checked,
            'checked_items_count' => $freshOperation->presenter()->checkedItemsCount(),
            'total_items_count' => $freshOperation->presenter()->totalItemsCount(),
            'items_progress_label' => $freshOperation->presenter()->itemsProgressLabel(),
            'operation' => $freshOperation->presenter()->toModalPayload(),
            'stats' => $edition ? $this->logisticsService->countStatsForEdition($edition) : [],
        ]);
    }

    /**
     * 便内の全対象機材明細を一括でチェック済みに更新（JsonResponse専用）
     */
    public function checkAllItems(Request $request, LogisticsOperation $operation): JsonResponse
    {
        $this->authorize('update', $operation);

        $checked = $request->has('checked') ? $request->boolean('checked') : true;
        $updated = $this->logisticsService->checkAllItems($operation, $checked);
        $edition = $updated->festivalEdition;

        return response()->json([
            'success' => true,
            'message' => $checked
                ? "「{$updated->title}」の全品目を検品済みにしました。"
                : "「{$updated->title}」の検品チェックを解除しました。",
            'checked_items_count' => $updated->presenter()->checkedItemsCount(),
            'total_items_count' => $updated->presenter()->totalItemsCount(),
            'items_progress_label' => $updated->presenter()->itemsProgressLabel(),
            'operation' => $updated->presenter()->toModalPayload(),
            'stats' => $edition ? $this->logisticsService->countStatsForEdition($edition) : [],
        ]);
    }

    /**
     * 搬入出作業を削除
     */
    public function destroy(Request $request, LogisticsOperation $operation): RedirectResponse|JsonResponse
    {
        $this->authorize('delete', $operation);

        $title = $operation->title;
        $editionId = $operation->festival_edition_id;
        $this->logisticsService->deleteOperation($operation);

        if ($request->wantsJson()) {
            $edition = FestivalEdition::find($editionId);

            return response()->json([
                'success' => true,
                'message' => "搬入出作業「{$title}」を削除しました。",
                'stats' => $edition ? $this->logisticsService->countStatsForEdition($edition) : [],
            ]);
        }

        return redirect()
            ->route('logistics.index', ['festival_edition_id' => $editionId])
            ->with('status', "搬入出作業「{$title}」を削除しました。");
    }

    /**
     * 過去回次の搬入出計画を日付自動シフトで複製
     */
    public function cloneFromEdition(CloneLogisticsOperationsRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $source = FestivalEdition::findOrFail((int) $validated['source_edition_id']);
        $target = FestivalEdition::findOrFail((int) $validated['target_edition_id']);

        $result = $this->cloneEditionAction->execute(
            $source,
            $target,
            (bool) $validated['override_existing'],
            $request->user()?->id
        );

        return redirect()
            ->route('logistics.index', ['festival_edition_id' => $target->id])
            ->with(
                'status',
                "「{$source->name}」から {$result['operation_count']} 便（明細 {$result['item_count']} 品目）を日付シフトして複製しました。"
            );
    }

    /**
     * 標準搬入出プラン（13便＋明細）を一括生成
     */
    public function generateStandard(GenerateStandardLogisticsRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $edition = FestivalEdition::findOrFail((int) $validated['festival_edition_id']);

        $result = $this->generateStandardAction->execute(
            $edition,
            (bool) $validated['overwrite'],
            $request->user()?->id
        );

        return redirect()
            ->route('logistics.index', ['festival_edition_id' => $edition->id])
            ->with(
                'status',
                "「{$edition->name}」に標準搬入出プラン（{$result['operation_count']} 便 / 明細 {$result['item_count']} 品目）を生成しました。"
            );
    }
}
