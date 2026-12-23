<?php

namespace App\Http\Controllers;

use App\Actions\Timetable\DownloadTimetableMatrixPdfAction;
use App\Http\Requests\PrintTimetableMatrixRequest;
use App\Models\Timetable;
use Illuminate\Http\Response;
use Illuminate\View\View;

class TimetablePrintController extends Controller
{
    public function __construct(
        protected DownloadTimetableMatrixPdfAction $downloadMatrixPdfAction,
    ) {}

    /**
     * 運行日別 進行表（当日タイムテーブル）PDFダウンロード（またはプレビュー表示）
     */
    public function printMatrix(Timetable $timetable, PrintTimetableMatrixRequest $request): Response|View
    {
        $this->authorize('view', $timetable);

        $laneIds = $request->laneIds();
        $timeSlotMode = $request->timeSlotMode();
        $showAllLanes = $request->showAllLanes();

        if ($request->boolean('preview')) {
            return $this->downloadMatrixPdfAction->preview($timetable, $laneIds, $timeSlotMode, $showAllLanes);
        }

        return $this->downloadMatrixPdfAction->execute($timetable, $laneIds, $timeSlotMode, $showAllLanes);
    }
}
