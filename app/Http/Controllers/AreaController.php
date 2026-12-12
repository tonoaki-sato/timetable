<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReorderAreasRequest;
use App\Http\Requests\StoreAreaRequest;
use App\Http\Requests\UpdateAreaRequest;
use App\Models\Area;
use App\Services\AreaService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AreaController extends Controller
{
    public function __construct(
        protected AreaService $areaService,
    ) {}

    /**
     * エリアマスター一覧画面の表示
     */
    public function index(Request $request): View|JsonResponse
    {
        $this->authorize('viewAny', Area::class);

        $viewData = $this->areaService->getIndexViewData();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'areas' => $viewData['areas'],
            ]);
        }

        return view('areas.index', $viewData);
    }

    /**
     * エリアの新規登録処理
     */
    public function store(StoreAreaRequest $request): RedirectResponse|JsonResponse
    {
        $this->authorize('create', Area::class);

        $area = $this->areaService->create($request->validated());

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "エリア「{$area->name}」を登録しました。",
                'area' => $area,
            ]);
        }

        return redirect()->route('areas.index')
            ->with('status', "エリア「{$area->name}」を登録しました。");
    }

    /**
     * エリアの更新処理
     */
    public function update(UpdateAreaRequest $request, Area $area): RedirectResponse|JsonResponse
    {
        $this->authorize('update', $area);

        $updated = $this->areaService->update($area, $request->validated());

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "エリア「{$updated->name}」を更新しました。",
                'area' => $updated,
            ]);
        }

        return redirect()->route('areas.index')
            ->with('status', "エリア「{$updated->name}」を更新しました。");
    }

    /**
     * エリアの削除処理
     */
    public function destroy(Request $request, Area $area): RedirectResponse|JsonResponse
    {
        $this->authorize('delete', $area);

        $name = $area->name;

        try {
            $this->areaService->delete($area);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => "エリア「{$name}」を削除しました。",
                ]);
            }

            return redirect()->route('areas.index')
                ->with('status', "エリア「{$name}」を削除しました。");
        } catch (DomainException $e) {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }

            return redirect()->route('areas.index')
                ->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * エリアの表示順一括更新（ドラッグ＆ドロップ用）
     */
    public function reorder(ReorderAreasRequest $request): JsonResponse
    {
        $this->authorize('update', Area::class);

        $this->areaService->reorder($request->validated('area_ids'));

        return response()->json([
            'success' => true,
            'message' => 'エリアの表示順を更新しました。',
        ]);
    }
}
