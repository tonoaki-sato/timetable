<?php

namespace App\Actions\Timetable;

use App\Models\Timetable;
use App\Models\TimetableTask;
use App\Repositories\Contracts\TimetableLaneRepositoryInterface;
use App\Repositories\Contracts\TimetableTaskRepositoryInterface;
use App\Services\PdfService;
use App\Services\TimetableGridService;
use App\Support\TimeSlotHelper;
use Illuminate\Http\Response;
use Illuminate\View\View;

class DownloadTimetableMatrixPdfAction
{
    public function __construct(
        protected PdfService $pdfService,
        protected TimetableGridService $gridService,
        protected TimetableLaneRepositoryInterface $timetableLaneRepository,
        protected TimetableTaskRepositoryInterface $taskRepository
    ) {}

    /**
     * 進行表マトリクスPDFダウンロードを実行
     *
     * @param  array<int, int>|null  $laneIds
     */
    public function execute(Timetable $timetable, ?array $laneIds = null, string $timeSlotMode = 'grouped'): Response
    {
        $viewData = $this->buildViewData($timetable, $laneIds, $timeSlotMode);

        $sanitizedName = preg_replace('/[^\p{L}\p{N}_-]+/u', '_', $timetable->name);
        $filename = "timetable_matrix_{$sanitizedName}_".now()->format('Ymd_His').'.pdf';

        return $this->pdfService->download(
            'pdf.timetable_matrix',
            $viewData,
            $filename,
            'landscape'
        );
    }

    /**
     * ブラウザでのHTMLプレビュー表示
     *
     * @param  array<int, int>|null  $laneIds
     */
    public function preview(Timetable $timetable, ?array $laneIds = null, string $timeSlotMode = 'grouped'): View
    {
        $viewData = $this->buildViewData($timetable, $laneIds, $timeSlotMode);
        $viewData['japaneseFontPath'] = $this->pdfService->getJapaneseFontPath();

        return view('pdf.timetable_matrix', $viewData);
    }

    /**
     * PDFおよびプレビュー用のビューデータを生成
     *
     * @param  array<int, int>|null  $laneIds
     * @return array<string, mixed>
     */
    public function buildViewData(Timetable $timetable, ?array $laneIds = null, string $timeSlotMode = 'grouped'): array
    {
        $timeSlotMode = $timeSlotMode === 'expanded' ? 'expanded' : 'grouped';
        $lanes = $this->timetableLaneRepository->getOrderedWithLeadForTimetable($timetable, $laneIds);
        $tasks = $this->taskRepository->getWithAssignmentsAndLaneByTimetableId($timetable->id);

        $tasksByLane = [];
        foreach ($lanes as $lane) {
            $tasksByLane[$lane->id] = $tasks->filter(function (TimetableTask $t) use ($lane): bool {
                return $t->timetable_lane_id === $lane->id;
            })->values();
        }

        $timeSlots = TimeSlotHelper::generateForTimetable($timetable);
        $columns = $this->gridService->buildMatrixColumns($lanes, $tasksByLane, $timeSlotMode);
        $groupHeaders = $this->gridService->buildGroupHeaders($columns);
        $hasTwoTierHeader = collect($columns)->contains(fn ($col): bool => $col->hasGroupSpan);
        $grid = $this->gridService->buildPdfMatrixGrid($timeSlots, $columns, $tasksByLane);

        $dateLabel = '1日目';
        $dateTheme = 'day1';
        if (str_contains($timetable->name, '2日目')) {
            $dateLabel = '2日目';
            $dateTheme = 'day2';
        } elseif (str_contains($timetable->name, '1日目')) {
            $dateLabel = '1日目';
            $dateTheme = 'day1';
        } else {
            $dateLabel = $timetable->name;
            $dateTheme = 'day1';
        }

        return [
            'timetable' => $timetable,
            'lanes' => $lanes,
            'columns' => $columns,
            'groupHeaders' => $groupHeaders,
            'hasTwoTierHeader' => $hasTwoTierHeader,
            'timeSlotMode' => $timeSlotMode,
            'timeSlots' => $timeSlots,
            'grid' => $grid,
            'hasRoad' => $timetable->hasRoadPeriods(),
            'hasFestival' => $timetable->hasFestivalPeriods(),
            'dateLabel' => $dateLabel,
            'dateTheme' => $dateTheme,
            'title' => '当日タイムテーブル',
        ];
    }
}
