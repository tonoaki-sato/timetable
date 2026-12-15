<?php

namespace App\Http\Controllers;

use App\Http\Requests\SiteMap\ReorderSiteMapLogisticsRoutesRequest;
use App\Http\Requests\SiteMap\StoreSiteMapLogisticsCalloutRequest;
use App\Http\Requests\SiteMap\StoreSiteMapLogisticsPointRequest;
use App\Http\Requests\SiteMap\StoreSiteMapLogisticsRouteRequest;
use App\Http\Requests\SiteMap\SyncSiteMapLogisticsRouteEquipmentsRequest;
use App\Http\Requests\SiteMap\UpdateSiteMapLogisticsCalloutRequest;
use App\Http\Requests\SiteMap\UpdateSiteMapLogisticsPointRequest;
use App\Http\Requests\SiteMap\UpdateSiteMapLogisticsRouteRequest;
use App\Models\SiteMap;
use App\Models\SiteMapLogisticsCallout;
use App\Models\SiteMapLogisticsPoint;
use App\Models\SiteMapLogisticsRoute;
use App\Services\SiteMap\Handlers\LogisticsRouteMapHandler;
use App\Services\SiteMap\SiteMapLogisticsObjectService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SiteMapLogisticsObjectController extends Controller
{
    public function __construct(
        protected SiteMapLogisticsObjectService $logisticsService,
        protected LogisticsRouteMapHandler $handler,
    ) {}

    public function data(SiteMap $siteMap): JsonResponse
    {
        $this->authorize('view', $siteMap);

        try {
            return response()->json([
                'success' => true,
                ...$this->logisticsService->getMapData($siteMap),
            ]);
        } catch (DomainException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function clear(Request $request, SiteMap $siteMap): JsonResponse
    {
        $this->authorize('update', $siteMap);

        try {
            $this->logisticsService->clearAll($siteMap, $request->user()?->id);

            return response()->json(['success' => true]);
        } catch (DomainException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function storeRoute(StoreSiteMapLogisticsRouteRequest $request, SiteMap $siteMap): JsonResponse
    {
        $this->authorize('update', $siteMap);

        try {
            $route = $this->logisticsService->createRoute($siteMap, $request->validated(), $request->user()?->id);

            return response()->json([
                'success' => true,
                'route' => $this->handler->serializeRoute($route),
            ], 201);
        } catch (DomainException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function updateRoute(
        UpdateSiteMapLogisticsRouteRequest $request,
        SiteMap $siteMap,
        SiteMapLogisticsRoute $logisticsRoute
    ): JsonResponse {
        $this->authorize('update', $siteMap);

        try {
            $route = $this->logisticsService->updateRoute($siteMap, $logisticsRoute, $request->validated(), $request->user()?->id);

            return response()->json([
                'success' => true,
                'route' => $this->handler->serializeRoute($route),
            ]);
        } catch (DomainException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function destroyRoute(Request $request, SiteMap $siteMap, SiteMapLogisticsRoute $logisticsRoute): JsonResponse
    {
        $this->authorize('update', $siteMap);

        try {
            $this->logisticsService->deleteRoute($siteMap, $logisticsRoute, $request->user()?->id);

            return response()->json([
                'success' => true,
                ...$this->logisticsService->getMapData($siteMap),
            ]);
        } catch (DomainException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function reorderRoutes(ReorderSiteMapLogisticsRoutesRequest $request, SiteMap $siteMap): JsonResponse
    {
        $this->authorize('update', $siteMap);

        try {
            $orderedIds = array_map(static fn (mixed $id): int => (int) $id, $request->validated('ordered_ids'));
            $routes = $this->logisticsService->reorderRoutes($siteMap, $orderedIds, $request->user()?->id);

            return response()->json([
                'success' => true,
                'routes' => $routes,
            ]);
        } catch (DomainException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function syncRouteEquipments(
        SyncSiteMapLogisticsRouteEquipmentsRequest $request,
        SiteMap $siteMap,
        SiteMapLogisticsRoute $logisticsRoute
    ): JsonResponse {
        $this->authorize('update', $siteMap);

        try {
            $route = $this->logisticsService->syncRouteEquipments(
                $siteMap,
                $logisticsRoute,
                $request->validated('equipments'),
                $request->user()?->id
            );

            return response()->json([
                'success' => true,
                'route' => $this->handler->serializeRoute($route),
            ]);
        } catch (DomainException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function storePoint(StoreSiteMapLogisticsPointRequest $request, SiteMap $siteMap): JsonResponse
    {
        $this->authorize('update', $siteMap);

        try {
            $point = $this->logisticsService->createPoint($siteMap, $request->validated(), $request->user()?->id);

            return response()->json([
                'success' => true,
                'point' => $this->handler->serializePoint($point),
            ], 201);
        } catch (DomainException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function updatePoint(
        UpdateSiteMapLogisticsPointRequest $request,
        SiteMap $siteMap,
        SiteMapLogisticsPoint $logisticsPoint
    ): JsonResponse {
        $this->authorize('update', $siteMap);

        try {
            $point = $this->logisticsService->updatePoint($siteMap, $logisticsPoint, $request->validated(), $request->user()?->id);

            return response()->json([
                'success' => true,
                'point' => $this->handler->serializePoint($point),
            ]);
        } catch (DomainException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function destroyPoint(Request $request, SiteMap $siteMap, SiteMapLogisticsPoint $logisticsPoint): JsonResponse
    {
        $this->authorize('update', $siteMap);

        try {
            $this->logisticsService->deletePoint($siteMap, $logisticsPoint, $request->user()?->id);

            return response()->json(['success' => true]);
        } catch (DomainException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function storeCallout(StoreSiteMapLogisticsCalloutRequest $request, SiteMap $siteMap): JsonResponse
    {
        $this->authorize('update', $siteMap);

        try {
            $callout = $this->logisticsService->createCallout($siteMap, $request->validated(), $request->user()?->id);

            return response()->json([
                'success' => true,
                'callout' => $this->handler->serializeCallout($callout),
            ], 201);
        } catch (DomainException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function updateCallout(
        UpdateSiteMapLogisticsCalloutRequest $request,
        SiteMap $siteMap,
        SiteMapLogisticsCallout $logisticsCallout
    ): JsonResponse {
        $this->authorize('update', $siteMap);

        try {
            $callout = $this->logisticsService->updateCallout($siteMap, $logisticsCallout, $request->validated(), $request->user()?->id);

            return response()->json([
                'success' => true,
                'callout' => $this->handler->serializeCallout($callout),
            ]);
        } catch (DomainException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function destroyCallout(Request $request, SiteMap $siteMap, SiteMapLogisticsCallout $logisticsCallout): JsonResponse
    {
        $this->authorize('update', $siteMap);

        try {
            $this->logisticsService->deleteCallout($siteMap, $logisticsCallout, $request->user()?->id);

            return response()->json(['success' => true]);
        } catch (DomainException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }
}
