<?php

namespace App\Actions\Timetable;

use App\Models\Timetable;
use App\Repositories\Contracts\TimetableLaneDispatchRepositoryInterface;
use App\Repositories\Contracts\TimetableRepositoryInterface;
use App\Services\PdfService;
use App\Services\TimetableLaneService;
use Illuminate\Http\Response;

class DownloadTimetableAssignmentsPdfAction
{
    public function __construct(
        protected PdfService $pdfService,
        protected TimetableRepositoryInterface $timetableRepository,
        protected TimetableLaneDispatchRepositoryInterface $dispatchRepository,
    ) {}

    /**
     * 運行日別 班別人員配置表PDFダウンロードを実行
     */
    public function execute(Timetable $timetable): Response
    {
        $viewData = $this->buildViewData($timetable);

        $sanitizedName = preg_replace('/[^\p{L}\p{N}_-]+/u', '_', $timetable->name);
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
    public function buildViewData(Timetable $timetable): array
    {
        $this->timetableRepository->loadForAssignmentsPrint($timetable);
        $orderedLanes = TimetableLaneService::orderIntoTree($timetable->timetableLanes);
        $laneIdsInList = $orderedLanes->pluck('id')->all();

        $activeDispatches = $this->dispatchRepository->getActiveForTimetable($timetable->id);
        $activeDispatchedStaffIds = $activeDispatches->pluck('staff_id')->map(fn ($id): int => (int) $id)->unique()->all();

        $rows = [];
        $parentSeq = 0;
        $childSeqByParent = [];
        $uniqueStaffIds = [];

        foreach ($orderedLanes as $lane) {
            $isChild = $lane->parent_timetable_lane_id !== null
                && in_array($lane->parent_timetable_lane_id, $laneIdsInList, true);

            if ($isChild) {
                $pId = $lane->parent_timetable_lane_id;
                $childSeqByParent[$pId] = ($childSeqByParent[$pId] ?? 0) + 1;
                $orderLabel = "{$parentSeq}-{$childSeqByParent[$pId]}";
            } else {
                $parentSeq++;
                $orderLabel = (string) $parentSeq;
            }

            if ($lane->lead_staff_id !== null) {
                $uniqueStaffIds[(int) $lane->lead_staff_id] = true;
            }
            foreach ($lane->fixedStaff as $fs) {
                $uniqueStaffIds[(int) $fs->id] = true;
            }

            $rows[] = [
                'order_label' => $orderLabel,
                'is_child' => $isChild,
                'lane' => $lane,
                'fixed_members' => $lane->fixedStaff->reject(fn ($s): bool => $lane->lead_staff_id !== null && (int) $s->id === (int) $lane->lead_staff_id)->values(),
                'incoming_dispatches' => $lane->activeIncomingDispatches,
                'outgoing_dispatches' => $lane->activeOutgoingDispatches,
            ];
        }

        return [
            'timetable' => $timetable,
            'rows' => $rows,
            'totalLanesCount' => $orderedLanes->count(),
            'totalUniqueStaffCount' => count($uniqueStaffIds),
            'activeDispatchesCount' => $activeDispatches->count(),
            'activeDispatchedStaffIds' => $activeDispatchedStaffIds,
            'title' => "【班別人員配置表】{$timetable->name} (".$timetable->target_date?->format('Y/m/d').')',
        ];
    }
}
