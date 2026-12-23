<?php

namespace App\Http\Controllers;

use App\Actions\Lane\CopyEditionLanesAction;
use App\Http\Requests\BulkStoreEditionLanesRequest;
use App\Http\Requests\CopyEditionLanesRequest;
use App\Http\Requests\StoreEditionLaneRequest;
use App\Http\Requests\UpdateEditionLaneRequest;
use App\Models\EditionLane;
use App\Models\FestivalEdition;
use App\Repositories\Contracts\FestivalEditionRepositoryInterface;
use App\Services\EditionLaneService;
use App\Services\WorkspaceContextService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class EditionLaneController extends Controller
{
    public function __construct(
        protected EditionLaneService $editionLaneService,
        protected FestivalEditionRepositoryInterface $editionRepository,
        protected WorkspaceContextService $workspaceContextService,
    ) {}

    /**
     * 開催回次別 担当班体制一覧・管理画面の表示
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', EditionLane::class);

        $editions = $this->editionRepository->getAllWithCounts();
        $selectedEdition = $this->resolveEdition($request, $editions);

        $editionLanes = collect();
        $availableMasterLanes = collect();
        $activeStaff = $this->editionLaneService->getActiveStaffOrderedByAffiliation();
        $copySourceEditions = $selectedEdition !== null
            ? $editions->reject(static fn (FestivalEdition $e): bool => (int) $e->id === (int) $selectedEdition->id)->values()
            : collect();

        if ($selectedEdition !== null) {
            $editionLanes = $this->editionLaneService->getEditionLanesForEdition($selectedEdition);
            $availableMasterLanes = $this->editionLaneService->getAvailableMasterLanes($selectedEdition);
        }

        return view('edition_lanes.index', [
            'edition' => $selectedEdition,
            'editions' => $editions,
            'copySourceEditions' => $copySourceEditions,
            'editionLanes' => $editionLanes,
            'availableMasterLanes' => $availableMasterLanes,
            'activeStaff' => $activeStaff,
        ]);
    }

    /**
     * 単一の担当班を開催回次体制へ追加
     */
    public function store(StoreEditionLaneRequest $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();
        $edition = FestivalEdition::findOrFail((int) $validated['festival_edition_id']);
        unset($validated['festival_edition_id']);

        $editionLane = $this->editionLaneService->createEditionLane($edition, $validated);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "担当班「{$editionLane->name}」を体制に追加しました。",
                'edition_lane' => $editionLane->presenter()->toModalPayload(),
            ]);
        }

        return redirect()->route('edition-lanes.index', ['festival_edition_id' => $edition->id])
            ->with('success', "担当班「{$editionLane->name}」を体制に追加しました。");
    }

    /**
     * 担当班マスターから複数の担当班を開催回次体制へ一括追加
     */
    public function bulkStore(BulkStoreEditionLanesRequest $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();
        $edition = FestivalEdition::findOrFail((int) $validated['festival_edition_id']);

        $created = $this->editionLaneService->bulkCreateFromMasters($edition, $validated['lane_ids']);
        $count = $created->count();
        $message = $count > 0
            ? "担当班マスターから {$count} 件の担当班を体制に追加しました。"
            : '選択された担当班はすでにこの開催回次に編成されています。';

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'added_count' => $count,
            ]);
        }

        return redirect()->route('edition-lanes.index', ['festival_edition_id' => $edition->id])
            ->with('success', $message);
    }

    /**
     * 過去の開催回次から担当班体制をコピー
     */
    public function copyFrom(CopyEditionLanesRequest $request, CopyEditionLanesAction $copyAction): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();
        $source = FestivalEdition::findOrFail((int) $validated['source_edition_id']);
        $target = FestivalEdition::findOrFail((int) $validated['target_edition_id']);
        $copyStaff = (bool) ($validated['copy_staff'] ?? true);

        try {
            $result = $copyAction->execute($source, $target, $copyStaff);
        } catch (DomainException $e) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            return back()->with('error', $e->getMessage());
        }

        $message = "「{$source->name}」から {$result['copied_count']} 件の担当班体制をコピーしました。"
            .($result['skipped_count'] > 0 ? "（既存 {$result['skipped_count']} 件はスキップ）" : '');

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'copied_count' => $result['copied_count'],
                'skipped_count' => $result['skipped_count'],
            ]);
        }

        return redirect()->route('edition-lanes.index', ['festival_edition_id' => $target->id])
            ->with('success', $message);
    }

    /**
     * 開催回次別担当班体制の更新（班長・固定スタッフ・メモ）
     */
    public function update(UpdateEditionLaneRequest $request, EditionLane $editionLane): JsonResponse|RedirectResponse
    {
        $validated = $request->validated();
        $hasFixedStaffInput = array_key_exists('fixed_staff_ids', $validated) || $request->boolean('sync_fixed_staff');

        $updated = $this->editionLaneService->updateEditionLane($editionLane, $validated, $hasFixedStaffInput);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "担当班「{$updated->name}」の体制を更新しました。",
                'edition_lane' => $updated->presenter()->toModalPayload(),
            ]);
        }

        return redirect()->route('edition-lanes.index', ['festival_edition_id' => $updated->festival_edition_id])
            ->with('success', "担当班「{$updated->name}」の体制を更新しました。");
    }

    /**
     * 開催回次別担当班体制の解除・削除
     */
    public function destroy(Request $request, EditionLane $editionLane): JsonResponse|RedirectResponse
    {
        $this->authorize('delete', $editionLane);

        $editionId = (int) $editionLane->festival_edition_id;
        $result = $this->editionLaneService->deleteEditionLane($editionLane);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $result['message'],
            ]);
        }

        return redirect()->route('edition-lanes.index', ['festival_edition_id' => $editionId])
            ->with('success', $result['message']);
    }

    /**
     * @param  Collection<int, FestivalEdition>  $editions
     */
    protected function resolveEdition(Request $request, $editions): ?FestivalEdition
    {
        if ($request->filled('festival_edition_id') && is_numeric($request->input('festival_edition_id'))) {
            $found = $editions->firstWhere('id', (int) $request->input('festival_edition_id'));
            if ($found instanceof FestivalEdition) {
                return $found;
            }
        }

        return $this->workspaceContextService->getSelectedEdition($request) ?? $editions->first();
    }
}
