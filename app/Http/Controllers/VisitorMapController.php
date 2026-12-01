<?php

namespace App\Http\Controllers;

use App\Actions\VisitorMap\CloneVisitorMapAction;
use App\Actions\VisitorMap\DownloadVisitorMapPdfAction;
use App\DTOs\VisitorMap\VisitorMapEditorDataDTO;
use App\Http\Requests\VisitorMap\StoreVisitorMapRequest;
use App\Http\Requests\VisitorMap\UpdateVisitorBaseMapRequest;
use App\Http\Requests\VisitorMap\UpdateVisitorMapRequest;
use App\Models\Timetable;
use App\Models\VisitorMap;
use App\Repositories\Contracts\VisitorMapRepositoryInterface;
use App\Services\VisitorMap\VisitorMapPrintLayoutCalculator;
use App\Services\VisitorMapService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class VisitorMapController extends Controller
{
    public function __construct(
        protected VisitorMapService $visitorMapService,
        protected VisitorMapRepositoryInterface $repository,
        protected VisitorMapPrintLayoutCalculator $layoutCalculator,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', VisitorMap::class);

        $editionId = $request->filled('festival_edition_id') ? (int) $request->input('festival_edition_id') : null;
        $status = $request->filled('status') ? (string) $request->input('status') : null;

        return view('visitor_maps.index', $this->visitorMapService->getIndexViewData($editionId, $status));
    }

    public function store(StoreVisitorMapRequest $request): RedirectResponse
    {
        $this->authorize('create', VisitorMap::class);

        $map = $this->visitorMapService->createMap($request->validated(), $request->user());

        return redirect()
            ->route('visitor-maps.editor', $map)
            ->with('status', "来場者マップ「{$map->title}」を作成しました。");
    }

    public function update(UpdateVisitorMapRequest $request, VisitorMap $visitorMap): RedirectResponse|JsonResponse
    {
        $this->authorize('update', $visitorMap);

        $updated = $this->visitorMapService->updateMapSettings($visitorMap, $request->validated());

        if ($request->wantsJson()) {
            $loaded = $this->repository->loadEditorAggregate($updated);

            return response()->json([
                'success' => true,
                'message' => 'マップ設定を更新しました。',
                'data' => VisitorMapEditorDataDTO::fromModel($loaded)->toArray(),
            ]);
        }

        return redirect()
            ->back()
            ->with('status', "マップ「{$updated->title}」を更新しました。");
    }

    public function destroy(VisitorMap $visitorMap): RedirectResponse
    {
        $this->authorize('delete', $visitorMap);

        $title = $visitorMap->title;
        $this->visitorMapService->deleteMap($visitorMap);

        return redirect()
            ->route('visitor-maps.index')
            ->with('status', "来場者マップ「{$title}」を削除しました。");
    }

    public function clone(Request $request, VisitorMap $visitorMap, CloneVisitorMapAction $action): RedirectResponse
    {
        $this->authorize('create', VisitorMap::class);

        $cloned = $action->execute($visitorMap, $request->user());

        return redirect()
            ->route('visitor-maps.index', ['festival_edition_id' => $cloned->festival_edition_id])
            ->with('status', "「{$cloned->title}」を作成しました。");
    }

    public function updateBaseMap(UpdateVisitorBaseMapRequest $request, VisitorMap $visitorMap): JsonResponse|RedirectResponse
    {
        $this->authorize('update', $visitorMap);

        try {
            $updated = $this->visitorMapService->updateBaseMapAndMascots(
                visitorMap: $visitorMap,
                data: $request->validated(),
                northBaseMapFile: $request->file('north_base_map_file'),
                southBaseMapFile: $request->file('south_base_map_file'),
                northEmblemFile: $request->file('north_emblem_file'),
                southEmblemFile: $request->file('south_emblem_file'),
            );

            $loaded = $this->repository->loadEditorAggregate($updated);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'ベースマップ・キャラクター画像を更新しました。',
                    'data' => VisitorMapEditorDataDTO::fromModel($loaded)->toArray(),
                ]);
            }

            return redirect()->back()->with('status', 'ベースマップ設定を更新しました。');
        } catch (DomainException $e) {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }

            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function editor(VisitorMap $visitorMap): View
    {
        $this->authorize('view', $visitorMap);

        $loaded = $this->repository->loadEditorAggregate($visitorMap);
        $timetables = Timetable::query()
            ->where('festival_edition_id', $loaded->festival_edition_id)
            ->orderBy('target_date')
            ->get();

        return view('visitor_maps.editor', [
            'visitorMap' => $loaded,
            'editorData' => VisitorMapEditorDataDTO::fromModel($loaded)->toArray(),
            'timetables' => $timetables,
        ]);
    }

    public function preview(VisitorMap $visitorMap): View
    {
        $this->authorize('view', $visitorMap);

        $loaded = $this->repository->loadEditorAggregate($visitorMap);
        $printLayout = $this->layoutCalculator->calculate($loaded);

        return view('visitor_maps.preview', [
            'visitorMap' => $loaded,
            'editorData' => VisitorMapEditorDataDTO::fromModel($loaded)->toArray(),
            'printLayout' => $printLayout->toArray(),
        ]);
    }

    public function pdf(VisitorMap $visitorMap, DownloadVisitorMapPdfAction $action): Response
    {
        $this->authorize('view', $visitorMap);

        $result = $action->execute($visitorMap);

        return response($result['binary'], 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$result['filename'].'"',
        ]);
    }
}
