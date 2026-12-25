<?php

namespace App\Http\Controllers;

use App\Http\Requests\SiteMap\BulkUpdateSiteMapBoothPlacementsRequest;
use App\Http\Requests\SiteMap\StoreSiteMapBoothPlacementRequest;
use App\Http\Requests\SiteMap\UpdateSiteMapBoothPlacementRequest;
use App\Models\SiteMap;
use App\Models\SiteMapPlacement;
use App\Services\SiteMap\SiteMapBoothPlacementService;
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

        $data = $this->placementService->getPlacements($siteMap);

        return response()->json(['success' => true, ...$data]);
    }

    public function store(StoreSiteMapBoothPlacementRequest $request, SiteMap $siteMap): JsonResponse
    {
        $this->authorize('update', $siteMap);

        $placement = $this->placementService->place($siteMap, $request->validated(), $request->user()?->id);

        return response()->json([
            'success' => true,
            'placement' => $placement->presenter()->toApiArray(),
        ], 201);
    }

    public function update(
        UpdateSiteMapBoothPlacementRequest $request,
        SiteMap $siteMap,
        SiteMapPlacement $placement
    ): JsonResponse {
        $this->authorize('update', $siteMap);

        $updated = $this->placementService->update($siteMap, $placement, $request->validated(), $request->user()?->id);

        return response()->json([
            'success' => true,
            'placement' => $updated->presenter()->toApiArray(),
            'callouts' => $this->placementService->getSerializedCallouts($siteMap),
        ]);
    }

    public function bulkUpdate(BulkUpdateSiteMapBoothPlacementsRequest $request, SiteMap $siteMap): JsonResponse
    {
        $this->authorize('update', $siteMap);

        $updated = $this->placementService->bulkUpdate($siteMap, $request->validated('items'), $request->user()?->id);

        return response()->json([
            'success' => true,
            'updated_count' => $updated->count(),
            'callouts' => $this->placementService->getSerializedCallouts($siteMap),
        ]);
    }

    public function destroy(Request $request, SiteMap $siteMap, SiteMapPlacement $placement): JsonResponse
    {
        $this->authorize('update', $siteMap);

        $this->placementService->remove($siteMap, $placement, $request->user()?->id);

        return response()->json(['success' => true]);
    }

    public function clear(Request $request, SiteMap $siteMap): JsonResponse
    {
        $this->authorize('update', $siteMap);

        $this->placementService->clear($siteMap, $request->user()?->id);

        return response()->json(['success' => true]);
    }
}
