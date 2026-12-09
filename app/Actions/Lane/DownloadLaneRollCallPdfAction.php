<?php

namespace App\Actions\Lane;

use App\Models\Staff;
use App\Models\Timetable;
use App\Models\TimetableLane;
use App\Repositories\Contracts\TimetableRepositoryInterface;
use App\Services\PdfService;
use App\Services\TimetableLaneService;
use Dompdf\Dompdf;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;

class DownloadLaneRollCallPdfAction
{
    public function __construct(
        protected PdfService $pdfService,
        protected TimetableRepositoryInterface $timetableRepository,
    ) {}

    /**
     * 運行日内の全担当班分 現場点呼表PDFを一括ダウンロード（1班1ページ）
     */
    public function executeForTimetable(Timetable $timetable): Response
    {
        $lanes = $this->resolveLanesForTimetable($timetable);
        $viewData = $this->buildViewData($timetable, $lanes);

        $sanitizedName = $this->sanitizeFilename($timetable->name);
        $filename = "roll_call_{$sanitizedName}_".now()->format('Ymd_His').'.pdf';

        return $this->pdfService->download(
            'pdf.lane_roll_call',
            $viewData,
            $filename,
            'portrait'
        );
    }

    /**
     * 指定担当班の現場点呼表PDFをダウンロード（親班長の場合は管轄子班も一括出力可能）
     */
    public function executeForLane(TimetableLane $lane, bool $includeChildren = false): Response
    {
        $lane->loadMissing('timetable');
        $timetable = $lane->timetable;
        $lanes = $this->resolveLanesForSingleLane($lane, $includeChildren);
        $viewData = $this->buildViewData($timetable, $lanes);

        $sanitizedLaneName = $this->sanitizeFilename($lane->name !== '' ? $lane->name : "lane_{$lane->id}");
        $filename = "roll_call_{$sanitizedLaneName}_".now()->format('Ymd_His').'.pdf';

        return $this->pdfService->download(
            'pdf.lane_roll_call',
            $viewData,
            $filename,
            'portrait'
        );
    }

    /**
     * 運行日全班分の点呼表Dompdfインスタンスを取得（テスト・レイアウト検証用）
     */
    public function renderDompdfForTimetable(Timetable $timetable): Dompdf
    {
        $lanes = $this->resolveLanesForTimetable($timetable);

        return $this->pdfService->renderDompdf(
            'pdf.lane_roll_call',
            $this->buildViewData($timetable, $lanes),
            'portrait'
        );
    }

    /**
     * 指定班分の点呼表Dompdfインスタンスを取得（テスト・レイアウト検証用）
     */
    public function renderDompdfForLane(TimetableLane $lane, bool $includeChildren = false): Dompdf
    {
        $lane->loadMissing('timetable');
        $lanes = $this->resolveLanesForSingleLane($lane, $includeChildren);

        return $this->pdfService->renderDompdf(
            'pdf.lane_roll_call',
            $this->buildViewData($lane->timetable, $lanes),
            'portrait'
        );
    }

    /**
     * 班別固定メンバー点呼表PDFのビューデータを構築
     *
     * @param  Collection<int, TimetableLane>  $lanes
     * @return array<string, mixed>
     */
    public function buildViewData(?Timetable $timetable, Collection $lanes): array
    {
        if ($timetable !== null) {
            $timetable->loadMissing('festivalEdition');
        }

        $pages = [];
        foreach ($lanes as $lane) {
            $lane->loadMissing([
                'lane',
                'leadStaff',
                'fixedStaff',
                'parentTimetableLane.lane',
                'parentTimetableLane.leadStaff',
            ]);

            $members = [];
            if ($lane->leadStaff !== null) {
                $members[] = [
                    'role_label' => $lane->leadRoleLabel(),
                    'is_lead' => true,
                    'staff' => $lane->leadStaff,
                ];
            }

            $fixedMembers = $lane->fixedStaff
                ->reject(fn (Staff $staff): bool => $lane->lead_staff_id !== null && (int) $staff->id === (int) $lane->lead_staff_id)
                ->sortBy(fn (Staff $staff): array => [
                    (string) ($staff->kana ?? ''),
                    (string) $staff->name,
                    (int) $staff->id,
                ])
                ->values();

            foreach ($fixedMembers as $member) {
                $members[] = [
                    'role_label' => '固定',
                    'is_lead' => false,
                    'staff' => $member,
                ];
            }

            $pages[] = [
                'lane' => $lane,
                'lane_name' => $lane->name !== '' ? $lane->name : '担当班',
                'parent_lane_name' => $lane->parentTimetableLane?->name,
                'parent_lead_name' => $lane->parentTimetableLane?->leadStaff?->name,
                'lead_role_label' => $lane->leadRoleLabel(),
                'lead_name' => $lane->leadStaff?->name,
                'is_time_slot' => $lane->isTimeSlot(),
                'members' => $members,
                'member_count' => count($members),
                'blank_rows' => 4,
            ];
        }

        return [
            'timetable' => $timetable,
            'edition' => $timetable?->festivalEdition,
            'pages' => $pages,
            'title' => $timetable
                ? "【現場点呼表】{$timetable->name}"
                : '【現場点呼表】',
            'generatedAt' => now()->format('Y/m/d H:i'),
        ];
    }

    /**
     * 運行日の全担当班を階層順で取得
     *
     * @return Collection<int, TimetableLane>
     */
    protected function resolveLanesForTimetable(Timetable $timetable): Collection
    {
        $this->timetableRepository->loadForAssignmentsPrint($timetable);

        return TimetableLaneService::orderIntoTree($timetable->timetableLanes);
    }

    /**
     * 指定班（および必要に応じて管轄子班）を取得
     *
     * @return Collection<int, TimetableLane>
     */
    protected function resolveLanesForSingleLane(TimetableLane $lane, bool $includeChildren): Collection
    {
        $relations = [
            'lane',
            'leadStaff',
            'fixedStaff',
            'parentTimetableLane.lane',
            'parentTimetableLane.leadStaff',
        ];

        $lane->loadMissing($relations);
        $collection = new Collection([$lane]);

        if ($includeChildren) {
            $lane->loadMissing([
                'childTimetableLanes' => function ($query) use ($relations): void {
                    $query->ordered()->with($relations);
                },
            ]);
            foreach ($lane->childTimetableLanes as $childLane) {
                $collection->push($childLane);
            }
        }

        return $collection->values();
    }

    protected function sanitizeFilename(string $name): string
    {
        return (string) preg_replace('/[^\p{L}\p{N}_-]+/u', '_', $name);
    }
}
