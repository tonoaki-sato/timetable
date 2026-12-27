<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSiteBaseMapRequest;
use App\Http\Requests\UpdateSiteBaseMapRequest;
use App\Models\SiteBaseMap;
use App\Services\SiteBaseMap\SiteBaseMapAssetStorage;
use App\Services\SiteBaseMapService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SiteBaseMapController extends Controller
{
    public function __construct(
        protected SiteBaseMapService $siteBaseMapService,
        protected SiteBaseMapAssetStorage $assetStorage,
    ) {}

    /**
     * 白地図マスター一覧画面の表示
     */
    public function index(Request $request): View|JsonResponse
    {
        $this->authorize('viewAny', SiteBaseMap::class);

        $viewData = $this->siteBaseMapService->getIndexViewData();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'base_maps' => $viewData['baseMaps'],
            ]);
        }

        return view('site_base_maps.index', $viewData);
    }

    /**
     * 白地図マスターの新規登録
     */
    public function store(StoreSiteBaseMapRequest $request): RedirectResponse|JsonResponse
    {
        $this->authorize('create', SiteBaseMap::class);

        try {
            $baseMap = $this->siteBaseMapService->createBaseMap(
                $request->validated(),
                $request->file('svg_file'),
                $request->file('pdf_file')
            );

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => "白地図「{$baseMap->name}」を登録しました。",
                    'base_map' => $baseMap,
                ]);
            }

            return redirect()->route('site-base-maps.index')
                ->with('status', "白地図「{$baseMap->name}」を登録しました。");
        } catch (\DomainException $e) {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }

            return redirect()->route('site-base-maps.index')
                ->withErrors(['error' => $e->getMessage()])
                ->withInput();
        }
    }

    /**
     * 白地図マスターの更新
     */
    public function update(UpdateSiteBaseMapRequest $request, SiteBaseMap $siteBaseMap): RedirectResponse|JsonResponse
    {
        $this->authorize('update', $siteBaseMap);

        try {
            $updated = $this->siteBaseMapService->updateBaseMap(
                $siteBaseMap,
                $request->validated(),
                $request->file('svg_file'),
                $request->file('pdf_file')
            );

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => "白地図「{$updated->name}」を更新しました。",
                    'base_map' => $updated,
                ]);
            }

            return redirect()->route('site-base-maps.index')
                ->with('status', "白地図「{$updated->name}」を更新しました。");
        } catch (\DomainException $e) {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }

            return redirect()->route('site-base-maps.index')
                ->withErrors(['error' => $e->getMessage()])
                ->withInput();
        }
    }

    /**
     * 白地図SVGファイルを認証・認可およびサンドボックスCSP付きで配信
     */
    public function svg(SiteBaseMap $siteBaseMap): BinaryFileResponse
    {
        $this->authorize('view', $siteBaseMap);

        $fullPath = $this->assetStorage->resolveFullPath((string) $siteBaseMap->svg_path);
        abort_if($fullPath === null || ! is_file($fullPath), 404, '指定されたSVG白地図が見つかりません。');

        return response()->file($fullPath, [
            'Content-Type' => 'image/svg+xml; charset=UTF-8',
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; sandbox",
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    /**
     * 白地図PDF原本ファイルを認証・認可およびサンドボックスCSP付きで配信
     */
    public function pdf(SiteBaseMap $siteBaseMap): BinaryFileResponse
    {
        $this->authorize('view', $siteBaseMap);

        abort_if(empty($siteBaseMap->pdf_path), 404, 'PDF原本ファイルが登録されていません。');

        $fullPath = $this->assetStorage->resolveFullPath((string) $siteBaseMap->pdf_path);
        abort_if($fullPath === null || ! is_file($fullPath), 404, '指定されたPDF原本ファイルが見つかりません。');

        $safeFilename = str_replace(['"', '\\', "\r", "\n"], '_', basename($fullPath));

        return response()->file($fullPath, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$safeFilename}\"",
            'Content-Security-Policy' => "default-src 'none'; sandbox",
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    /**
     * 白地図マスターの削除
     */
    public function destroy(Request $request, SiteBaseMap $siteBaseMap): RedirectResponse|JsonResponse
    {
        $this->authorize('delete', $siteBaseMap);

        $name = $siteBaseMap->name;

        try {
            $this->siteBaseMapService->deleteBaseMap($siteBaseMap);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => "白地図「{$name}」を削除しました。",
                ]);
            }

            return redirect()->route('site-base-maps.index')
                ->with('status', "白地図「{$name}」を削除しました。");
        } catch (\DomainException $e) {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }

            return redirect()->route('site-base-maps.index')
                ->withErrors(['error' => $e->getMessage()]);
        }
    }
}
