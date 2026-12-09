<?php

namespace App\Http\Controllers;

use App\Actions\Lane\DownloadLaneRollCallPdfAction;
use App\Actions\Timetable\DownloadTimetableAssignmentsPdfAction;
use App\Actions\Timetable\DownloadTimetableMatrixPdfAction;
use App\Http\Requests\PrintTimetableMatrixRequest;
use App\Models\Timetable;
use App\Models\TimetableLane;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class TimetablePrintController extends Controller
{
    public function __construct(
        protected DownloadTimetableAssignmentsPdfAction $downloadAssignmentsPdfAction,
        protected DownloadTimetableMatrixPdfAction $downloadMatrixPdfAction,
        protected DownloadLaneRollCallPdfAction $downloadRollCallPdfAction,
    ) {}

    /**
     * 運行日別 人員配置一覧表PDFダウンロード（またはプレビュー表示）
     */
    public function printAssignments(Timetable $timetable, Request $request): Response|View
    {
        $this->authorize('view', $timetable);

        // プレビュー指定時はHTMLプレビュー画面を表示
        if ($request->boolean('preview')) {
            return view('timetables.print_assignments', $this->downloadAssignmentsPdfAction->buildViewData($timetable));
        }

        return $this->downloadAssignmentsPdfAction->execute($timetable);
    }

    /**
     * 運行日別 進行表（当日タイムテーブル）PDFダウンロード（またはプレビュー表示）
     */
    public function printMatrix(Timetable $timetable, PrintTimetableMatrixRequest $request): Response|View
    {
        $this->authorize('view', $timetable);

        $laneIds = $request->laneIds();
        $timeSlotMode = $request->timeSlotMode();

        if ($request->boolean('preview')) {
            return $this->downloadMatrixPdfAction->preview($timetable, $laneIds, $timeSlotMode);
        }

        return $this->downloadMatrixPdfAction->execute($timetable, $laneIds, $timeSlotMode);
    }

    /**
     * 運行日内の全担当班 現場点呼表PDF一括ダウンロード（1班1ページ）
     */
    public function printRollCall(Timetable $timetable): Response
    {
        $this->authorize('view', $timetable);

        return $this->downloadRollCallPdfAction->executeForTimetable($timetable);
    }

    /**
     * 指定担当班の現場点呼表PDFダウンロード
     */
    public function printLaneRollCall(Timetable $timetable, TimetableLane $timetableLane): Response
    {
        $this->authorize('view', $timetable);

        if ((int) $timetableLane->timetable_id !== (int) $timetable->id) {
            abort(404);
        }

        return $this->downloadRollCallPdfAction->executeForLane($timetableLane, includeChildren: false);
    }
}
