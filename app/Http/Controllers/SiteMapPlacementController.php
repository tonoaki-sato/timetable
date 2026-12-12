<?php

namespace App\Http\Controllers;

use App\Http\Requests\BulkUpdateSiteMapPlacementsRequest;
use App\Http\Requests\StoreSiteMapPlacementRequest;
use App\Http\Requests\UpdateSiteMapPlacementRequest;
use App\Models\SiteMapPlacement;
use App\Models\Timetable;
use App\Services\SiteMapPlacementService;
use DomainException;
use Illuminate\Http\JsonResponse;

class SiteMapPlacementController extends Controller
{
    public function __construct(
        protected SiteMapPlacementService $placementService,
    ) {}

    /**
     * 運行日の現行白地図に配置されたオブジェクト一覧を取得
     */
    public function index(Timetable $timetable): JsonResponse
    {
        $this->authorize('viewAny', SiteMapPlacement::class);

        $data = $this->placementService->getPlacements($timetable);

        return response()->json(array_merge(['success' => true], $data));
    }

    /**
     * ブース・設備マスターから白地図配置を新規作成
     */
    public function store(StoreSiteMapPlacementRequest $request, Timetable $timetable): JsonResponse
    {
        $this->authorize('create', SiteMapPlacement::class);

        try {
            $placement = $this->placementService->place($timetable, $request->validated());

            return response()->json([
                'success' => true,
                'placement' => $placement->presenter()->toApiArray(),
            ], 201);
        } catch (DomainException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * 単一の配置オブジェクトを更新
     */
    public function update(
        UpdateSiteMapPlacementRequest $request,
        Timetable $timetable,
        SiteMapPlacement $placement
    ): JsonResponse {
        $placement->loadMissing('boothFacilityMaster');
        if ((int) ($placement->boothFacilityMaster?->timetable_id ?? 0) !== (int) $timetable->id) {
            abort(404);
        }

        $this->authorize('update', $placement);

        try {
            $updated = $this->placementService->update($timetable, $placement, $request->validated());

            return response()->json([
                'success' => true,
                'placement' => $updated->presenter()->toApiArray(),
            ]);
        } catch (DomainException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * 複数の配置オブジェクトの座標・角度を一括更新
     */
    public function bulkUpdate(BulkUpdateSiteMapPlacementsRequest $request, Timetable $timetable): JsonResponse
    {
        $this->authorize('update', SiteMapPlacement::class);

        $placements = $this->placementService->bulkUpdate(
            $timetable,
            $request->validated('items')
        );

        return response()->json([
            'success' => true,
            'placements' => $placements
                ->map(static fn (SiteMapPlacement $p): array => $p->presenter()->toApiArray())
                ->values()
                ->all(),
        ]);
    }

    /**
     * 単一の配置オブジェクトを解除（マスターレコード自体は残る）
     */
    public function destroy(Timetable $timetable, SiteMapPlacement $placement): JsonResponse
    {
        $placement->loadMissing('boothFacilityMaster');
        if ((int) ($placement->boothFacilityMaster?->timetable_id ?? 0) !== (int) $timetable->id) {
            abort(404);
        }

        $this->authorize('delete', $placement);

        $this->placementService->remove($timetable, $placement);

        return response()->json([
            'success' => true,
            'message' => '配置を解除しました。',
        ]);
    }

    /**
     * 現行白地図上の配置オブジェクトを全クリア
     */
    public function clear(Timetable $timetable): JsonResponse
    {
        $this->authorize('delete', SiteMapPlacement::class);

        $this->placementService->clear($timetable);

        return response()->json([
            'success' => true,
            'message' => '現在の白地図上の配置をすべて解除しました。',
        ]);
    }
}
