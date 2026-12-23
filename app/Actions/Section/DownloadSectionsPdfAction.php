<?php

namespace App\Actions\Section;

use App\DTOs\Section\SectionListPrintDataDTO;
use App\DTOs\Section\SectionPrintRowDTO;
use App\Models\FestivalEdition;
use App\Presenters\SectionPresenter;
use App\Repositories\Contracts\EditionSectionRepositoryInterface;
use App\Services\EditionSectionService;
use App\Services\PdfService;
use Dompdf\Frame;
use Dompdf\Frame\FrameTreeIterator;
use Dompdf\FrameDecorator\TableCell;
use Illuminate\Http\Response;

/**
 * 開催回次別 担当班体制一覧 A4横PDFダウンロードを実行するアクション
 */
class DownloadSectionsPdfAction
{
    public function __construct(
        protected PdfService $pdfService,
        protected EditionSectionRepositoryInterface $editionSectionRepository,
    ) {}

    /**
     * 担当班体制一覧PDFダウンロードを実行
     */
    public function execute(FestivalEdition $edition): Response
    {
        $printData = $this->buildPrintData($edition);

        $sanitizedName = preg_replace('/[^\p{L}\p{N}_-]+/u', '_', $edition->name) ?? 'edition';
        $filename = "sections_{$sanitizedName}_".now()->format('Ymd_His').'.pdf';

        return $this->pdfService->download(
            'pdf.sections',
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
    public function buildPrintData(FestivalEdition $edition): SectionListPrintDataDTO
    {
        $rawSections = $this->editionSectionRepository->getForEditionPrint($edition);
        $sections = EditionSectionService::orderIntoTree($rawSections);
        $sectionIdsInList = $sections->pluck('section_id')->map(static fn ($id): int => (int) $id)->all();

        $rows = [];
        $parentSeq = 0;
        $childSeqByParent = [];
        $parentCount = 0;
        $childCount = 0;
        $fullDayCount = 0;
        $timeSlotCount = 0;

        foreach ($sections as $index => $editionSection) {
            $hasLead = $editionSection->leadStaff !== null;
            $parentMasterId = $editionSection->section?->parent_section_id;
            $isChild = $parentMasterId !== null && in_array((int) $parentMasterId, $sectionIdsInList, true);
            $sectionType = $editionSection->section_type_enum;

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

            if ($editionSection->isFullDay()) {
                $fullDayCount++;
            } else {
                $timeSlotCount++;
            }

            $colorKey = array_key_exists((string) $editionSection->color, SectionPresenter::COLOR_PALETTE_MAP)
                ? (string) $editionSection->color
                : 'slate';

            $assignedStaff = $editionSection->staffAssignments
                ->map(static fn ($assignment) => $assignment->staff)
                ->filter()
                ->unique('id');

            if ($editionSection->lead_staff_id !== null) {
                $assignedStaff = $assignedStaff->reject(fn ($staff) => $staff->id === $editionSection->lead_staff_id);
            }

            $assignedStaffNames = $assignedStaff->pluck('name')->values()->all();
            $leadName = $hasLead
                ? (string) $editionSection->leadStaff->name
                : ($editionSection->isTimeSlot() ? '未設定（任意）' : '未設定');

            $rows[] = new SectionPrintRowDTO(
                orderNumber: $index + 1,
                name: $editionSection->name,
                colorKey: $colorKey,
                leadName: $leadName,
                leadAffiliation: (string) ($editionSection->leadStaff?->affiliation ?? ''),
                hasLead: $hasLead,
                description: (string) ($editionSection->description ?? ''),
                assignedStaffNames: $assignedStaffNames,
                orderLabel: $orderLabel,
                isChild: $isChild,
                sectionType: $sectionType,
                leadRoleLabel: $editionSection->leadRoleLabel(),
            );
        }

        $title = "【担当班体制一覧】{$edition->name}";
        $generatedAt = now()->format('Y/m/d H:i');

        $initialPrintData = new SectionListPrintDataDTO(
            edition: $edition,
            title: $title,
            generatedAt: $generatedAt,
            totalSections: $sections->count(),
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

        return new SectionListPrintDataDTO(
            edition: $edition,
            title: $title,
            generatedAt: $generatedAt,
            totalSections: $sections->count(),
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
    protected function measureUniformRowHeightPt(SectionListPrintDataDTO $printData): ?float
    {
        if ($printData->rows === []) {
            return null;
        }

        $maxContentHeightPt = 0.0;

        $this->pdfService->renderDompdf(
            'pdf.sections',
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
                            if (! str_contains($parentClass, 'section-row')) {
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
