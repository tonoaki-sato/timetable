<?php

namespace App\Http\Controllers;

use App\Actions\VisitorMap\CloneVisitorMapAction;
use App\Actions\VisitorMap\DownloadVisitorMapPdfAction;
use App\DTOs\VisitorMap\VisitorMapEditorDataDTO;
use App\Enums\VisitorMap\VisitorBaseMapSource;
use App\Http\Requests\VisitorMap\StoreVisitorMapRequest;
use App\Http\Requests\VisitorMap\UpdateVisitorBaseMapRequest;
use App\Http\Requests\VisitorMap\UpdateVisitorMapRequest;
use App\Models\VisitorMap;
use App\Repositories\Contracts\VisitorMapRepositoryInterface;
use App\Services\VisitorMap\VisitorMapAssetStorage;
use App\Services\VisitorMap\VisitorMapPrintLayoutCalculator;
use App\Services\VisitorMapService;
use App\Services\WorkspaceContextService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class VisitorMapController extends Controller
{
    public function __construct(
        protected VisitorMapService $visitorMapService,
        protected VisitorMapRepositoryInterface $repository,
        protected VisitorMapPrintLayoutCalculator $layoutCalculator,
        protected VisitorMapAssetStorage $assetStorage,
        protected WorkspaceContextService $workspaceContextService,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', VisitorMap::class);

        $selectedEdition = $this->workspaceContextService->resolveEditionForRequest($request);
        $status = $request->filled('status') ? (string) $request->input('status') : null;

        return view('visitor_maps.index', $this->visitorMapService->getIndexViewData($selectedEdition?->id, $status));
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
        $editionId = $visitorMap->festival_edition_id;
        $this->visitorMapService->deleteMap($visitorMap);

        return redirect()
            ->route('visitor-maps.index', array_filter(['festival_edition_id' => $editionId]))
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

        return view('visitor_maps.editor', [
            'visitorMap' => $loaded,
            'editorData' => VisitorMapEditorDataDTO::fromModel($loaded)->toArray(),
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

    /**
     * 来場者マップのカスタムベースマップ／マスコット画像を認証・認可およびCSP付きで配信
     */
    public function asset(VisitorMap $visitorMap, string $slot): BinaryFileResponse
    {
        $this->authorize('view', $visitorMap);

        $relativePath = match ($slot) {
            'north-base' => $visitorMap->base_map_source === VisitorBaseMapSource::CustomUpload && ! empty($visitorMap->custom_base_map_path)
                ? (string) $visitorMap->custom_base_map_path
                : 'maps/visitor/hodogaya_shukuba_north.svg',
            'south-base' => $visitorMap->base_map_source === VisitorBaseMapSource::CustomUpload
                ? (string) ($visitorMap->custom_south_base_map_path ?: $visitorMap->custom_base_map_path ?: 'maps/visitor/hodogaya_shukuba_south.svg')
                : 'maps/visitor/hodogaya_shukuba_south.svg',
            'north-emblem' => ! empty($visitorMap->north_emblem_path)
                ? (string) $visitorMap->north_emblem_path
                : 'maps/visitor/mascots/shukuba_chan.svg',
            'south-emblem' => ! empty($visitorMap->south_emblem_path)
                ? (string) $visitorMap->south_emblem_path
                : 'maps/visitor/mascots/shukuba_kun.svg',
            default => null,
        };

        abort_if($relativePath === null, 404);

        $fullPath = $this->assetStorage->resolveFullPath($relativePath);
        abort_if($fullPath === null || ! is_file($fullPath), 404);

        $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'svg' => 'image/svg+xml; charset=UTF-8',
            'png' => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            default => abort(404),
        };

        $headers = [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=300',
        ];

        if ($ext === 'svg') {
            $headers['Content-Security-Policy'] = "default-src 'none'; style-src 'unsafe-inline'; sandbox";
        }

        return response()->file($fullPath, $headers);
    }
}
