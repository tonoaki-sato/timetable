<?php

namespace App\Http\Controllers;

use App\Enums\VisitorMap\VisitorCategoryIcon;
use App\Http\Requests\VisitorMap\StoreVisitorMapCategoryRequest;
use App\Http\Requests\VisitorMap\UpdateVisitorMapCategoryRequest;
use App\Models\VisitorMap;
use App\Models\VisitorMapCategory;
use App\Repositories\Contracts\VisitorMapRepositoryInterface;
use Illuminate\Http\JsonResponse;

class VisitorMapCategoryController extends Controller
{
    public function __construct(
        protected VisitorMapRepositoryInterface $repository,
    ) {}

    public function store(StoreVisitorMapCategoryRequest $request, VisitorMap $visitorMap): JsonResponse
    {
        $this->authorize('update', $visitorMap);

        $validated = $request->validated();
        $category = $this->repository->createCategory($visitorMap, [
            'code' => (string) $validated['code'],
            'name' => (string) $validated['name'],
            'color_hex' => (string) $validated['color_hex'],
            'icon_key' => isset($validated['icon_key']) ? VisitorCategoryIcon::from((string) $validated['icon_key']) : VisitorCategoryIcon::Store,
            'display_order' => (int) ($validated['display_order'] ?? 50),
            'is_visible_in_legend' => array_key_exists('is_visible_in_legend', $validated) ? (bool) $validated['is_visible_in_legend'] : true,
        ]);

        return response()->json([
            'success' => true,
            'category' => $category,
        ], 201);
    }

    public function update(UpdateVisitorMapCategoryRequest $request, VisitorMap $visitorMap, VisitorMapCategory $category): JsonResponse
    {
        $this->authorize('update', $visitorMap);
        abort_unless($category->visitor_map_id === $visitorMap->id, 404);

        $validated = $request->validated();
        if (isset($validated['icon_key'])) {
            $validated['icon_key'] = VisitorCategoryIcon::from((string) $validated['icon_key']);
        }

        $updated = $this->repository->updateCategory($category, $validated);

        return response()->json([
            'success' => true,
            'category' => $updated,
        ]);
    }

    public function destroy(VisitorMap $visitorMap, VisitorMapCategory $category): JsonResponse
    {
        $this->authorize('update', $visitorMap);
        abort_unless($category->visitor_map_id === $visitorMap->id, 404);

        $this->repository->deleteCategory($category);

        return response()->json(['success' => true]);
    }
}
