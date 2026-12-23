<?php

namespace App\Actions\Timetable;

use App\Models\Task;
use App\Models\Timetable;
use App\Repositories\Contracts\EditionLaneRepositoryInterface;
use App\Repositories\Contracts\LaneRepositoryInterface;
use App\Repositories\Contracts\TaskRepositoryInterface;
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
        protected LaneRepositoryInterface $laneRepository,
        protected EditionLaneRepositoryInterface $editionLaneRepository,
        protected TaskRepositoryInterface $taskRepository,
    ) {}

    /**
     * 進行表マトリクスPDFダウンロードを実行
     *
     * @param  array<int, int>|null  $laneIds
     */
    public function execute(
        Timetable $timetable,
        ?array $laneIds = null,
        string $timeSlotMode = 'grouped',
        bool $showAllLanes = false,
    ): Response {
        $viewData = $this->buildViewData($timetable, $laneIds, $timeSlotMode, $showAllLanes);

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
    public function preview(
        Timetable $timetable,
        ?array $laneIds = null,
        string $timeSlotMode = 'grouped',
        bool $showAllLanes = false,
    ): View {
        $viewData = $this->buildViewData($timetable, $laneIds, $timeSlotMode, $showAllLanes);
        $viewData['japaneseFontPath'] = $this->pdfService->getJapaneseFontPath();

        return view('pdf.timetable_matrix', $viewData);
    }

    /**
     * PDFおよびプレビュー用のビューデータを生成
     *
     * @param  array<int, int>|null  $laneIds
     * @return array<string, mixed>
     */
    public function buildViewData(
        Timetable $timetable,
        ?array $laneIds = null,
        string $timeSlotMode = 'grouped',
        bool $showAllLanes = false,
    ): array {
        $timeSlotMode = $timeSlotMode === 'expanded' ? 'expanded' : 'grouped';
        $tasks = $timetable->target_date !== null
            ? $this->taskRepository->getOverlappingDate($timetable->target_date)
            : collect();

        $editionLanesByLaneId = [];
        if ($timetable->festivalEdition !== null) {
            foreach ($this->editionLaneRepository->getForEdition($timetable->festivalEdition) as $el) {
                $editionLanesByLaneId[(int) $el->lane_id] = $el;
            }
        }

        if ($laneIds !== null && $laneIds !== []) {
            $lanes = $this->laneRepository->findByIdsWithParent($laneIds);
        } else {
            $allActiveLanes = $this->laneRepository->getActiveOrderedWithParent();
            $taskLaneIds = $tasks
                ->map(static fn (Task $t): ?int => $t->taskGroup?->lane_id !== null ? (int) $t->taskGroup->lane_id : null)
                ->filter(static fn (?int $id): bool => $id !== null)
                ->unique()
                ->values()
                ->all();
            $lanes = $this->gridService->resolveDisplayLanes($allActiveLanes, $taskLaneIds, $showAllLanes)['lanes'];
        }

        $tasksByLaneId = [];
        foreach ($lanes as $lane) {
            $tasksByLaneId[(int) $lane->id] = $tasks->filter(
                static fn (Task $t): bool => $t->taskGroup?->lane_id !== null
                    && (int) $t->taskGroup->lane_id === (int) $lane->id
            )->values();
        }

        $timeSlots = TimeSlotHelper::generateForTimetable($timetable);
        $columns = $this->gridService->buildMatrixColumns($lanes, $tasksByLaneId, $editionLanesByLaneId, $timeSlotMode);
        $groupHeaders = $this->gridService->buildGroupHeaders($columns);
        $hasTwoTierHeader = collect($columns)->contains(fn ($col): bool => $col->hasGroupSpan);
        $grid = $this->gridService->buildPdfMatrixGrid($timeSlots, $columns, $tasksByLaneId, $timetable->target_date);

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
