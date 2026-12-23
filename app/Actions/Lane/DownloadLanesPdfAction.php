<?php

namespace App\Actions\Lane;

use App\DTOs\Lane\LaneListPrintDataDTO;
use App\DTOs\Lane\LanePrintRowDTO;
use App\Models\FestivalEdition;
use App\Presenters\LanePresenter;
use App\Repositories\Contracts\EditionLaneRepositoryInterface;
use App\Services\EditionLaneService;
use App\Services\PdfService;
use Dompdf\Frame;
use Dompdf\Frame\FrameTreeIterator;
use Dompdf\FrameDecorator\TableCell;
use Illuminate\Http\Response;

/**
 * 開催回次別 担当班体制一覧 A4横PDFダウンロードを実行するアクション
 */
class DownloadLanesPdfAction
{
    public function __construct(
        protected PdfService $pdfService,
        protected EditionLaneRepositoryInterface $editionLaneRepository,
    ) {}

    /**
     * 担当班体制一覧PDFダウンロードを実行
     */
    public function execute(FestivalEdition $edition): Response
    {
        $printData = $this->buildPrintData($edition);

        $sanitizedName = preg_replace('/[^\p{L}\p{N}_-]+/u', '_', $edition->name) ?? 'edition';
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
     * 担当班体制一覧PDF用の表示データDTOを構築
     */
    public function buildPrintData(FestivalEdition $edition): LaneListPrintDataDTO
    {
        $rawLanes = $this->editionLaneRepository->getForEditionPrint($edition);
        $lanes = EditionLaneService::orderIntoTree($rawLanes);
        $laneIdsInList = $lanes->pluck('lane_id')->map(static fn ($id): int => (int) $id)->all();

        $rows = [];
        $parentSeq = 0;
        $childSeqByParent = [];
        $parentCount = 0;
        $childCount = 0;
        $fullDayCount = 0;
        $timeSlotCount = 0;

        foreach ($lanes as $index => $editionLane) {
            $hasLead = $editionLane->leadStaff !== null;
            $parentMasterId = $editionLane->lane?->parent_lane_id;
            $isChild = $parentMasterId !== null && in_array((int) $parentMasterId, $laneIdsInList, true);
            $laneType = $editionLane->lane_type_enum;

            if ($isChild) {
                $childCount++;
                $pId = (int) $parentMasterId;
                $childSeqByParent[$pId] = ($childSeqByParent[$pId] ?? 0) + 1;
                $orderLabel = "{$parentSeq}-{$childSeqByParent[$pId]}";
            } else {
                $parentCount++;
                $parentSeq++;
                $orderLabel = (string) $parentSeq;
            }

            if ($editionLane->isFullDay()) {
                $fullDayCount++;
            } else {
                $timeSlotCount++;
            }

            $colorKey = array_key_exists((string) $editionLane->color, LanePresenter::COLOR_PALETTE_MAP)
                ? (string) $editionLane->color
                : 'slate';

            $assignedStaff = $editionLane->staffAssignments
                ->map(static fn ($assignment) => $assignment->staff)
                ->filter()
                ->unique('id');

            if ($editionLane->lead_staff_id !== null) {
                $assignedStaff = $assignedStaff->reject(fn ($staff) => $staff->id === $editionLane->lead_staff_id);
            }

            $assignedStaffNames = $assignedStaff->pluck('name')->values()->all();
            $leadName = $hasLead
                ? (string) $editionLane->leadStaff->name
                : ($editionLane->isTimeSlot() ? '未設定（任意）' : '未設定');

            $rows[] = new LanePrintRowDTO(
                orderNumber: $index + 1,
                name: $editionLane->name,
                colorKey: $colorKey,
                leadName: $leadName,
                leadAffiliation: (string) ($editionLane->leadStaff?->affiliation ?? ''),
                hasLead: $hasLead,
                description: (string) ($editionLane->description ?? ''),
                assignedStaffNames: $assignedStaffNames,
                orderLabel: $orderLabel,
                isChild: $isChild,
                laneType: $laneType,
                leadRoleLabel: $editionLane->leadRoleLabel(),
            );
        }

        $title = "【担当班体制一覧】{$edition->name}";
        $generatedAt = now()->format('Y/m/d H:i');

        $initialPrintData = new LaneListPrintDataDTO(
            edition: $edition,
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
            edition: $edition,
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
