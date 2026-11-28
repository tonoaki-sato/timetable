<?php

namespace App\Http\Controllers;

use App\Http\Requests\GlobalSearchRequest;
use App\Services\GlobalSearchService;
use App\Services\WorkspaceContextService;
use Illuminate\Http\JsonResponse;

class GlobalSearchController extends Controller
{
    public function __construct(
        protected GlobalSearchService $globalSearchService,
        protected WorkspaceContextService $workspaceContextService,
    ) {}

    /**
     * システム横断クイック検索API（コマンドパレット対応）
     */
    public function __invoke(GlobalSearchRequest $request): JsonResponse
    {
        $query = (string) ($request->validated('q') ?? '');
        $context = $this->workspaceContextService->resolve($request);

        return response()->json(
            $this->globalSearchService->search($query, $request->user(), 5, $context)
        );
    }
}
