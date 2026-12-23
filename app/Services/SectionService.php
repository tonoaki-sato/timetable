<?php

namespace App\Services;

use App\Enums\SectionType;
use App\Models\Section;
use App\Presenters\SectionPresenter;
use App\Repositories\Contracts\SectionRepositoryInterface;
use App\Repositories\Contracts\TaskGroupRepositoryInterface;
use App\Repositories\Contracts\TaskRepositoryInterface;
use DomainException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class SectionService
{
    protected TaskRepositoryInterface $taskRepository;

    protected TaskGroupRepositoryInterface $taskGroupRepository;

    public function __construct(
        protected SectionRepositoryInterface $sectionRepository,
        ?TaskRepositoryInterface $taskRepository = null,
        ?TaskGroupRepositoryInterface $taskGroupRepository = null,
    ) {
        $this->taskRepository = $taskRepository ?? app(TaskRepositoryInterface::class);
        $this->taskGroupRepository = $taskGroupRepository ?? app(TaskGroupRepositoryInterface::class);
    }

    /**
     * 担当班マスターコレクションを親班→直下子班の2階層ツリー順に整列
     *
     * @param  Collection<int, Section>  $sections
     * @return Collection<int, Section>
     */
    public static function orderIntoTree(Collection $sections): Collection
    {
        if ($sections->isEmpty()) {
            return new Collection;
        }

        $byId = $sections->keyBy('id');
        $childrenByParentId = [];
        $topLevel = [];

        foreach ($sections as $section) {
            if ($section->parent_section_id !== null && $byId->has($section->parent_section_id)) {
                $childrenByParentId[(int) $section->parent_section_id][] = $section;
            } else {
                $topLevel[] = $section;
            }
        }

        $ordered = new Collection;
        foreach ($topLevel as $parent) {
            $ordered->push($parent);
            foreach ($childrenByParentId[(int) $parent->id] ?? [] as $child) {
                $ordered->push($child);
            }
        }

        return $ordered;
    }

    /**
     * 担当班マスター一覧画面用データを取得
     *
     * @return array{
     *     sections: Collection<int, Section>,
     *     parentCandidates: Collection<int, Section>,
     *     fullDaySections: Collection<int, Section>,
     *     timeSlotSections: Collection<int, Section>,
     *     sectionTypeOptions: array<string, string>,
     *     colorOptions: array<string, string>,
     *     colorPaletteMap: array<string, array{btn: string, dot: string, badge: string}>,
     *     emojiPresets: array<int, string>
     * }
     */
    public function getIndexViewData(): array
    {
        $rawSections = $this->sectionRepository->getAllWithDetails();
        $sections = self::orderIntoTree($rawSections);

        return [
            'sections' => $sections,
            'parentCandidates' => $this->sectionRepository->getParentCandidates(),
            'fullDaySections' => $sections->filter(fn (Section $section): bool => $section->isFullDay())->values(),
            'timeSlotSections' => $sections->filter(fn (Section $section): bool => $section->isTimeSlot())->values(),
            'sectionTypeOptions' => SectionType::options(),
            'colorOptions' => SectionPresenter::COLOR_OPTIONS,
            'colorPaletteMap' => SectionPresenter::COLOR_PALETTE_MAP,
            'emojiPresets' => SectionPresenter::EMOJI_PRESETS,
        ];
    }

    /**
     * 担当班マスターを新規登録
     *
     * @param  array<string, mixed>  $validated
     */
    public function createSection(array $validated): Section
    {
        $parentId = isset($validated['parent_section_id']) && $validated['parent_section_id'] !== null
            ? (int) $validated['parent_section_id']
            : null;
        $validatedParentId = $this->resolveValidatedParentId($parentId, null);

        $payload = [
            'parent_section_id' => $validatedParentId,
            'name' => (string) $validated['name'],
            'section_type' => (string) ($validated['section_type'] ?? SectionType::FullDay->value),
            'is_headquarters' => (bool) ($validated['is_headquarters'] ?? false),
            'color' => (string) ($validated['color'] ?? 'slate'),
            'icon' => $validated['icon'] ?? null,
            'description' => $validated['description'] ?? null,
            'display_order' => $this->sectionRepository->getMaxDisplayOrder() + 10,
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ];

        return $this->sectionRepository->create($payload);
    }

    /**
     * 担当班マスターを更新
     *
     * @param  array<string, mixed>  $validated
     */
    public function updateSection(Section $section, array $validated): Section
    {
        $newSectionType = (string) ($validated['section_type'] ?? $section->section_type ?? SectionType::FullDay->value);
        $becomingTimeSlot = $section->isFullDay() && $newSectionType === SectionType::TimeSlot->value;

        if ($becomingTimeSlot && $this->sectionRepository->countChildSections($section) > 0) {
            throw new DomainException("担当班「{$section->name}」は配下に子班を持つ親班として使用されているため、個別時間帯担当へ変更できません。先に子班の親班設定を解除・変更してください。");
        }

        $parentId = array_key_exists('parent_section_id', $validated)
            ? ($validated['parent_section_id'] !== null ? (int) $validated['parent_section_id'] : null)
            : $section->parent_section_id;

        $validatedParentId = $this->resolveValidatedParentId($parentId, $section);

        $payload = [
            'parent_section_id' => $validatedParentId,
            'name' => (string) $validated['name'],
            'section_type' => $newSectionType,
            'is_headquarters' => array_key_exists('is_headquarters', $validated)
                ? (bool) $validated['is_headquarters']
                : (bool) $section->is_headquarters,
            'color' => (string) $validated['color'],
            'icon' => array_key_exists('icon', $validated) ? $validated['icon'] : $section->icon,
            'description' => array_key_exists('description', $validated) ? $validated['description'] : $section->description,
            'is_active' => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : (bool) $section->is_active,
        ];

        return DB::transaction(function () use ($section, $payload, $becomingTimeSlot): Section {
            $updated = $this->sectionRepository->update($section, $payload);

            if ($becomingTimeSlot) {
                $this->taskRepository->normalizeRoutineToSpotForSectionMaster($updated);
            }

            return $updated;
        });
    }

    /**
     * 担当班マスターを削除（開催回次体制・子班・タスクグループで使用中の場合はブロック）
     */
    public function deleteSection(Section $section): void
    {
        $childCount = $this->sectionRepository->countChildSections($section);
        if ($childCount > 0) {
            throw new DomainException("担当班「{$section->name}」には配下の子班が {$childCount} 件紐づいているため削除できません。先に子班の親班設定を解除・変更してください。");
        }

        if ($this->sectionRepository->countEditionSections($section) > 0) {
            throw new DomainException("担当班「{$section->name}」は開催回次の担当班体制で使用中のため削除できません。不要な場合は無効化してください。");
        }

        $groupCount = $this->taskGroupRepository->countBySection($section);
        if ($groupCount > 0) {
            throw new DomainException("担当班「{$section->name}」には {$groupCount} 件のタスクグループが割り当てられているため削除できません。先にタスクグループの担当班割当を解除・変更してください。");
        }

        $this->sectionRepository->delete($section);
    }

    /**
     * 担当班マスターの表示順を一括更新
     *
     * @param  array<int, int>  $sectionIds
     */
    public function reorderSections(array $sectionIds): void
    {
        $this->sectionRepository->reorder($sectionIds);
    }

    /**
     * 親班IDの整合性ルール（自己参照禁止・最大2階層・終日担当のみ・子班あり班の親設定禁止）を検証
     */
    protected function resolveValidatedParentId(?int $parentSectionId, ?Section $targetSection): ?int
    {
        if ($parentSectionId === null || $parentSectionId <= 0) {
            return null;
        }

        if ($targetSection !== null) {
            if ($parentSectionId === (int) $targetSection->id) {
                throw new DomainException('自分自身を親班として指定することはできません。');
            }

            if ($this->sectionRepository->countChildSections($targetSection) > 0) {
                throw new DomainException("担当班「{$targetSection->name}」には配下の子班が存在するため、他の親班配下へ変更できません。");
            }
        }

        $parent = $this->sectionRepository->findById($parentSectionId);
        if (! $parent) {
            throw new DomainException('指定された親班が見つかりません。');
        }

        if ($parent->parent_section_id !== null) {
            throw new DomainException('子班を親班として指定することはできません（最大2階層まで）。');
        }

        if (! $parent->isFullDay()) {
            throw new DomainException('個別時間帯担当の班を親班として指定することはできません。');
        }

        return (int) $parent->id;
    }
}
