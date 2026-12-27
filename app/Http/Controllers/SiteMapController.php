<?php

namespace App\Http\Controllers;

use App\Actions\SiteMap\DownloadSiteMapPdfAction;
use App\DTOs\SiteMap\SiteMapFilterDTO;
use App\Http\Requests\SiteMap\StoreSiteMapRequest;
use App\Http\Requests\SiteMap\UpdateSiteMapRequest;
use App\Models\SiteMap;
use App\Services\SiteMapService;
use App\Services\WorkspaceContextService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class SiteMapController extends Controller
{
    public function __construct(
        protected SiteMapService $siteMapService,
        protected DownloadSiteMapPdfAction $downloadPdfAction,
        protected WorkspaceContextService $workspaceContextService,
    ) {}

    /**
     * 白地図一覧画面を表示
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', SiteMap::class);

        $selectedEdition = $this->workspaceContextService->resolveEditionForRequest($request);
        $filter = SiteMapFilterDTO::fromArray([
            'festival_edition_id' => $selectedEdition?->id,
            'map_type' => $request->input('map_type'),
        ]);
        $data = $this->siteMapService->getIndexData($filter);

        return view('site_maps.index', [
            'siteMaps' => $selectedEdition !== null ? $data['siteMaps'] : collect(),
            'editions' => $data['editions'],
            'baseMaps' => $data['baseMaps'],
            'selectedEdition' => $selectedEdition,
            'filter' => $filter,
        ]);
    }

    /**
     * 図面基本データを登録（タイトルのみ後から編集可能）
     */
    public function store(StoreSiteMapRequest $request): RedirectResponse
    {
        $this->authorize('create', SiteMap::class);

        $siteMap = $this->siteMapService->create($request->validated(), $request->user()?->id);

        return redirect()
            ->route('site-maps.index', ['festival_edition_id' => $siteMap->festival_edition_id])
            ->with('success', "図面「{$siteMap->title}」を作成しました。");
    }

    /**
     * 図面タイトルのみを更新
     */
    public function update(UpdateSiteMapRequest $request, SiteMap $siteMap): RedirectResponse
    {
        $this->authorize('update', $siteMap);

        $updated = $this->siteMapService->updateTitle(
            $siteMap,
            (string) $request->validated('title'),
            $request->user()?->id
        );

        return redirect()
            ->route('site-maps.index', array_filter([
                'festival_edition_id' => $request->input('festival_edition_id') ?: $siteMap->festival_edition_id,
                'map_type' => $request->input('map_type'),
            ]))
            ->with('success', "図面タイトルを「{$updated->title}」に更新しました。");
    }

    /**
     * 図面を削除（カラーコーン図面時は年次機材必要数も自動再集計）
     */
    public function destroy(Request $request, SiteMap $siteMap): RedirectResponse
    {
        $this->authorize('delete', $siteMap);

        $title = $siteMap->title;
        $editionId = $siteMap->festival_edition_id;
        $this->siteMapService->delete($siteMap, $request->user()?->id);

        return redirect()
            ->route('site-maps.index', array_filter([
                'festival_edition_id' => $request->input('festival_edition_id', $editionId),
                'map_type' => $request->input('map_type'),
            ]))
            ->with('success', "図面「{$title}」を削除しました。");
    }

    /**
     * 統合白地図エディタ画面を表示
     */
    public function editor(SiteMap $siteMap): View
    {
        $this->authorize('view', $siteMap);

        $context = $this->siteMapService->getEditorContext($siteMap);

        return view('site_maps.editor', [
            'siteMap' => $context->siteMap,
            'siteBaseMap' => $context->siteBaseMap,
            'mapType' => $context->mapType,
            'payload' => $context->payload,
        ]);
    }

    /**
     * 大きいサイズの図面表示モーダル用プレビューデータをJSON返却
     */
    public function previewData(SiteMap $siteMap): JsonResponse
    {
        $this->authorize('view', $siteMap);

        return response()->json([
            'success' => true,
            ...$this->siteMapService->getPreviewPayload($siteMap),
        ]);
    }

    /**
     * 最新DBデータからA3ベクターPDFをオンデマンド動的生成してダウンロード返却
     */
    public function pdf(Request $request, SiteMap $siteMap): Response
    {
        $this->authorize('view', $siteMap);

        $options = [
            'enhanced' => $request->boolean('enhanced', true),
            'show_booths' => $request->boolean('show_booths', false),
            'show_eq_badges' => $request->boolean('show_eq_badges', true),
            'phase' => $request->filled('phase') ? (string) $request->input('phase') : null,
        ];

        return $this->downloadPdfAction->execute($siteMap, $options);
    }
}
