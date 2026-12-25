<?php

namespace App\Http\Controllers;

use App\Enums\SiteMapType;
use App\Http\Requests\SiteMap\StoreSiteMapCalloutRequest;
use App\Http\Requests\SiteMap\UpdateSiteMapCalloutRequest;
use App\Models\SiteMap;
use App\Models\SiteMapCallout;
use App\Services\SiteMap\SiteMapCalloutService;
use App\Services\SiteMap\SiteMapConeObjectService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SiteMapCalloutController extends Controller
{
    public function __construct(
        protected SiteMapCalloutService $calloutService,
        protected SiteMapConeObjectService $coneService,
    ) {}

    public function store(StoreSiteMapCalloutRequest $request, SiteMap $siteMap): JsonResponse
    {
        $this->authorize('update', $siteMap);

        $callout = $this->calloutService->create($siteMap, $request->validated(), $request->user()?->id);
        $payload = [
            'success' => true,
            'callout' => $callout->presenter()->toApiArray(),
        ];
        if ($siteMap->mapTypeEnum() === SiteMapType::Cone) {
            $payload['summary'] = $this->coneService->getSummaryArray($siteMap);
        }

        return response()->json($payload, 201);
    }

    public function update(
        UpdateSiteMapCalloutRequest $request,
        SiteMap $siteMap,
        SiteMapCallout $callout
    ): JsonResponse {
        $this->authorize('update', $siteMap);

        $updated = $this->calloutService->update($siteMap, $callout, $request->validated(), $request->user()?->id);
        $payload = [
            'success' => true,
            'callout' => $updated->presenter()->toApiArray(),
        ];
        if ($siteMap->mapTypeEnum() === SiteMapType::Cone) {
            $payload['summary'] = $this->coneService->getSummaryArray($siteMap);
        }

        return response()->json($payload);
    }

    public function destroy(Request $request, SiteMap $siteMap, SiteMapCallout $callout): JsonResponse
    {
        $this->authorize('update', $siteMap);

        $this->calloutService->delete($siteMap, $callout, $request->user()?->id);
        $payload = ['success' => true];
        if ($siteMap->mapTypeEnum() === SiteMapType::Cone) {
            $payload['summary'] = $this->coneService->getSummaryArray($siteMap);
        }

        return response()->json($payload);
    }
}
