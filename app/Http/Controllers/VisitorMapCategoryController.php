<?php

namespace App\Http\Controllers;

use App\Http\Requests\VisitorMap\StoreVisitorMapCategoryRequest;
use App\Http\Requests\VisitorMap\UpdateVisitorMapCategoryRequest;
use App\Models\VisitorMap;
use App\Models\VisitorMapCategory;
use App\Services\VisitorMapCategoryService;
use Illuminate\Http\JsonResponse;

class VisitorMapCategoryController extends Controller
{
    public function __construct(
        protected VisitorMapCategoryService $categoryService,
    ) {}

    public function store(StoreVisitorMapCategoryRequest $request, VisitorMap $visitorMap): JsonResponse
    {
        $this->authorize('update', $visitorMap);

        $category = $this->categoryService->create($visitorMap, $request->validated());

        return response()->json([
            'success' => true,
            'category' => $category,
        ], 201);
    }

    public function update(UpdateVisitorMapCategoryRequest $request, VisitorMap $visitorMap, VisitorMapCategory $category): JsonResponse
    {
        $this->authorize('update', $visitorMap);

        $updated = $this->categoryService->update($category, $request->validated());

        return response()->json([
            'success' => true,
            'category' => $updated,
        ]);
    }

    public function destroy(VisitorMap $visitorMap, VisitorMapCategory $category): JsonResponse
    {
        $this->authorize('update', $visitorMap);

        $this->categoryService->delete($category);

        return response()->json(['success' => true]);
    }
}
