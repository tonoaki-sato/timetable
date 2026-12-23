<?php

namespace App\Presenters;

use App\Enums\LaneType;
use App\Models\EditionLane;
use App\Models\EditionLaneStaff;
use Illuminate\Support\Collection;

class EditionLanePresenter
{
    public function __construct(
        protected EditionLane $editionLane
    ) {}

    /**
     * カラーバッジ表示用のCSSクラス配列を取得（担当班マスター設定に委譲）
     *
     * @return array{badge: string, border: string, bg: string, text: string}
     */
    public function colorClasses(): array
    {
        return LanePresenter::colorClassesFor($this->editionLane->color);
    }

    /**
     * アイコン表示用文字列を取得（未設定時は '📋'）
     */
    public function iconLabel(): string
    {
        return $this->editionLane->lane?->presenter()->iconLabel() ?? '📋';
    }

    /**
     * 稼働区分 Enum を取得（マスター委譲）
     */
    public function laneTypeEnum(): LaneType
    {
        return $this->editionLane->lane_type_enum;
    }

    /**
     * 稼働区分表示ラベルを取得
     */
    public function laneTypeLabel(): string
    {
        return $this->laneTypeEnum()->label();
    }

    /**
     * 稼働区分短縮バッジラベルを取得
     */
    public function laneTypeShortLabel(): string
    {
        return $this->laneTypeEnum()->shortLabel();
    }

    /**
     * 稼働区分アイコンを取得
     */
    public function laneTypeIcon(): string
    {
        return $this->laneTypeEnum()->icon();
    }

    /**
     * 稼働区分バッジCSSクラスを取得
     */
    public function laneTypeBadgeClasses(): string
    {
        return $this->laneTypeEnum()->badgeClasses();
    }

    /**
     * リーダー呼称（親班=班長、子班または個別時間帯担当=主担当）を取得
     */
    public function leadRoleLabel(): string
    {
        return $this->editionLane->leadRoleLabel();
    }

    /**
     * リーダーアイコン（親班=👑、子班・個別時間帯=👤）を取得
     */
    public function leadRoleIcon(): string
    {
        return $this->editionLane->isTopLevelFullDay() ? '👑' : '👤';
    }

    /**
     * 進行表マトリクス・PDF用のアイコン表示文字列を取得（未設定時は '◆'）
     */
    public function matrixIconLabel(): string
    {
        return $this->editionLane->lane?->presenter()->matrixIconLabel() ?? '◆';
    }

    /**
     * 班長の苗字（短縮名）を取得
     */
    public function leadShortName(): string
    {
        $leadStaff = $this->editionLane->leadStaff;
        if (! $leadStaff) {
            return '';
        }

        return explode(' ', $leadStaff->name)[0] ?? $leadStaff->name;
    }

    /**
     * PDF進行表ヘッダー用の班長表記（例: '（佐藤さん）'）
     */
    public function pdfLeadSuffix(): string
    {
        $leadName = $this->leadShortName();
        if ($leadName === '') {
            return '';
        }

        return (str_ends_with($leadName, 'さん') || str_ends_with($leadName, '外'))
            ? "（{$leadName}）"
            : "（{$leadName}さん）";
    }

    /**
     * 詳細・編集モーダル用ペイロード配列を生成
     *
     * @param  Collection<int, EditionLane>|null  $childEditionLanes
     * @return array<string, mixed>
     */
    public function toModalPayload(?Collection $childEditionLanes = null, ?EditionLane $parentEditionLane = null): array
    {
        $isHeadquarters = $this->editionLane->isHeadquarters();
        $memberAssignments = $this->editionLane->staffAssignments
            ->map(static fn (EditionLaneStaff $assignment): array => [
                'id' => (int) $assignment->id,
                'staff_id' => (int) $assignment->staff_id,
                'name' => (string) ($assignment->staff?->name ?? ''),
                'affiliation' => $assignment->staff?->affiliation,
                'assignment_phase' => $assignment->assignment_phase_enum->value,
                'phase_label' => $assignment->assignment_phase_enum->shortLabel(),
                'mobility_type' => $assignment->mobility_type_enum->value,
                'mobility_label' => $isHeadquarters ? '流動' : $assignment->mobility_type_enum->shortLabel(),
                'target_date' => $assignment->target_date?->toDateString(),
            ])
            ->values()
            ->all();

        $lane = $this->editionLane->lane;
        $parentMaster = $lane?->relationLoaded('parentLane') ? $lane->parentLane : null;
        $taskGroupsPayload = ($lane && $lane->relationLoaded('taskGroups'))
            ? $lane->taskGroups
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

        $childrenPayload = ($childEditionLanes ?? collect())
            ->map(static fn (EditionLane $child): array => [
                'id' => (int) $child->id,
                'name' => $child->name,
                'icon' => $child->presenter()->iconLabel(),
                'lane_type_short_label' => $child->presenter()->laneTypeShortLabel(),
                'lead_staff_name' => $child->leadStaff?->name,
            ])
            ->values()
            ->all();

        return [
            'id' => (int) $this->editionLane->id,
            'festival_edition_id' => (int) $this->editionLane->festival_edition_id,
            'lane_id' => (int) $this->editionLane->lane_id,
            'name' => $this->editionLane->name,
            'icon' => $this->iconLabel(),
            'lane_type' => $this->laneTypeEnum()->value,
            'lane_type_label' => $this->laneTypeLabel(),
            'lane_type_short_label' => $this->laneTypeShortLabel(),
            'lane_type_icon' => $this->laneTypeIcon(),
            'lane_type_badge_classes' => $this->laneTypeBadgeClasses(),
            'is_headquarters' => $this->editionLane->isHeadquarters(),
            'parent_lane_id' => $lane?->parent_lane_id !== null ? (int) $lane->parent_lane_id : null,
            'parent_lane_name' => $parentEditionLane?->name ?? $parentMaster?->name,
            'parent_lane_icon' => $parentEditionLane?->presenter()->iconLabel() ?? $parentMaster?->presenter()->iconLabel(),
            'parent_lead_name' => $parentEditionLane?->leadStaff?->name,
            'is_child' => $this->editionLane->hasParent(),
            'children_count' => count($childrenPayload),
            'children' => $childrenPayload,
            'task_groups' => $taskGroupsPayload,
            'lead_role_label' => $this->leadRoleLabel(),
            'lead_role_icon' => $this->leadRoleIcon(),
            'description' => $this->editionLane->description,
            'display_order' => $this->editionLane->display_order,
            'notes' => $this->editionLane->notes,
            'lead_staff_id' => $this->editionLane->lead_staff_id !== null ? (int) $this->editionLane->lead_staff_id : null,
            'lead_staff_name' => $this->editionLane->leadStaff?->name,
            'member_staff_ids' => array_values(array_map('intval', $this->editionLane->plannedCommonStaffIds())),
            'member_assignments' => $memberAssignments,
            'update_url' => route('edition-lanes.update', $this->editionLane),
            'destroy_url' => route('edition-lanes.destroy', $this->editionLane),
        ];
    }
}
