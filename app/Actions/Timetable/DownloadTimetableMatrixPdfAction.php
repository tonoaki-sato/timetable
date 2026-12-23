<?php

namespace App\Actions\Timetable;

use App\Models\Task;
use App\Models\Timetable;
use App\Repositories\Contracts\EditionSectionRepositoryInterface;
use App\Repositories\Contracts\SectionRepositoryInterface;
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
        protected SectionRepositoryInterface $sectionRepository,
        protected EditionSectionRepositoryInterface $editionSectionRepository,
        protected TaskRepositoryInterface $taskRepository,
    ) {}

    /**
     * 進行表マトリクスPDFダウンロードを実行
     *
     * @param  array<int, int>|null  $sectionIds
     */
    public function execute(
        Timetable $timetable,
        ?array $sectionIds = null,
        string $timeSlotMode = 'grouped',
        bool $showAllSections = false,
    ): Response {
        $viewData = $this->buildViewData($timetable, $sectionIds, $timeSlotMode, $showAllSections);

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
     * @param  array<int, int>|null  $sectionIds
     */
    public function preview(
        Timetable $timetable,
        ?array $sectionIds = null,
        string $timeSlotMode = 'grouped',
        bool $showAllSections = false,
    ): View {
        $viewData = $this->buildViewData($timetable, $sectionIds, $timeSlotMode, $showAllSections);
        $viewData['japaneseFontPath'] = $this->pdfService->getJapaneseFontPath();

        return view('pdf.timetable_matrix', $viewData);
    }

    /**
     * PDFおよびプレビュー用のビューデータを生成
     *
     * @param  array<int, int>|null  $sectionIds
     * @return array<string, mixed>
     */
    public function buildViewData(
        Timetable $timetable,
        ?array $sectionIds = null,
        string $timeSlotMode = 'grouped',
        bool $showAllSections = false,
    ): array {
        $timeSlotMode = $timeSlotMode === 'expanded' ? 'expanded' : 'grouped';
        $tasks = $timetable->target_date !== null
            ? $this->taskRepository->getOverlappingDate($timetable->target_date)
            : collect();

        $editionSectionsBySectionId = [];
        if ($timetable->festivalEdition !== null) {
            foreach ($this->editionSectionRepository->getForEdition($timetable->festivalEdition) as $el) {
                $editionSectionsBySectionId[(int) $el->section_id] = $el;
            }
        }

        if ($sectionIds !== null && $sectionIds !== []) {
            $sections = $this->sectionRepository->findByIdsWithParent($sectionIds);
        } else {
            $allActiveSections = $this->sectionRepository->getActiveOrderedWithParent();
            $taskSectionIds = $tasks
                ->map(static fn (Task $t): ?int => $t->taskGroup?->section_id !== null ? (int) $t->taskGroup->section_id : null)
                ->filter(static fn (?int $id): bool => $id !== null)
                ->unique()
                ->values()
                ->all();
            $sections = $this->gridService->resolveDisplaySections($allActiveSections, $taskSectionIds, $showAllSections)['sections'];
        }

        $tasksBySectionId = [];
        foreach ($sections as $section) {
            $tasksBySectionId[(int) $section->id] = $tasks->filter(
                static fn (Task $t): bool => $t->taskGroup?->section_id !== null
                    && (int) $t->taskGroup->section_id === (int) $section->id
            )->values();
        }

        $timeSlots = TimeSlotHelper::generateForTimetable($timetable);
        $columns = $this->gridService->buildMatrixColumns($sections, $tasksBySectionId, $editionSectionsBySectionId, $timeSlotMode);
        $groupHeaders = $this->gridService->buildGroupHeaders($columns);
        $hasTwoTierHeader = collect($columns)->contains(fn ($col): bool => $col->hasGroupSpan);
        $grid = $this->gridService->buildPdfMatrixGrid($timeSlots, $columns, $tasksBySectionId, $timetable->target_date);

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
            'sections' => $sections,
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
