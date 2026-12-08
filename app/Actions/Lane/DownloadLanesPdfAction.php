<?php

namespace App\Actions\Lane;

use App\DTOs\Lane\LaneListPrintDataDTO;
use App\DTOs\Lane\LanePrintRowDTO;
use App\Models\Timetable;
use App\Presenters\LanePresenter;
use App\Repositories\Contracts\TimetableLaneRepositoryInterface;
use App\Services\PdfService;
use App\Services\TimetableLaneService;
use Dompdf\Frame;
use Dompdf\Frame\FrameTreeIterator;
use Dompdf\FrameDecorator\TableCell;
use Illuminate\Http\Response;

/**
 * 担当班一覧 A4横PDFダウンロードを実行するアクション
 */
class DownloadLanesPdfAction
{
    public function __construct(
        protected PdfService $pdfService,
        protected TimetableLaneRepositoryInterface $timetableLaneRepository
    ) {}

    /**
     * 担当班一覧PDFダウンロードを実行
     */
    public function execute(Timetable $timetable): Response
    {
        $printData = $this->buildPrintData($timetable);

        $sanitizedName = preg_replace('/[^\p{L}\p{N}_-]+/u', '_', $timetable->name) ?? 'timetable';
        $filename = "lanes_{$sanitizedName}_".now()->format('Ymd_His').'.pdf';

        return $this->pdfService->download(
            'pdf.lanes',
            [
                'printData' => $printData,
                'title' => $printData->title,
            ],
            $filename,
            'landscape'
        );
    }

    /**
     * 担当班一覧PDF用の表示データDTOを構築
     */
    public function buildPrintData(Timetable $timetable): LaneListPrintDataDTO
    {
        $rawLanes = $this->timetableLaneRepository->getForTimetablePrint($timetable);
        $lanes = TimetableLaneService::orderIntoTree($rawLanes);
        $laneIdsInList = $lanes->pluck('id')->all();

        $rows = [];
        $parentSeq = 0;
        $childSeqByParent = [];
        $parentCount = 0;
        $childCount = 0;
        $fullDayCount = 0;
        $timeSlotCount = 0;

        foreach ($lanes as $index => $lane) {
            $hasLead = $lane->leadStaff !== null;
            $isChild = $lane->parent_timetable_lane_id !== null
                && in_array($lane->parent_timetable_lane_id, $laneIdsInList, true);
            $laneType = $lane->lane_type_enum;

            if ($isChild) {
                $childCount++;
                $pId = $lane->parent_timetable_lane_id;
                $childSeqByParent[$pId] = ($childSeqByParent[$pId] ?? 0) + 1;
                $orderLabel = "{$parentSeq}-{$childSeqByParent[$pId]}";
            } else {
                $parentCount++;
                $parentSeq++;
                $orderLabel = (string) $parentSeq;
            }

            if ($lane->isFullDay()) {
                $fullDayCount++;
            } else {
                $timeSlotCount++;
            }

            $colorKey = array_key_exists((string) $lane->color, LanePresenter::COLOR_PALETTE_MAP)
                ? (string) $lane->color
                : 'slate';

            $assignedStaff = $lane->fixedStaff
                ->concat($lane->tasks->flatMap(fn ($task) => $task->assignments->pluck('staff')))
                ->filter()
                ->unique('id');

            if ($lane->lead_staff_id !== null) {
                $assignedStaff = $assignedStaff->reject(fn ($staff) => $staff->id === $lane->lead_staff_id);
            }

            $assignedStaffNames = $assignedStaff->pluck('name')->values()->all();
            $leadName = $hasLead
                ? (string) $lane->leadStaff->name
                : ($lane->isTimeSlot() ? '未設定（任意）' : '未設定');

            $rows[] = new LanePrintRowDTO(
                orderNumber: $index + 1,
                name: $lane->name,
                colorKey: $colorKey,
                leadName: $leadName,
                leadAffiliation: (string) ($lane->leadStaff?->affiliation ?? ''),
                hasLead: $hasLead,
                description: (string) ($lane->description ?? ''),
                assignedStaffNames: $assignedStaffNames,
                orderLabel: $orderLabel,
                isChild: $isChild,
                laneType: $laneType,
                leadRoleLabel: $lane->leadRoleLabel(),
            );
        }

        $dateSuffix = $timetable->target_date ? ' ('.$timetable->target_date->format('Y/m/d').')' : '';
        $title = "【担当班一覧】{$timetable->name}{$dateSuffix}";
        $generatedAt = now()->format('Y/m/d H:i');

        $initialPrintData = new LaneListPrintDataDTO(
            timetable: $timetable,
            title: $title,
            generatedAt: $generatedAt,
            totalLanes: $lanes->count(),
            rows: $rows,
            parentCount: $parentCount,
            childCount: $childCount,
            fullDayCount: $fullDayCount,
            timeSlotCount: $timeSlotCount,
        );

        $uniformRowHeightPt = $this->measureUniformRowHeightPt($initialPrintData);

        if ($uniformRowHeightPt === null) {
            return $initialPrintData;
        }

        return new LaneListPrintDataDTO(
            timetable: $timetable,
            title: $title,
            generatedAt: $generatedAt,
            totalLanes: $lanes->count(),
            rows: $rows,
            uniformRowHeightPt: $uniformRowHeightPt,
            parentCount: $parentCount,
            childCount: $childCount,
            fullDayCount: $fullDayCount,
            timeSlotCount: $timeSlotCount,
        );
    }

    /**
     * Dompdfの実描画レイアウトから最も背の高い担当班行のコンテンツ高さを計測し、統一高さ(pt)を算出
     */
    protected function measureUniformRowHeightPt(LaneListPrintDataDTO $printData): ?float
    {
        if ($printData->rows === []) {
            return null;
        }

        $maxContentHeightPt = 0.0;

        $this->pdfService->renderDompdf(
            'pdf.lanes',
            [
                'printData' => $printData,
                'title' => $printData->title,
            ],
            'landscape',
            [
                [
                    'event' => 'begin_page_render',
                    'f' => function (Frame $pageFrame) use (&$maxContentHeightPt): void {
                        foreach (new FrameTreeIterator($pageFrame) as $frame) {
                            if (! $frame instanceof TableCell) {
                                continue;
                            }

                            $parent = $frame->get_parent();
                            if ($parent === null) {
                                continue;
                            }

                            $parentClass = (string) $parent->get_node()->getAttribute('class');
                            if (! str_contains($parentClass, 'lane-row')) {
                                continue;
                            }

                            $cellContentHeight = $frame->get_content_height();
                            if ($cellContentHeight > $maxContentHeightPt) {
                                $maxContentHeightPt = $cellContentHeight;
                            }
                        }
                    },
                ],
            ]
        );

        if ($maxContentHeightPt <= 0.0) {
            return null;
        }

        return ceil($maxContentHeightPt * 100) / 100;
    }
}
