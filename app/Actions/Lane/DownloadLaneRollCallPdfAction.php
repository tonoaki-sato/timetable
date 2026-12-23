<?php

namespace App\Actions\Lane;

use App\Models\EditionLane;
use App\Models\EditionLaneStaff;
use App\Models\FestivalEdition;
use App\Repositories\Contracts\EditionLaneRepositoryInterface;
use App\Services\EditionLaneService;
use App\Services\PdfService;
use Carbon\Carbon;
use Dompdf\Dompdf;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;

class DownloadLaneRollCallPdfAction
{
    public function __construct(
        protected PdfService $pdfService,
        protected EditionLaneRepositoryInterface $editionLaneRepository,
    ) {}

    /**
     * 開催回次内の全担当班分 現場点呼表PDFを一括ダウンロード（1班1ページ）
     */
    public function executeForEdition(FestivalEdition $edition, ?Carbon $targetDate = null): Response
    {
        $lanes = $this->resolveLanesForEdition($edition);
        $viewData = $this->buildViewData($edition, $lanes, $targetDate);

        $sanitizedName = $this->sanitizeFilename($edition->name);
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
    public function executeForEditionLane(EditionLane $editionLane, bool $includeChildren = false, ?Carbon $targetDate = null): Response
    {
        $editionLane->loadMissing('festivalEdition');
        $edition = $editionLane->festivalEdition;
        $lanes = $this->resolveLanesForSingleLane($editionLane, $includeChildren);
        $viewData = $this->buildViewData($edition, $lanes, $targetDate);

        $sanitizedLaneName = $this->sanitizeFilename($editionLane->name !== '' ? $editionLane->name : "lane_{$editionLane->id}");
        $filename = "roll_call_{$sanitizedLaneName}_".now()->format('Ymd_His').'.pdf';

        return $this->pdfService->download(
            'pdf.lane_roll_call',
            $viewData,
            $filename,
            'portrait'
        );
    }

    /**
     * 開催回次全班分の点呼表Dompdfインスタンスを取得（テスト・レイアウト検証用）
     */
    public function renderDompdfForEdition(FestivalEdition $edition, ?Carbon $targetDate = null): Dompdf
    {
        $lanes = $this->resolveLanesForEdition($edition);

        return $this->pdfService->renderDompdf(
            'pdf.lane_roll_call',
            $this->buildViewData($edition, $lanes, $targetDate),
            'portrait'
        );
    }

    /**
     * 指定班分の点呼表Dompdfインスタンスを取得（テスト・レイアウト検証用）
     */
    public function renderDompdfForEditionLane(EditionLane $editionLane, bool $includeChildren = false, ?Carbon $targetDate = null): Dompdf
    {
        $editionLane->loadMissing('festivalEdition');
        $lanes = $this->resolveLanesForSingleLane($editionLane, $includeChildren);

        return $this->pdfService->renderDompdf(
            'pdf.lane_roll_call',
            $this->buildViewData($editionLane->festivalEdition, $lanes, $targetDate),
            'portrait'
        );
    }

    /**
     * 班別メンバー点呼表PDFのビューデータを構築
     *
     * @param  Collection<int, EditionLane>  $lanes
     * @return array<string, mixed>
     */
    public function buildViewData(?FestivalEdition $edition, Collection $lanes, ?Carbon $targetDate = null): array
    {
        $editionMapByLaneId = [];
        if ($edition !== null) {
            foreach ($this->editionLaneRepository->getForEdition($edition) as $el) {
                $editionMapByLaneId[(int) $el->lane_id] = $el;
            }
        }

        $pages = [];
        foreach ($lanes as $editionLane) {
            $editionLane->loadMissing(['lane.parentLane', 'leadStaff', 'staffAssignments.staff']);

            $parentLaneId = $editionLane->lane?->parent_lane_id;
            $parentEditionLane = $parentLaneId !== null ? ($editionMapByLaneId[(int) $parentLaneId] ?? null) : null;

            $members = [];
            if ($editionLane->leadStaff !== null) {
                $members[] = [
                    'role_label' => $editionLane->leadRoleLabel(),
                    'is_lead' => true,
                    'staff' => $editionLane->leadStaff,
                ];
            }

            $dayAssignments = $editionLane->staffAssignmentsForDate($targetDate)
                ->reject(static fn (EditionLaneStaff $assignment): bool => $editionLane->lead_staff_id !== null && (int) $assignment->staff_id === (int) $editionLane->lead_staff_id)
                ->filter(static fn (EditionLaneStaff $assignment): bool => $assignment->staff !== null)
                ->sortBy(static fn (EditionLaneStaff $assignment): array => [
                    (string) ($assignment->staff?->kana ?? ''),
                    (string) ($assignment->staff?->name ?? ''),
                    (int) $assignment->staff_id,
                ])
                ->values();

            foreach ($dayAssignments as $assignment) {
                $roleParts = [];
                if ($assignment->isDayOf()) {
                    $roleParts[] = '当日';
                }
                $roleParts[] = $editionLane->isHeadquarters()
                    ? '流動'
                    : ($assignment->isFixed() ? '専任固定' : '流動');

                $members[] = [
                    'role_label' => implode('・', $roleParts),
                    'is_lead' => false,
                    'staff' => $assignment->staff,
                ];
            }

            $pages[] = [
                'lane' => $editionLane,
                'lane_name' => $editionLane->name !== '' ? $editionLane->name : '担当班',
                'parent_lane_name' => $parentEditionLane?->name ?? $editionLane->lane?->parentLane?->name,
                'parent_lead_name' => $parentEditionLane?->leadStaff?->name,
                'lead_role_label' => $editionLane->leadRoleLabel(),
                'lead_name' => $editionLane->leadStaff?->name,
                'is_time_slot' => $editionLane->isTimeSlot(),
                'members' => $members,
                'member_count' => count($members),
                'blank_rows' => 4,
            ];
        }

        return [
            'edition' => $edition,
            'targetDate' => $targetDate,
            'pages' => $pages,
            'title' => $edition
                ? "【現場点呼表】{$edition->name}"
                : '【現場点呼表】',
            'generatedAt' => now()->format('Y/m/d H:i'),
        ];
    }

    /**
     * 開催回次の全担当班を階層順で取得
     *
     * @return Collection<int, EditionLane>
     */
    protected function resolveLanesForEdition(FestivalEdition $edition): Collection
    {
        return EditionLaneService::orderIntoTree(
            $this->editionLaneRepository->getForEditionPrint($edition)
        );
    }

    /**
     * 指定班（および必要に応じて管轄子班）を取得
     *
     * @return Collection<int, EditionLane>
     */
    protected function resolveLanesForSingleLane(EditionLane $editionLane, bool $includeChildren): Collection
    {
        $editionLane->loadMissing(['festivalEdition', 'lane.parentLane', 'lane.childLanes', 'leadStaff', 'staffAssignments.staff']);
        $collection = new Collection([$editionLane]);

        if ($includeChildren && $editionLane->festivalEdition !== null) {
            $childLaneIds = $editionLane->lane?->childLanes?->pluck('id')->map(static fn ($id): int => (int) $id)->all() ?? [];
            if ($childLaneIds !== []) {
                $editionLanes = EditionLaneService::orderIntoTree(
                    $this->editionLaneRepository->getForEdition($editionLane->festivalEdition)
                );
                foreach ($editionLanes as $candidate) {
                    if (in_array((int) $candidate->lane_id, $childLaneIds, true)) {
                        $collection->push($candidate);
                    }
                }
            }
        }

        return $collection->values();
    }

    protected function sanitizeFilename(string $name): string
    {
        return (string) preg_replace('/[^\p{L}\p{N}_-]+/u', '_', $name);
    }
}
