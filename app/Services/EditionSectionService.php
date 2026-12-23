<?php

namespace App\Services;

use App\Models\EditionSection;
use App\Models\FestivalEdition;
use App\Models\Section;
use App\Models\SectionRequest;
use App\Models\Staff;
use App\Repositories\Contracts\EditionSectionRepositoryInterface;
use App\Repositories\Contracts\SectionRepositoryInterface;
use App\Repositories\Contracts\SectionRequestRepositoryInterface;
use App\Repositories\Contracts\StaffRepositoryInterface;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class EditionSectionService
{
    public function __construct(
        protected EditionSectionRepositoryInterface $editionSectionRepository,
        protected SectionRepositoryInterface $sectionRepository,
        protected StaffRepositoryInterface $staffRepository,
        protected SectionRequestRepositoryInterface $sectionRequestRepository,
    ) {}

    /**
     * 指定開催回次に紐づく担当班体制一覧を2階層ツリー順（マスター表示順基準）で取得
     *
     * @return Collection<int, EditionSection>
     */
    public function getEditionSectionsForEdition(FestivalEdition $edition): Collection
    {
        return self::orderIntoTree($this->editionSectionRepository->getForEditionWithDetails($edition));
    }

    /**
     * 開催回次別担当班体制コレクションを親班→直下子班の2階層ツリー順に整列
     *
     * @param  Collection<int, EditionSection>  $editionSections
     * @return Collection<int, EditionSection>
     */
    public static function orderIntoTree(Collection $editionSections): Collection
    {
        if ($editionSections->isEmpty()) {
            return new Collection;
        }

        $sorted = $editionSections->sortBy(
            static fn (EditionSection $el): array => [$el->display_order, (int) $el->section_id]
        )->values();

        $bySectionId = $sorted->keyBy('section_id');
        $childrenByParentSectionId = [];
        $topLevel = [];

        foreach ($sorted as $editionSection) {
            $parentSectionId = $editionSection->section?->parent_section_id;
            if ($parentSectionId !== null && $bySectionId->has($parentSectionId)) {
                $childrenByParentSectionId[(int) $parentSectionId][] = $editionSection;
            } else {
                $topLevel[] = $editionSection;
            }
        }

        $ordered = new Collection;
        foreach ($topLevel as $parent) {
            $ordered->push($parent);
            foreach ($childrenByParentSectionId[(int) $parent->section_id] ?? [] as $child) {
                $ordered->push($child);
            }
        }

        return $ordered;
    }

    /**
     * 指定開催回次で未編成の有効担当班マスター一覧を取得
     *
     * @return Collection<int, Section>
     */
    public function getAvailableMasterSections(FestivalEdition $edition): Collection
    {
        return SectionService::orderIntoTree($this->sectionRepository->getAvailableForEdition($edition));
    }

    /**
     * 稼働可能なスタッフを所属・氏名順で取得
     *
     * @return Collection<int, Staff>
     */
    public function getActiveStaffOrderedByAffiliation(): Collection
    {
        return $this->staffRepository->getActiveOrderedByAffiliation();
    }

    /**
     * 単一の担当班を開催回次体制へ追加および計画配置（班長・メンバー）の同期
     *
     * @param  array<string, mixed>  $data
     */
    public function createEditionSection(FestivalEdition $edition, array $data): EditionSection
    {
        $leaderStaffIds = $data['leader_staff_ids'] ?? [];
        $memberStaffIds = $data['member_staff_ids'] ?? [];
        unset($data['leader_staff_ids'], $data['member_staff_ids'], $data['sync_assignments']);

        $editionSection = $this->editionSectionRepository->create($edition, $data);

        if (! empty($leaderStaffIds) || ! empty($memberStaffIds)) {
            $this->editionSectionRepository->syncPlannedCommonAssignments(
                $editionSection,
                is_array($leaderStaffIds) ? $leaderStaffIds : [],
                is_array($memberStaffIds) ? $memberStaffIds : [],
            );
        }

        return $editionSection->fresh(['festivalEdition', 'section.parentSection', 'section.childSections', 'section.taskGroups', 'staffAssignments.staff']) ?? $editionSection;
    }

    /**
     * 担当班マスターから複数の班を開催回次体制へ一括追加する
     *
     * @param  array<int, int|string>  $sectionIds
     * @return Collection<int, EditionSection>
     */
    public function bulkCreateFromMasters(FestivalEdition $edition, array $sectionIds): Collection
    {
        $cleanSectionIds = array_values(array_unique(array_map('intval', array_filter($sectionIds))));
        if ($cleanSectionIds === []) {
            return new Collection;
        }

        return DB::transaction(function () use ($edition, $cleanSectionIds): Collection {
            $existingMasterIds = $edition->editionSections()
                ->pluck('section_id')
                ->map(fn ($id): int => (int) $id)
                ->all();

            $targetMasterIds = array_values(array_diff($cleanSectionIds, $existingMasterIds));
            if ($targetMasterIds === []) {
                return new Collection;
            }

            $masters = $this->sectionRepository->getActiveOrdered()
                ->whereIn('id', $targetMasterIds)
                ->values();

            $created = new Collection;
            foreach ($masters as $master) {
                $created->push($this->editionSectionRepository->create($edition, [
                    'section_id' => $master->id,
                    'meeting_point' => null,
                    'notes' => null,
                ]));
            }

            return $created;
        });
    }

    /**
     * 開催回次別担当班体制の更新（集合場所・メモ・班長・計画配置メンバーの同期）
     *
     * @param  array<string, mixed>  $validated
     */
    public function updateEditionSection(EditionSection $editionSection, array $validated, bool $syncAssignments): EditionSection
    {
        $leaderStaffIds = $validated['leader_staff_ids'] ?? [];
        $memberStaffIds = $validated['member_staff_ids'] ?? [];
        unset($validated['leader_staff_ids'], $validated['member_staff_ids'], $validated['sync_assignments']);

        $this->editionSectionRepository->update($editionSection, $validated);

        if ($syncAssignments) {
            $this->editionSectionRepository->syncPlannedCommonAssignments(
                $editionSection,
                is_array($leaderStaffIds) ? $leaderStaffIds : [],
                is_array($memberStaffIds) ? $memberStaffIds : [],
            );
        }

        return $editionSection->fresh(['festivalEdition', 'section.parentSection', 'section.childSections', 'section.taskGroups', 'staffAssignments.staff']) ?? $editionSection;
    }

    /**
     * 開催回次別担当班体制の解除・削除
     *
     * @return array{status: string, message: string}
     */
    public function deleteEditionSection(EditionSection $editionSection): array
    {
        $editionSection->loadMissing('section');
        $sectionName = $editionSection->name;

        $this->editionSectionRepository->delete($editionSection);

        return [
            'status' => 'deleted',
            'message' => "担当班「{$sectionName}」をこの開催回次の体制から解除しました。",
        ];
    }

    /**
     * 班長からの応援要請・機材申請ステータスを更新
     */
    public function updateSectionRequestStatus(SectionRequest $sectionRequest, string $status, ?int $userId): SectionRequest
    {
        $this->sectionRequestRepository->update($sectionRequest, [
            'status' => $status,
            'resolved_by_user_id' => $userId,
            'resolved_at' => in_array($status, ['approved', 'resolved', 'rejected'], true) ? now() : null,
        ]);

        return $sectionRequest;
    }

    /**
     * 全体および対象実施日の未対応現場要請件数を取得
     *
     * @return array{global: int, date: int}
     */
    public function getPendingSectionRequestCounts(Carbon|string|null $targetDate): array
    {
        return [
            'global' => $this->sectionRequestRepository->countPendingGlobal(),
            'date' => $targetDate !== null ? $this->sectionRequestRepository->countPendingForDate($targetDate) : 0,
        ];
    }
}
