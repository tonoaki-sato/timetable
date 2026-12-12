<?php

namespace App\Http\Controllers;

use App\Actions\VisitorMap\SyncVisitorMapFromBoothFacilityMastersAction;
use App\DTOs\VisitorMap\VisitorMapEditorDataDTO;
use App\Enums\VisitorMap\VisitorMapSection;
use App\Http\Requests\VisitorMap\AutoAlignVisitorMapRequest;
use App\Http\Requests\VisitorMap\RestoreVisitorMapPositionsRequest;
use App\Http\Requests\VisitorMap\SyncVisitorMapRequest;
use App\Models\Timetable;
use App\Models\VisitorMap;
use App\Repositories\Contracts\VisitorMapRepositoryInterface;
use App\Services\VisitorMap\VisitorMapPinLayoutResolver;
use App\Services\VisitorMap\VisitorMapPrintLayoutCalculator;
use App\Services\VisitorMap\VisitorMapSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VisitorMapEditorApiController extends Controller
{
    public function __construct(
        protected VisitorMapRepositoryInterface $repository,
        protected VisitorMapSyncService $syncService,
        protected VisitorMapPrintLayoutCalculator $layoutCalculator,
        protected VisitorMapPinLayoutResolver $layoutResolver,
    ) {}

    public function data(VisitorMap $visitorMap): JsonResponse
    {
        $this->authorize('view', $visitorMap);

        $loaded = $this->repository->loadEditorAggregate($visitorMap);

        return response()->json([
            'success' => true,
            'data' => VisitorMapEditorDataDTO::fromModel($loaded)->toArray(),
            'print_layout' => $this->layoutCalculator->calculate($loaded)->toArray(),
        ]);
    }

    public function syncPreview(Request $request, VisitorMap $visitorMap): JsonResponse
    {
        $this->authorize('update', $visitorMap);

        $timetableId = $request->filled('timetable_id')
            ? (int) $request->input('timetable_id')
            : $visitorMap->source_timetable_id;

        $timetable = $timetableId ? Timetable::find($timetableId) : null;
        if (! $timetable instanceof Timetable) {
            return response()->json([
                'success' => false,
                'message' => '参照元の運行日程が指定されていません。',
            ], 422);
        }

        $diff = $this->syncService->previewDiff($visitorMap, $timetable);

        return response()->json([
            'success' => true,
            'diff' => $diff->toArray(),
        ]);
    }

    public function syncApply(
        SyncVisitorMapRequest $request,
        VisitorMap $visitorMap,
        SyncVisitorMapFromBoothFacilityMastersAction $action,
    ): JsonResponse {
        $this->authorize('update', $visitorMap);

        $validated = $request->validated();
        $timetableId = ! empty($validated['timetable_id'])
            ? (int) $validated['timetable_id']
            : $visitorMap->source_timetable_id;

        $timetable = $timetableId ? Timetable::find($timetableId) : null;
        if (! $timetable instanceof Timetable) {
            return response()->json([
                'success' => false,
                'message' => '参照元の運行日程が指定されていません。',
            ], 422);
        }

        $appliedCount = $action->execute(
            visitorMap: $visitorMap,
            timetable: $timetable,
            selectedKeys: $validated['selected_keys'] ?? null,
            protectManualEdits: array_key_exists('protect_manual_edits', $validated) ? (bool) $validated['protect_manual_edits'] : true,
            syncFacilities: array_key_exists('sync_facilities', $validated) ? (bool) $validated['sync_facilities'] : true,
        );

        $loaded = $this->repository->loadEditorAggregate($visitorMap);

        return response()->json([
            'success' => true,
            'applied_count' => $appliedCount,
            'message' => "{$appliedCount}件の変更を同期しました。",
            'data' => VisitorMapEditorDataDTO::fromModel($loaded)->toArray(),
        ]);
    }

    public function autoAlign(AutoAlignVisitorMapRequest $request, VisitorMap $visitorMap): JsonResponse
    {
        $this->authorize('update', $visitorMap);

        $sectionVal = $request->validated('map_section');
        $section = $sectionVal !== null ? VisitorMapSection::from($sectionVal) : null;

        $previous = $this->layoutResolver->alignMap($visitorMap, $section);
        $loaded = $this->repository->loadEditorAggregate($visitorMap);

        return response()->json([
            'success' => true,
            'message' => 'ピンと施設の横列整列・重なり解消を実行しました。',
            'previous_positions' => $previous,
            'data' => VisitorMapEditorDataDTO::fromModel($loaded)->toArray(),
        ]);
    }

    public function restorePositions(RestoreVisitorMapPositionsRequest $request, VisitorMap $visitorMap): JsonResponse
    {
        $this->authorize('update', $visitorMap);

        $validated = $request->validated();
        $this->layoutResolver->restorePositions(
            $visitorMap,
            $validated['spots'] ?? [],
            $validated['facilities'] ?? [],
        );

        $loaded = $this->repository->loadEditorAggregate($visitorMap);

        return response()->json([
            'success' => true,
            'message' => '整列前の座標へ戻しました。',
            'data' => VisitorMapEditorDataDTO::fromModel($loaded)->toArray(),
        ]);
    }
}
