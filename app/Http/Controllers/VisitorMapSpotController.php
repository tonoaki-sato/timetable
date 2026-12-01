<?php

namespace App\Http\Controllers;

use App\DTOs\VisitorMap\VisitorMapEditorDataDTO;
use App\Http\Requests\VisitorMap\ReorderVisitorMapSpotsRequest;
use App\Http\Requests\VisitorMap\StoreVisitorMapSpotRequest;
use App\Http\Requests\VisitorMap\SwapVisitorMapSpotPositionsRequest;
use App\Http\Requests\VisitorMap\UpdateVisitorMapSpotRequest;
use App\Models\VisitorMap;
use App\Models\VisitorMapSpot;
use App\Repositories\Contracts\VisitorMapRepositoryInterface;
use App\Services\VisitorMapSpotService;
use Illuminate\Http\JsonResponse;

class VisitorMapSpotController extends Controller
{
    public function __construct(
        protected VisitorMapSpotService $spotService,
        protected VisitorMapRepositoryInterface $repository,
    ) {}

    public function store(StoreVisitorMapSpotRequest $request, VisitorMap $visitorMap): JsonResponse
    {
        $this->authorize('update', $visitorMap);

        $spot = $this->spotService->createSpot($visitorMap, $request->validated());
        $loaded = $this->repository->loadEditorAggregate($visitorMap);

        return response()->json([
            'success' => true,
            'spot_id' => $spot->id,
            'data' => VisitorMapEditorDataDTO::fromModel($loaded)->toArray(),
        ], 201);
    }

    public function update(UpdateVisitorMapSpotRequest $request, VisitorMap $visitorMap, VisitorMapSpot $spot): JsonResponse
    {
        $this->authorize('update', $visitorMap);
        abort_unless($spot->visitor_map_id === $visitorMap->id, 404);

        $this->spotService->updateSpot($spot, $request->validated());
        $loaded = $this->repository->loadEditorAggregate($visitorMap);

        return response()->json([
            'success' => true,
            'data' => VisitorMapEditorDataDTO::fromModel($loaded)->toArray(),
        ]);
    }

    public function destroy(VisitorMap $visitorMap, VisitorMapSpot $spot): JsonResponse
    {
        $this->authorize('update', $visitorMap);
        abort_unless($spot->visitor_map_id === $visitorMap->id, 404);

        $this->spotService->deleteSpot($spot);
        $loaded = $this->repository->loadEditorAggregate($visitorMap);

        return response()->json([
            'success' => true,
            'data' => VisitorMapEditorDataDTO::fromModel($loaded)->toArray(),
        ]);
    }

    public function reorder(ReorderVisitorMapSpotsRequest $request, VisitorMap $visitorMap): JsonResponse
    {
        $this->authorize('update', $visitorMap);

        $validated = $request->validated();
        $spotIds = array_map('intval', $validated['spot_ids']);
        $renumber = array_key_exists('renumber', $validated) ? (bool) $validated['renumber'] : true;

        $this->spotService->reorder($visitorMap, $spotIds, $renumber);
        $loaded = $this->repository->loadEditorAggregate($visitorMap);

        return response()->json([
            'success' => true,
            'data' => VisitorMapEditorDataDTO::fromModel($loaded)->toArray(),
        ]);
    }

    public function swapPositions(SwapVisitorMapSpotPositionsRequest $request, VisitorMap $visitorMap): JsonResponse
    {
        $this->authorize('update', $visitorMap);

        $validated = $request->validated();
        $first = $visitorMap->spots()->findOrFail((int) $validated['first_spot_id']);
        $second = $visitorMap->spots()->findOrFail((int) $validated['second_spot_id']);

        $this->spotService->swapPositions($first, $second);
        $loaded = $this->repository->loadEditorAggregate($visitorMap);

        return response()->json([
            'success' => true,
            'message' => "#{$first->pin_number} と #{$second->pin_number} の位置を入れ替えました。",
            'data' => VisitorMapEditorDataDTO::fromModel($loaded)->toArray(),
        ]);
    }
}
