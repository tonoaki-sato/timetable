<?php

namespace App\Http\Controllers;

use App\Http\Requests\SiteMap\BulkUpdateSiteMapBarricadesRequest;
use App\Http\Requests\SiteMap\BulkUpdateSiteMapConesRequest;
use App\Http\Requests\SiteMap\StoreSiteMapConeBarRequest;
use App\Http\Requests\SiteMap\StoreSiteMapConeBarricadeRequest;
use App\Http\Requests\SiteMap\StoreSiteMapConeLineRequest;
use App\Http\Requests\SiteMap\StoreSiteMapConeRequest;
use App\Http\Requests\SiteMap\UpdateSiteMapConeBarRequest;
use App\Http\Requests\SiteMap\UpdateSiteMapConeBarricadeRequest;
use App\Http\Requests\SiteMap\UpdateSiteMapConeRequest;
use App\Models\SiteMap;
use App\Models\SiteMapBarricade;
use App\Models\SiteMapCone;
use App\Models\SiteMapConeBar;
use App\Services\SiteMap\SiteMapConeObjectService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SiteMapConeObjectController extends Controller
{
    public function __construct(
        protected SiteMapConeObjectService $coneService,
    ) {}

    public function data(SiteMap $siteMap): JsonResponse
    {
        $this->authorize('view', $siteMap);

        return response()->json([
            'success' => true,
            ...$this->coneService->getMapData($siteMap),
        ]);
    }

    public function clear(Request $request, SiteMap $siteMap): JsonResponse
    {
        $this->authorize('update', $siteMap);

        $this->coneService->clearAll($siteMap, $request->user()?->id);

        return response()->json([
            'success' => true,
            'summary' => $this->coneService->getSummaryArray($siteMap),
        ]);
    }

    public function storeCone(StoreSiteMapConeRequest $request, SiteMap $siteMap): JsonResponse
    {
        $this->authorize('update', $siteMap);

        $cone = $this->coneService->createCone($siteMap, $request->validated(), $request->user()?->id);

        return response()->json([
            'success' => true,
            'cone' => $cone,
            'summary' => $this->coneService->getSummaryArray($siteMap),
        ], 201);
    }

    public function updateCone(UpdateSiteMapConeRequest $request, SiteMap $siteMap, SiteMapCone $siteMapCone): JsonResponse
    {
        $this->authorize('update', $siteMap);

        $cone = $this->coneService->updateCone($siteMap, $siteMapCone, $request->validated(), $request->user()?->id);

        return response()->json([
            'success' => true,
            'cone' => $cone,
            'summary' => $this->coneService->getSummaryArray($siteMap),
        ]);
    }

    public function bulkUpdateCones(BulkUpdateSiteMapConesRequest $request, SiteMap $siteMap): JsonResponse
    {
        $this->authorize('update', $siteMap);

        $cones = $this->coneService->bulkUpdateCones($siteMap, $request->validated('items'), $request->user()?->id);

        return response()->json([
            'success' => true,
            'cones' => $cones->values()->all(),
            'summary' => $this->coneService->getSummaryArray($siteMap),
        ]);
    }

    public function destroyCone(Request $request, SiteMap $siteMap, SiteMapCone $siteMapCone): JsonResponse
    {
        $this->authorize('update', $siteMap);

        $result = $this->coneService->deleteCone($siteMap, $siteMapCone, $request->user()?->id);

        return response()->json([
            'success' => true,
            'deleted_bar_ids' => $result['deleted_bar_ids'],
            'summary' => $this->coneService->getSummaryArray($siteMap),
        ]);
    }

    public function storeConeLine(StoreSiteMapConeLineRequest $request, SiteMap $siteMap): JsonResponse
    {
        $this->authorize('update', $siteMap);

        $result = $this->coneService->createConeLine($siteMap, $request->validated(), $request->user()?->id);

        return response()->json([
            'success' => true,
            'cones' => $result['cones'],
            'bars' => $result['bars'],
            'summary' => $this->coneService->getSummaryArray($siteMap),
        ], 201);
    }

    public function storeBar(StoreSiteMapConeBarRequest $request, SiteMap $siteMap): JsonResponse
    {
        $this->authorize('update', $siteMap);

        $bar = $this->coneService->createBar($siteMap, $request->validated(), $request->user()?->id);

        return response()->json([
            'success' => true,
            'bar' => $bar,
            'summary' => $this->coneService->getSummaryArray($siteMap),
        ], 201);
    }

    public function updateBar(UpdateSiteMapConeBarRequest $request, SiteMap $siteMap, SiteMapConeBar $siteMapConeBar): JsonResponse
    {
        $this->authorize('update', $siteMap);

        $bar = $this->coneService->updateBar($siteMap, $siteMapConeBar, $request->validated(), $request->user()?->id);

        return response()->json([
            'success' => true,
            'bar' => $bar,
            'summary' => $this->coneService->getSummaryArray($siteMap),
        ]);
    }

    public function destroyBar(Request $request, SiteMap $siteMap, SiteMapConeBar $siteMapConeBar): JsonResponse
    {
        $this->authorize('update', $siteMap);

        $this->coneService->deleteBar($siteMap, $siteMapConeBar, $request->user()?->id);

        return response()->json([
            'success' => true,
            'summary' => $this->coneService->getSummaryArray($siteMap),
        ]);
    }

    public function storeBarricade(StoreSiteMapConeBarricadeRequest $request, SiteMap $siteMap): JsonResponse
    {
        $this->authorize('update', $siteMap);

        $barricade = $this->coneService->createBarricade($siteMap, $request->validated(), $request->user()?->id);

        return response()->json([
            'success' => true,
            'barricade' => $barricade,
            'summary' => $this->coneService->getSummaryArray($siteMap),
        ], 201);
    }

    public function updateBarricade(
        UpdateSiteMapConeBarricadeRequest $request,
        SiteMap $siteMap,
        SiteMapBarricade $siteMapBarricade
    ): JsonResponse {
        $this->authorize('update', $siteMap);

        $barricade = $this->coneService->updateBarricade($siteMap, $siteMapBarricade, $request->validated(), $request->user()?->id);

        return response()->json([
            'success' => true,
            'barricade' => $barricade,
            'summary' => $this->coneService->getSummaryArray($siteMap),
        ]);
    }

    public function bulkUpdateBarricades(BulkUpdateSiteMapBarricadesRequest $request, SiteMap $siteMap): JsonResponse
    {
        $this->authorize('update', $siteMap);

        $barricades = $this->coneService->bulkUpdateBarricades($siteMap, $request->validated('items'), $request->user()?->id);

        return response()->json([
            'success' => true,
            'barricades' => $barricades->values()->all(),
            'summary' => $this->coneService->getSummaryArray($siteMap),
        ]);
    }

    public function destroyBarricade(Request $request, SiteMap $siteMap, SiteMapBarricade $siteMapBarricade): JsonResponse
    {
        $this->authorize('update', $siteMap);

        $this->coneService->deleteBarricade($siteMap, $siteMapBarricade, $request->user()?->id);

        return response()->json([
            'success' => true,
            'summary' => $this->coneService->getSummaryArray($siteMap),
        ]);
    }
}
