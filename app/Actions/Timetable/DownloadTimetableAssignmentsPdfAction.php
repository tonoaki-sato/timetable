<?php

namespace App\Actions\Timetable;

use App\Models\EditionSection;
use App\Models\EditionSectionStaff;
use App\Models\FestivalEdition;
use App\Repositories\Contracts\EditionSectionRepositoryInterface;
use App\Repositories\Contracts\SectionDispatchRepositoryInterface;
use App\Services\EditionSectionService;
use App\Services\PdfService;
use Carbon\Carbon;
use Illuminate\Http\Response;

class DownloadTimetableAssignmentsPdfAction
{
    public function __construct(
        protected PdfService $pdfService,
        protected EditionSectionRepositoryInterface $editionSectionRepository,
        protected SectionDispatchRepositoryInterface $dispatchRepository,
    ) {}

    /**
     * 開催回次別 班別人員配置表PDFダウンロードを実行
     */
    public function execute(FestivalEdition $edition, ?Carbon $targetDate = null): Response
    {
        $viewData = $this->buildViewData($edition, $targetDate);

        $sanitizedName = preg_replace('/[^\p{L}\p{N}_-]+/u', '_', $edition->name);
        $filename = "assignments_{$sanitizedName}_".now()->format('Ymd_His').'.pdf';

        return $this->pdfService->download(
            'pdf.timetable_assignments',
            $viewData,
            $filename,
            'landscape'
        );
    }

    /**
     * 班別人員配置表（PDFおよびHTMLプレビュー共通）のビューデータを構築
     *
     * @return array<string, mixed>
     */
    public function buildViewData(FestivalEdition $edition, ?Carbon $targetDate = null): array
    {
        $orderedSections = EditionSectionService::orderIntoTree(
            $this->editionSectionRepository->getForEditionPrint($edition)
        );
        $sectionIdsInList = $orderedSections->pluck('section_id')->map(static fn ($id): int => (int) $id)->all();

        $activeDispatches = $targetDate !== null
            ? $this->dispatchRepository->getActiveForDate($targetDate)
            : collect();
        $activeDispatchedStaffIds = $activeDispatches->pluck('staff_id')->map(fn ($id): int => (int) $id)->unique()->all();

        $incomingByTarget = $activeDispatches->groupBy('target_section_id');
        $outgoingBySource = $activeDispatches->groupBy('source_section_id');

        $rows = [];
        $parentSeq = 0;
        $childSeqByParent = [];
        $uniqueStaffIds = [];

        /** @var EditionSection $editionSection */
        foreach ($orderedSections as $editionSection) {
            $parentMasterId = $editionSection->section?->parent_section_id;
            $isChild = $parentMasterId !== null && in_array((int) $parentMasterId, $sectionIdsInList, true);

            if ($isChild) {
                $pId = (int) $parentMasterId;
                $childSeqByParent[$pId] = ($childSeqByParent[$pId] ?? 0) + 1;
                $orderLabel = "{$parentSeq}-{$childSeqByParent[$pId]}";
            } else {
                $parentSeq++;
                $orderLabel = (string) $parentSeq;
            }

            if ($editionSection->lead_staff_id !== null) {
                $uniqueStaffIds[(int) $editionSection->lead_staff_id] = true;
            }

            $dayAssignments = $editionSection->staffAssignmentsForDate($targetDate)
                ->reject(static fn (EditionSectionStaff $assignment): bool => $editionSection->lead_staff_id !== null && (int) $assignment->staff_id === (int) $editionSection->lead_staff_id)
                ->values();

            foreach ($dayAssignments as $assignment) {
                $uniqueStaffIds[(int) $assignment->staff_id] = true;
            }

            $rows[] = [
                'order_label' => $orderLabel,
                'is_child' => $isChild,
                'section' => $editionSection,
                'member_assignments' => $dayAssignments,
                'incoming_dispatches' => $incomingByTarget->get($editionSection->section_id, collect()),
                'outgoing_dispatches' => $outgoingBySource->get($editionSection->section_id, collect()),
            ];
        }

        $dateSuffix = $targetDate ? ' ('.$targetDate->format('Y/m/d').')' : '';

        return [
            'edition' => $edition,
            'targetDate' => $targetDate,
            'rows' => $rows,
            'totalSectionsCount' => $orderedSections->count(),
            'totalUniqueStaffCount' => count($uniqueStaffIds),
            'activeDispatchesCount' => $activeDispatches->count(),
            'activeDispatchedStaffIds' => $activeDispatchedStaffIds,
            'title' => "【班別人員配置表】{$edition->name}{$dateSuffix}",
        ];
    }
}
