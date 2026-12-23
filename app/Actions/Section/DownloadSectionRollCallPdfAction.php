<?php

namespace App\Actions\Section;

use App\Models\EditionSection;
use App\Models\EditionSectionStaff;
use App\Models\FestivalEdition;
use App\Repositories\Contracts\EditionSectionRepositoryInterface;
use App\Services\EditionSectionService;
use App\Services\PdfService;
use Carbon\Carbon;
use Dompdf\Dompdf;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;

class DownloadSectionRollCallPdfAction
{
    public function __construct(
        protected PdfService $pdfService,
        protected EditionSectionRepositoryInterface $editionSectionRepository,
    ) {}

    /**
     * 開催回次内の全担当班分 現場点呼表PDFを一括ダウンロード（1班1ページ）
     */
    public function executeForEdition(FestivalEdition $edition, ?Carbon $targetDate = null): Response
    {
        $sections = $this->resolveSectionsForEdition($edition);
        $viewData = $this->buildViewData($edition, $sections, $targetDate);

        $sanitizedName = $this->sanitizeFilename($edition->name);
        $filename = "roll_call_{$sanitizedName}_".now()->format('Ymd_His').'.pdf';

        return $this->pdfService->download(
            'pdf.section_roll_call',
            $viewData,
            $filename,
            'portrait'
        );
    }

    /**
     * 指定担当班の現場点呼表PDFをダウンロード（親班長の場合は管轄子班も一括出力可能）
     */
    public function executeForEditionSection(EditionSection $editionSection, bool $includeChildren = false, ?Carbon $targetDate = null): Response
    {
        $editionSection->loadMissing('festivalEdition');
        $edition = $editionSection->festivalEdition;
        $sections = $this->resolveSectionsForSingleSection($editionSection, $includeChildren);
        $viewData = $this->buildViewData($edition, $sections, $targetDate);

        $sanitizedSectionName = $this->sanitizeFilename($editionSection->name !== '' ? $editionSection->name : "section_{$editionSection->id}");
        $filename = "roll_call_{$sanitizedSectionName}_".now()->format('Ymd_His').'.pdf';

        return $this->pdfService->download(
            'pdf.section_roll_call',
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
        $sections = $this->resolveSectionsForEdition($edition);

        return $this->pdfService->renderDompdf(
            'pdf.section_roll_call',
            $this->buildViewData($edition, $sections, $targetDate),
            'portrait'
        );
    }

    /**
     * 指定班分の点呼表Dompdfインスタンスを取得（テスト・レイアウト検証用）
     */
    public function renderDompdfForEditionSection(EditionSection $editionSection, bool $includeChildren = false, ?Carbon $targetDate = null): Dompdf
    {
        $editionSection->loadMissing('festivalEdition');
        $sections = $this->resolveSectionsForSingleSection($editionSection, $includeChildren);

        return $this->pdfService->renderDompdf(
            'pdf.section_roll_call',
            $this->buildViewData($editionSection->festivalEdition, $sections, $targetDate),
            'portrait'
        );
    }

    /**
     * 班別メンバー点呼表PDFのビューデータを構築
     *
     * @param  Collection<int, EditionSection>  $sections
     * @return array<string, mixed>
     */
    public function buildViewData(?FestivalEdition $edition, Collection $sections, ?Carbon $targetDate = null): array
    {
        $editionMapBySectionId = [];
        if ($edition !== null) {
            foreach ($this->editionSectionRepository->getForEdition($edition) as $el) {
                $editionMapBySectionId[(int) $el->section_id] = $el;
            }
        }

        $pages = [];
        foreach ($sections as $editionSection) {
            $editionSection->loadMissing(['section.parentSection', 'staffAssignments.staff']);

            $parentSectionId = $editionSection->section?->parent_section_id;
            $parentEditionSection = $parentSectionId !== null ? ($editionMapBySectionId[(int) $parentSectionId] ?? null) : null;

            $members = [];
            $leaderAssignments = $editionSection->leaderAssignments($targetDate)
                ->filter(static fn (EditionSectionStaff $a): bool => $a->staff !== null)
                ->unique('staff_id')
                ->values();

            $leaderStaffIds = $leaderAssignments->pluck('staff_id')->map(static fn ($id): int => (int) $id)->all();

            foreach ($leaderAssignments as $leaderAssignment) {
                $members[] = [
                    'role_label' => $editionSection->leadRoleLabel(),
                    'is_lead' => true,
                    'staff' => $leaderAssignment->staff,
                ];
            }

            $memberAssignments = $editionSection->memberAssignments($targetDate)
                ->reject(static fn (EditionSectionStaff $a): bool => in_array((int) $a->staff_id, $leaderStaffIds, true))
                ->filter(static fn (EditionSectionStaff $a): bool => $a->staff !== null)
                ->sortBy(static fn (EditionSectionStaff $a): array => [
                    (string) ($a->staff?->kana ?? ''),
                    (string) ($a->staff?->name ?? ''),
                    (int) $a->staff_id,
                ])
                ->values();

            foreach ($memberAssignments as $assignment) {
                $roleParts = [];
                if ($assignment->isDayOf()) {
                    $roleParts[] = '当日';
                }
                $roleParts[] = $editionSection->isHeadquarters()
                    ? '流動'
                    : ($assignment->isFixed() ? '専任固定' : '流動');

                $members[] = [
                    'role_label' => implode('・', $roleParts),
                    'is_lead' => false,
                    'staff' => $assignment->staff,
                ];
            }

            $pages[] = [
                'section' => $editionSection,
                'section_name' => $editionSection->name !== '' ? $editionSection->name : '担当班',
                'parent_section_name' => $parentEditionSection?->name ?? $editionSection->section?->parentSection?->name,
                'parent_lead_name' => $parentEditionSection?->leaderNamesLabel($targetDate) ?: null,
                'lead_role_label' => $editionSection->leadRoleLabel(),
                'lead_name' => $editionSection->leaderNamesLabel($targetDate) ?: null,
                'meeting_point' => $editionSection->meeting_point,
                'is_time_slot' => $editionSection->isTimeSlot(),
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
     * @return Collection<int, EditionSection>
     */
    protected function resolveSectionsForEdition(FestivalEdition $edition): Collection
    {
        return EditionSectionService::orderIntoTree(
            $this->editionSectionRepository->getForEditionPrint($edition)
        );
    }

    /**
     * 指定班（および必要に応じて管轄子班）を取得
     *
     * @return Collection<int, EditionSection>
     */
    protected function resolveSectionsForSingleSection(EditionSection $editionSection, bool $includeChildren): Collection
    {
        $editionSection->loadMissing(['festivalEdition', 'section.parentSection', 'section.childSections', 'staffAssignments.staff']);
        $collection = new Collection([$editionSection]);

        if ($includeChildren && $editionSection->festivalEdition !== null) {
            $childSectionIds = $editionSection->section?->childSections?->pluck('id')->map(static fn ($id): int => (int) $id)->all() ?? [];
            if ($childSectionIds !== []) {
                $editionSections = EditionSectionService::orderIntoTree(
                    $this->editionSectionRepository->getForEdition($editionSection->festivalEdition)
                );
                foreach ($editionSections as $candidate) {
                    if (in_array((int) $candidate->section_id, $childSectionIds, true)) {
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
