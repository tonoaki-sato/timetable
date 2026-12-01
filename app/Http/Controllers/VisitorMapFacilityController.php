<?php

namespace App\Http\Controllers;

use App\DTOs\VisitorMap\VisitorMapEditorDataDTO;
use App\Http\Requests\VisitorMap\StoreVisitorMapFacilityRequest;
use App\Http\Requests\VisitorMap\UpdateVisitorMapFacilityRequest;
use App\Models\VisitorMap;
use App\Models\VisitorMapFacility;
use App\Repositories\Contracts\VisitorMapRepositoryInterface;
use App\Services\VisitorMapFacilityService;
use Illuminate\Http\JsonResponse;

class VisitorMapFacilityController extends Controller
{
    public function __construct(
        protected VisitorMapFacilityService $facilityService,
        protected VisitorMapRepositoryInterface $repository,
    ) {}

    public function store(StoreVisitorMapFacilityRequest $request, VisitorMap $visitorMap): JsonResponse
    {
        $this->authorize('update', $visitorMap);

        $facility = $this->facilityService->createFacility($visitorMap, $request->validated());
        $loaded = $this->repository->loadEditorAggregate($visitorMap);

        return response()->json([
            'success' => true,
            'facility_id' => $facility->id,
            'data' => VisitorMapEditorDataDTO::fromModel($loaded)->toArray(),
        ], 201);
    }

    public function update(UpdateVisitorMapFacilityRequest $request, VisitorMap $visitorMap, VisitorMapFacility $facility): JsonResponse
    {
        $this->authorize('update', $visitorMap);
        abort_unless($facility->visitor_map_id === $visitorMap->id, 404);

        $this->facilityService->updateFacility($facility, $request->validated());
        $loaded = $this->repository->loadEditorAggregate($visitorMap);

        return response()->json([
            'success' => true,
            'data' => VisitorMapEditorDataDTO::fromModel($loaded)->toArray(),
        ]);
    }

    public function destroy(VisitorMap $visitorMap, VisitorMapFacility $facility): JsonResponse
    {
        $this->authorize('update', $visitorMap);
        abort_unless($facility->visitor_map_id === $visitorMap->id, 404);

        $this->facilityService->deleteFacility($facility);
        $loaded = $this->repository->loadEditorAggregate($visitorMap);

        return response()->json([
            'success' => true,
            'data' => VisitorMapEditorDataDTO::fromModel($loaded)->toArray(),
        ]);
    }
}
