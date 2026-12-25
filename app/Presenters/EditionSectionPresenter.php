<?php

namespace App\Presenters;

use App\Enums\SectionType;
use App\Models\EditionSection;
use App\Models\EditionSectionStaff;
use Illuminate\Support\Collection;

class EditionSectionPresenter
{
    public function __construct(
        protected EditionSection $editionSection
    ) {}

    /**
     * カラーバッジ表示用のCSSクラス配列を取得（担当班マスター設定に委譲）
     *
     * @return array{badge: string, border: string, bg: string, text: string}
     */
    public function colorClasses(): array
    {
        return SectionPresenter::colorClassesFor($this->editionSection->color);
    }

    /**
     * アイコン表示用文字列を取得（未設定時は '📋'）
     */
    public function iconLabel(): string
    {
        return $this->editionSection->section?->presenter()->iconLabel() ?? '📋';
    }

    /**
     * 稼働区分 Enum を取得（マスター委譲）
     */
    public function sectionTypeEnum(): SectionType
    {
        return $this->editionSection->section_type_enum;
    }

    /**
     * 稼働区分表示ラベルを取得
     */
    public function sectionTypeLabel(): string
    {
        return $this->sectionTypeEnum()->label();
    }

    /**
     * 稼働区分短縮バッジラベルを取得
     */
    public function sectionTypeShortLabel(): string
    {
        return $this->sectionTypeEnum()->shortLabel();
    }

    /**
     * 稼働区分アイコンを取得
     */
    public function sectionTypeIcon(): string
    {
        return $this->sectionTypeEnum()->icon();
    }

    /**
     * 稼働区分バッジCSSクラスを取得
     */
    public function sectionTypeBadgeClasses(): string
    {
        return $this->sectionTypeEnum()->badgeClasses();
    }

    /**
     * リーダー呼称（親班=班長、子班または個別時間帯担当=主担当）を取得
     */
    public function leadRoleLabel(): string
    {
        return $this->editionSection->isTopLevelFullDay() ? '班長' : '主担当';
    }

    /**
     * リーダーアイコン（親班=👑、子班・個別時間帯=👤）を取得
     */
    public function leadRoleIcon(): string
    {
        return $this->editionSection->isTopLevelFullDay() ? '👑' : '👤';
    }

    /**
     * 進行表マトリクス・PDF用のアイコン表示文字列を取得（未設定時は '◆'）
     */
    public function matrixIconLabel(): string
    {
        return $this->editionSection->section?->presenter()->matrixIconLabel() ?? '◆';
    }

    /**
     * 代表班長の苗字（短縮名）を取得
     */
    public function leadShortName(): string
    {
        $leaders = $this->editionSection->leaders();
        if ($leaders->isEmpty()) {
            return '';
        }

        return $leaders
            ->map(static fn ($staff): string => explode(' ', $staff->name)[0] ?? $staff->name)
            ->implode('・');
    }

    /**
     * PDF進行表ヘッダー用の班長表記（例: '（佐藤さん）'）
     */
    public function pdfLeadSuffix(): string
    {
        $leaders = $this->editionSection->leaders();
        if ($leaders->isEmpty()) {
            return '';
        }

        $formatted = $leaders->map(static function ($staff): string {
            $short = explode(' ', $staff->name)[0] ?? $staff->name;

            return (str_ends_with($short, 'さん') || str_ends_with($short, '外'))
                ? $short
                : "{$short}さん";
        })->implode('・');

        return "（{$formatted}）";
    }

    /**
     * 詳細・編集モーダル用ペイロード配列を生成
     *
     * @param  Collection<int, EditionSection>|null  $childEditionSections
     * @return array<string, mixed>
     */
    public function toModalPayload(?Collection $childEditionSections = null, ?EditionSection $parentEditionSection = null): array
    {
        $isHeadquarters = $this->editionSection->isHeadquarters();
        $memberAssignments = $this->editionSection->staffAssignments
            ->map(static fn (EditionSectionStaff $assignment): array => [
                'id' => (int) $assignment->id,
                'staff_id' => (int) $assignment->staff_id,
                'name' => (string) ($assignment->staff?->name ?? ''),
                'affiliation' => $assignment->staff?->affiliation,
                'role' => $assignment->role_enum->value,
                'role_label' => $assignment->role_enum->shortLabel(),
                'is_day_of' => $assignment->isDayOf(),
                'is_fixed' => $isHeadquarters ? false : $assignment->isFixed(),
                'target_date' => $assignment->target_date?->toDateString(),
            ])
            ->values()
            ->all();

        $section = $this->editionSection->section;
        $parentMaster = $section?->relationLoaded('parentSection') ? $section->parentSection : null;
        $taskGroupsPayload = ($section && $section->relationLoaded('taskGroups'))
            ? $section->taskGroups
                ->map(static fn ($group): array => [
                    'id' => (int) $group->id,
                    'name' => (string) $group->name,
                    'icon' => $group->presenter()->iconLabel(),
                    'tasks_count' => array_key_exists('tasks_count', $group->getAttributes())
                        ? (int) $group->getAttribute('tasks_count')
                        : 0,
                ])
                ->values()
                ->all()
            : [];

        $childrenPayload = ($childEditionSections ?? collect())
            ->map(static fn (EditionSection $child): array => [
                'id' => (int) $child->id,
                'name' => $child->name,
                'icon' => $child->presenter()->iconLabel(),
                'section_type_short_label' => $child->presenter()->sectionTypeShortLabel(),
                'leader_names' => $child->leaderNamesLabel(),
            ])
            ->values()
            ->all();

        return [
            'id' => (int) $this->editionSection->id,
            'festival_edition_id' => (int) $this->editionSection->festival_edition_id,
            'section_id' => (int) $this->editionSection->section_id,
            'name' => $this->editionSection->name,
            'icon' => $this->iconLabel(),
            'section_type' => $this->sectionTypeEnum()->value,
            'section_type_label' => $this->sectionTypeLabel(),
            'section_type_short_label' => $this->sectionTypeShortLabel(),
            'section_type_icon' => $this->sectionTypeIcon(),
            'section_type_badge_classes' => $this->sectionTypeBadgeClasses(),
            'is_headquarters' => $isHeadquarters,
            'parent_section_id' => $section?->parent_section_id !== null ? (int) $section->parent_section_id : null,
            'parent_section_name' => $parentEditionSection?->name ?? $parentMaster?->name,
            'parent_section_icon' => $parentEditionSection?->presenter()->iconLabel() ?? $parentMaster?->presenter()->iconLabel(),
            'parent_leader_names' => $parentEditionSection?->leaderNamesLabel(),
            'is_child' => $this->editionSection->hasParent(),
            'children_count' => count($childrenPayload),
            'children' => $childrenPayload,
            'task_groups' => $taskGroupsPayload,
            'lead_role_label' => $this->leadRoleLabel(),
            'lead_role_icon' => $this->leadRoleIcon(),
            'description' => $this->editionSection->description,
            'display_order' => $this->editionSection->display_order,
            'meeting_point' => $this->editionSection->meeting_point,
            'notes' => $this->editionSection->notes,
            'leader_staff_ids' => $this->editionSection->plannedCommonLeaderStaffIds(),
            'leader_names' => $this->editionSection->leaderNamesLabel(),
            'member_staff_ids' => $this->editionSection->plannedCommonMemberStaffIds(),
            'member_assignments' => $memberAssignments,
            'update_url' => route('assignments.sections.update', $this->editionSection),
            'destroy_url' => route('assignments.sections.destroy', $this->editionSection),
        ];
    }
}
