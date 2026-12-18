<?php

namespace App\Http\Controllers;

use App\Http\Requests\SiteMap\BulkUpdateSiteMapBoothPlacementsRequest;
use App\Http\Requests\SiteMap\StoreSiteMapBoothPlacementRequest;
use App\Http\Requests\SiteMap\UpdateSiteMapBoothPlacementRequest;
use App\Models\SiteMap;
use App\Models\SiteMapPlacement;
use App\Services\SiteMap\SiteMapBoothPlacementService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SiteMapBoothPlacementController extends Controller
{
    public function __construct(
        protected SiteMapBoothPlacementService $placementService,
    ) {}

    public function index(SiteMap $siteMap): JsonResponse
    {
        $this->authorize('view', $siteMap);

        try {
            $data = $this->placementService->getPlacements($siteMap);

            return response()->json(['success' => true, ...$data]);
        } catch (DomainException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function store(StoreSiteMapBoothPlacementRequest $request, SiteMap $siteMap): JsonResponse
    {
        $this->authorize('update', $siteMap);

        try {
            $placement = $this->placementService->place($siteMap, $request->validated(), $request->user()?->id);

            return response()->json([
                'success' => true,
                'placement' => $placement->presenter()->toApiArray(),
            ], 201);
        } catch (DomainException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function update(
        UpdateSiteMapBoothPlacementRequest $request,
        SiteMap $siteMap,
        SiteMapPlacement $placement
    ): JsonResponse {
        $this->authorize('update', $siteMap);

        try {
            $updated = $this->placementService->update($siteMap, $placement, $request->validated(), $request->user()?->id);

            return response()->json([
                'success' => true,
                'placement' => $updated->presenter()->toApiArray(),
                'callouts' => $this->placementService->getSerializedCallouts($siteMap),
            ]);
        } catch (DomainException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function bulkUpdate(BulkUpdateSiteMapBoothPlacementsRequest $request, SiteMap $siteMap): JsonResponse
    {
        $this->authorize('update', $siteMap);

        try {
            $updated = $this->placementService->bulkUpdate($siteMap, $request->validated('items'), $request->user()?->id);

            return response()->json([
                'success' => true,
                'updated_count' => $updated->count(),
                'callouts' => $this->placementService->getSerializedCallouts($siteMap),
            ]);
        } catch (DomainException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function destroy(Request $request, SiteMap $siteMap, SiteMapPlacement $placement): JsonResponse
    {
        $this->authorize('update', $siteMap);

        try {
            $this->placementService->remove($siteMap, $placement, $request->user()?->id);

            return response()->json(['success' => true]);
        } catch (DomainException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function clear(Request $request, SiteMap $siteMap): JsonResponse
    {
        $this->authorize('update', $siteMap);

        try {
            $this->placementService->clear($siteMap, $request->user()?->id);

            return response()->json(['success' => true]);
        } catch (DomainException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }
}
