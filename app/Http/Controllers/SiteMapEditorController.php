<?php

namespace App\Http\Controllers;

use App\Actions\SiteMap\DownloadSiteMapPdfAction;
use App\Enums\SiteMapShape;
use App\Http\Requests\UpdateTimetableSiteBaseMapRequest;
use App\Models\SiteBaseMap;
use App\Models\SiteMapPlacement;
use App\Models\Timetable;
use App\Services\SiteMapEditorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\View\View;

class SiteMapEditorController extends Controller
{
    public function __construct(
        protected SiteMapEditorService $editorService,
        protected DownloadSiteMapPdfAction $downloadPdfAction,
    ) {}

    /**
     * 会場図面エディタ画面の表示
     */
    public function editor(Timetable $timetable): View
    {
        $this->authorize('viewAny', SiteMapPlacement::class);

        $editorData = $this->editorService->getEditorData($timetable);

        return view('site_maps.editor', [
            'timetable' => $timetable,
            'editorData' => $editorData,
            'siteBaseMap' => $editorData->siteBaseMap,
            'availableBaseMaps' => $editorData->availableBaseMaps,
            'shapesMeta' => $editorData->shapesMeta,
            'selectableShapes' => SiteMapShape::selectableCases(),
            'placements' => $editorData->placements,
            'serializedPlacements' => $editorData->serializedPlacements,
            'masters' => $editorData->masters,
            'areas' => $editorData->areas,
            'mastersMeta' => $editorData->mastersMeta,
        ]);
    }

    /**
     * 運行情報で使用する白地図マスターの切り替え
     */
    public function updateBaseMap(UpdateTimetableSiteBaseMapRequest $request, Timetable $timetable): JsonResponse
    {
        $this->authorize('update', SiteBaseMap::class);

        $baseMap = $this->editorService->switchTimetableBaseMapById(
            $timetable,
            (int) $request->validated('site_base_map_id')
        );

        return response()->json([
            'success' => true,
            'message' => "使用白地図を「{$baseMap->name}」に切り替えました。",
            'site_base_map' => $baseMap,
        ]);
    }

    /**
     * A3 1/400 ベクターPDF 出力
     */
    public function exportPdf(Timetable $timetable): Response
    {
        $this->authorize('viewAny', SiteMapPlacement::class);

        return $this->downloadPdfAction->execute($timetable);
    }
}
