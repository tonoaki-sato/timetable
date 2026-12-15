<?php

namespace App\Http\Controllers;

use App\Http\Requests\SiteMap\BulkUpdateSiteMapBarricadesRequest;
use App\Http\Requests\SiteMap\BulkUpdateSiteMapConesRequest;
use App\Http\Requests\SiteMap\StoreSiteMapConeBarRequest;
use App\Http\Requests\SiteMap\StoreSiteMapConeBarricadeRequest;
use App\Http\Requests\SiteMap\StoreSiteMapConeCalloutRequest;
use App\Http\Requests\SiteMap\StoreSiteMapConeLineRequest;
use App\Http\Requests\SiteMap\StoreSiteMapConeRequest;
use App\Http\Requests\SiteMap\UpdateSiteMapConeBarRequest;
use App\Http\Requests\SiteMap\UpdateSiteMapConeBarricadeRequest;
use App\Http\Requests\SiteMap\UpdateSiteMapConeCalloutRequest;
use App\Http\Requests\SiteMap\UpdateSiteMapConeRequest;
use App\Models\ConeMapBar;
use App\Models\ConeMapBarricade;
use App\Models\ConeMapCallout;
use App\Models\ConeMapCone;
use App\Models\SiteMap;
use App\Services\SiteMap\SiteMapConeObjectService;
use DomainException;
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

        try {
            return response()->json([
                'success' => true,
                ...$this->coneService->getMapData($siteMap),
            ]);
        } catch (DomainException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function clear(Request $request, SiteMap $siteMap): JsonResponse
    {
        $this->authorize('update', $siteMap);

        try {
            $this->coneService->clearAll($siteMap, $request->user()?->id);

            return response()->json([
                'success' => true,
                'summary' => $this->coneService->getSummaryArray($siteMap),
            ]);
        } catch (DomainException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function storeCone(StoreSiteMapConeRequest $request, SiteMap $siteMap): JsonResponse
    {
        $this->authorize('update', $siteMap);

        try {
            $cone = $this->coneService->createCone($siteMap, $request->validated(), $request->user()?->id);

            return response()->json([
                'success' => true,
                'cone' => $cone,
                'summary' => $this->coneService->getSummaryArray($siteMap),
            ], 201);
        } catch (DomainException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function updateCone(UpdateSiteMapConeRequest $request, SiteMap $siteMap, ConeMapCone $coneMapCone): JsonResponse
    {
        $this->authorize('update', $siteMap);

        try {
            $cone = $this->coneService->updateCone($siteMap, $coneMapCone, $request->validated(), $request->user()?->id);

            return response()->json([
                'success' => true,
                'cone' => $cone,
                'summary' => $this->coneService->getSummaryArray($siteMap),
            ]);
        } catch (DomainException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function bulkUpdateCones(BulkUpdateSiteMapConesRequest $request, SiteMap $siteMap): JsonResponse
    {
        $this->authorize('update', $siteMap);

        try {
            $cones = $this->coneService->bulkUpdateCones($siteMap, $request->validated('items'), $request->user()?->id);

            return response()->json([
                'success' => true,
                'cones' => $cones->values()->all(),
                'summary' => $this->coneService->getSummaryArray($siteMap),
            ]);
        } catch (DomainException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function destroyCone(Request $request, SiteMap $siteMap, ConeMapCone $coneMapCone): JsonResponse
    {
        $this->authorize('update', $siteMap);

        try {
            $result = $this->coneService->deleteCone($siteMap, $coneMapCone, $request->user()?->id);

            return response()->json([
                'success' => true,
                'deleted_bar_ids' => $result['deleted_bar_ids'],
                'summary' => $this->coneService->getSummaryArray($siteMap),
            ]);
        } catch (DomainException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function storeConeLine(StoreSiteMapConeLineRequest $request, SiteMap $siteMap): JsonResponse
    {
        $this->authorize('update', $siteMap);

        try {
            $result = $this->coneService->createConeLine($siteMap, $request->validated(), $request->user()?->id);

            return response()->json([
                'success' => true,
                'cones' => $result['cones'],
                'bars' => $result['bars'],
                'summary' => $this->coneService->getSummaryArray($siteMap),
            ], 201);
        } catch (DomainException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function storeBar(StoreSiteMapConeBarRequest $request, SiteMap $siteMap): JsonResponse
    {
        $this->authorize('update', $siteMap);

        try {
            $bar = $this->coneService->createBar($siteMap, $request->validated(), $request->user()?->id);

            return response()->json([
                'success' => true,
                'bar' => $bar,
                'summary' => $this->coneService->getSummaryArray($siteMap),
            ], 201);
        } catch (DomainException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function updateBar(UpdateSiteMapConeBarRequest $request, SiteMap $siteMap, ConeMapBar $coneMapBar): JsonResponse
    {
        $this->authorize('update', $siteMap);

        try {
            $bar = $this->coneService->updateBar($siteMap, $coneMapBar, $request->validated(), $request->user()?->id);

            return response()->json([
                'success' => true,
                'bar' => $bar,
                'summary' => $this->coneService->getSummaryArray($siteMap),
            ]);
        } catch (DomainException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function destroyBar(Request $request, SiteMap $siteMap, ConeMapBar $coneMapBar): JsonResponse
    {
        $this->authorize('update', $siteMap);

        try {
            $this->coneService->deleteBar($siteMap, $coneMapBar, $request->user()?->id);

            return response()->json([
                'success' => true,
                'summary' => $this->coneService->getSummaryArray($siteMap),
            ]);
        } catch (DomainException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function storeBarricade(StoreSiteMapConeBarricadeRequest $request, SiteMap $siteMap): JsonResponse
    {
        $this->authorize('update', $siteMap);

        try {
            $barricade = $this->coneService->createBarricade($siteMap, $request->validated(), $request->user()?->id);

            return response()->json([
                'success' => true,
                'barricade' => $barricade,
                'summary' => $this->coneService->getSummaryArray($siteMap),
            ], 201);
        } catch (DomainException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function updateBarricade(
        UpdateSiteMapConeBarricadeRequest $request,
        SiteMap $siteMap,
        ConeMapBarricade $coneMapBarricade
    ): JsonResponse {
        $this->authorize('update', $siteMap);

        try {
            $barricade = $this->coneService->updateBarricade($siteMap, $coneMapBarricade, $request->validated(), $request->user()?->id);

            return response()->json([
                'success' => true,
                'barricade' => $barricade,
                'summary' => $this->coneService->getSummaryArray($siteMap),
            ]);
        } catch (DomainException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function bulkUpdateBarricades(BulkUpdateSiteMapBarricadesRequest $request, SiteMap $siteMap): JsonResponse
    {
        $this->authorize('update', $siteMap);

        try {
            $barricades = $this->coneService->bulkUpdateBarricades($siteMap, $request->validated('items'), $request->user()?->id);

            return response()->json([
                'success' => true,
                'barricades' => $barricades->values()->all(),
                'summary' => $this->coneService->getSummaryArray($siteMap),
            ]);
        } catch (DomainException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function destroyBarricade(Request $request, SiteMap $siteMap, ConeMapBarricade $coneMapBarricade): JsonResponse
    {
        $this->authorize('update', $siteMap);

        try {
            $this->coneService->deleteBarricade($siteMap, $coneMapBarricade, $request->user()?->id);

            return response()->json([
                'success' => true,
                'summary' => $this->coneService->getSummaryArray($siteMap),
            ]);
        } catch (DomainException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function storeCallout(StoreSiteMapConeCalloutRequest $request, SiteMap $siteMap): JsonResponse
    {
        $this->authorize('update', $siteMap);

        try {
            $callout = $this->coneService->createCallout($siteMap, $request->validated(), $request->user()?->id);

            return response()->json([
                'success' => true,
                'callout' => $callout,
                'summary' => $this->coneService->getSummaryArray($siteMap),
            ], 201);
        } catch (DomainException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function updateCallout(
        UpdateSiteMapConeCalloutRequest $request,
        SiteMap $siteMap,
        ConeMapCallout $coneMapCallout
    ): JsonResponse {
        $this->authorize('update', $siteMap);

        try {
            $callout = $this->coneService->updateCallout($siteMap, $coneMapCallout, $request->validated(), $request->user()?->id);

            return response()->json([
                'success' => true,
                'callout' => $callout,
                'summary' => $this->coneService->getSummaryArray($siteMap),
            ]);
        } catch (DomainException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function destroyCallout(Request $request, SiteMap $siteMap, ConeMapCallout $coneMapCallout): JsonResponse
    {
        $this->authorize('update', $siteMap);

        try {
            $this->coneService->deleteCallout($siteMap, $coneMapCallout, $request->user()?->id);

            return response()->json([
                'success' => true,
                'summary' => $this->coneService->getSummaryArray($siteMap),
            ]);
        } catch (DomainException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }
}
