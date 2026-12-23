<?php

namespace App\Presenters;

use App\Enums\SectionType;
use App\Models\FestivalEdition;
use App\Models\Section;

class SectionPresenter
{
    /**
     * テーマカラーの選択肢定義
     *
     * @var array<string, string>
     */
    public const array COLOR_OPTIONS = [
        'amber' => 'アンバー（橙）',
        'sky' => 'スカイ（空）',
        'emerald' => 'エメラルド（緑）',
        'purple' => 'パープル（紫）',
        'pink' => 'ピンク（桃）',
        'red' => 'レッド（赤）',
        'orange' => 'オレンジ（朱）',
        'indigo' => 'インディゴ（藍）',
        'teal' => 'ティール（青緑）',
        'yellow' => 'イエロー（黄）',
        'slate' => 'スレート（灰）',
    ];

    /**
     * カラーパレット選択肢のボタンスタイル・ドット色・バッジ色定義
     *
     * @var array<string, array{btn: string, dot: string, badge: string}>
     */
    public const array COLOR_PALETTE_MAP = [
        'amber' => ['btn' => 'border-amber-300 bg-amber-50 text-amber-800', 'dot' => 'bg-amber-500', 'badge' => 'bg-amber-100 text-amber-800 border-amber-300'],
        'sky' => ['btn' => 'border-sky-300 bg-sky-50 text-sky-800', 'dot' => 'bg-sky-500', 'badge' => 'bg-sky-100 text-sky-800 border-sky-300'],
        'emerald' => ['btn' => 'border-emerald-300 bg-emerald-50 text-emerald-800', 'dot' => 'bg-emerald-500', 'badge' => 'bg-emerald-100 text-emerald-800 border-emerald-300'],
        'purple' => ['btn' => 'border-purple-300 bg-purple-50 text-purple-800', 'dot' => 'bg-purple-500', 'badge' => 'bg-purple-100 text-purple-800 border-purple-300'],
        'pink' => ['btn' => 'border-pink-300 bg-pink-50 text-pink-800', 'dot' => 'bg-pink-500', 'badge' => 'bg-pink-100 text-pink-800 border-pink-300'],
        'red' => ['btn' => 'border-rose-300 bg-rose-50 text-rose-800', 'dot' => 'bg-rose-500', 'badge' => 'bg-rose-100 text-rose-800 border-rose-300'],
        'orange' => ['btn' => 'border-orange-300 bg-orange-50 text-orange-800', 'dot' => 'bg-orange-500', 'badge' => 'bg-orange-100 text-orange-800 border-orange-300'],
        'indigo' => ['btn' => 'border-indigo-300 bg-indigo-50 text-indigo-800', 'dot' => 'bg-indigo-500', 'badge' => 'bg-indigo-100 text-indigo-800 border-indigo-300'],
        'teal' => ['btn' => 'border-teal-300 bg-teal-50 text-teal-800', 'dot' => 'bg-teal-500', 'badge' => 'bg-teal-100 text-teal-800 border-teal-300'],
        'yellow' => ['btn' => 'border-yellow-300 bg-yellow-50 text-yellow-800', 'dot' => 'bg-yellow-400', 'badge' => 'bg-yellow-100 text-yellow-800 border-yellow-300'],
        'slate' => ['btn' => 'border-slate-300 bg-slate-50 text-slate-800', 'dot' => 'bg-slate-500', 'badge' => 'bg-slate-100 text-slate-800 border-slate-300'],
    ];

    /**
     * アイコン絵文字プリセット一覧
     *
     * @var array<int, string>
     */
    public const array EMOJI_PRESETS = ['🔺', '🚰', '🚻', '🚨', '🎈', '🏮', '🧺', '🏛️', '🧹', '🪧', '🚚', '📢', '🎪', '🛡️', '⚡', '📦', '🚑', '🅿️'];

    public function __construct(
        protected Section $section
    ) {}

    /**
     * 指定カラーキーのパレット定義を取得
     *
     * @return array{btn: string, dot: string, badge: string}
     */
    public static function paletteFor(string $colorKey): array
    {
        return self::COLOR_PALETTE_MAP[$colorKey] ?? self::COLOR_PALETTE_MAP['slate'];
    }

    /**
     * スタッフタイムライン用ガントブロックの配色CSSクラスを取得
     */
    public static function timelineBadgeClassFor(string $color): string
    {
        return match ($color) {
            'amber' => 'bg-amber-100 border-amber-300 text-amber-900',
            'sky' => 'bg-sky-100 border-sky-300 text-sky-900',
            'emerald' => 'bg-emerald-100 border-emerald-300 text-emerald-900',
            'purple' => 'bg-purple-100 border-purple-400/30 text-purple-900',
            'pink' => 'bg-pink-100 border-pink-300 text-pink-900',
            'red' => 'bg-rose-100 border-rose-300 text-rose-900',
            'orange' => 'bg-orange-100 border-orange-300 text-orange-900',
            'teal' => 'bg-teal-100 border-teal-300 text-teal-900',
            default => 'bg-indigo-100 border-indigo-300 text-indigo-900',
        };
    }

    /**
     * 定常タスク用ガントバーのCSSクラスを取得（左太枠＋淡色ベース帯）
     */
    public static function timelineRoutineBarClassFor(string $color): string
    {
        return match ($color) {
            'amber' => 'bg-amber-50/95 border-amber-300 border-l-4 border-l-amber-500 text-amber-950',
            'sky' => 'bg-sky-50/95 border-sky-300 border-l-4 border-l-sky-500 text-sky-950',
            'emerald' => 'bg-emerald-50/95 border-emerald-300 border-l-4 border-l-emerald-500 text-emerald-950',
            'purple' => 'bg-purple-50/95 border-purple-300 border-l-4 border-l-purple-500 text-purple-950',
            'pink' => 'bg-pink-50/95 border-pink-300 border-l-4 border-l-pink-500 text-pink-950',
            'red' => 'bg-rose-50/95 border-rose-300 border-l-4 border-l-rose-500 text-rose-950',
            'orange' => 'bg-orange-50/95 border-orange-300 border-l-4 border-l-orange-500 text-orange-950',
            'teal' => 'bg-teal-50/95 border-teal-300 border-l-4 border-l-teal-500 text-teal-950',
            'yellow' => 'bg-yellow-50/95 border-yellow-400 border-l-4 border-l-yellow-500 text-yellow-950',
            'slate' => 'bg-slate-100/95 border-slate-300 border-l-4 border-l-slate-500 text-slate-900',
            default => 'bg-indigo-50/95 border-indigo-300 border-l-4 border-l-indigo-500 text-indigo-950',
        };
    }

    /**
     * スポットタスク用ガントバーのCSSクラスを取得（ソリッドアクセント帯）
     */
    public static function timelineSpotBarClassFor(string $color): string
    {
        return match ($color) {
            'amber' => 'bg-amber-100 border-amber-400 text-amber-950',
            'sky' => 'bg-sky-100 border-sky-400 text-sky-950',
            'emerald' => 'bg-emerald-100 border-emerald-400 text-emerald-950',
            'purple' => 'bg-purple-100 border-purple-400 text-purple-950',
            'pink' => 'bg-pink-100 border-pink-400 text-pink-950',
            'red' => 'bg-rose-100 border-rose-400 text-rose-950',
            'orange' => 'bg-orange-100 border-orange-400 text-orange-950',
            'teal' => 'bg-teal-100 border-teal-400 text-teal-950',
            'yellow' => 'bg-yellow-100 border-yellow-500 text-yellow-950',
            'slate' => 'bg-slate-200 border-slate-400 text-slate-900',
            default => 'bg-indigo-100 border-indigo-400 text-indigo-950',
        };
    }

    /**
     * カラーバッジ表示用のCSSクラス配列を取得
     *
     * @return array{badge: string, border: string, bg: string, text: string}
     */
    public function colorClasses(): array
    {
        return self::colorClassesFor((string) $this->section->color);
    }

    /**
     * アイコン表示用文字列を取得（未設定時は '📋'）
     */
    public function iconLabel(): string
    {
        return $this->section->icon ?: '📋';
    }

    /**
     * 進行表マトリクス・PDF用のアイコン表示文字列を取得（未設定時は '◆'）
     */
    public function matrixIconLabel(): string
    {
        return $this->section->icon ?: '◆';
    }

    /**
     * 稼働区分 Enum を取得
     */
    public function sectionTypeEnum(): SectionType
    {
        return $this->section->section_type_enum;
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
        return $this->section->leadRoleLabel();
    }

    /**
     * リーダーアイコン（親班=👑、子班・個別時間帯=👤）を取得
     */
    public function leadRoleIcon(): string
    {
        return $this->section->isTopLevelFullDay() ? '👑' : '👤';
    }

    /**
     * 詳細・編集モーダル用ペイロード配列を生成
     *
     * @return array<string, mixed>
     */
    public function toModalPayload(): array
    {
        $editionsCollection = $this->section->relationLoaded('editionSections')
            ? $this->section->editionSections
                ->pluck('festivalEdition')
                ->filter()
                ->unique('id')
                ->sortByDesc(static fn (FestivalEdition $e): array => [(int) $e->year, (int) $e->id])
            : $this->section->festivalEditions()->orderByDesc('year')->get();

        $editionsPayload = $editionsCollection
            ->map(static function (FestivalEdition $edition): array {
                return [
                    'id' => (int) $edition->id,
                    'name' => (string) $edition->name,
                    'year' => (int) $edition->year,
                    'edition_number' => $edition->edition_number,
                ];
            })
            ->values()
            ->all();

        $childrenCount = array_key_exists('child_sections_count', $this->section->getAttributes())
            ? (int) $this->section->getAttribute('child_sections_count')
            : ($this->section->relationLoaded('childSections')
                ? $this->section->childSections->count()
                : $this->section->childSections()->count());

        $childrenPayload = $this->section->relationLoaded('childSections')
            ? $this->section->childSections
                ->map(static fn (Section $child): array => [
                    'id' => (int) $child->id,
                    'name' => (string) $child->name,
                    'icon' => $child->presenter()->iconLabel(),
                    'section_type_short_label' => $child->presenter()->sectionTypeShortLabel(),
                ])
                ->values()
                ->all()
            : [];

        $taskGroupsPayload = $this->section->relationLoaded('taskGroups')
            ? $this->section->taskGroups
                ->map(fn ($group): array => [
                    'id' => (int) $group->id,
                    'name' => (string) $group->name,
                    'icon' => $group->presenter()->iconLabel(),
                    'tasks_count' => array_key_exists('tasks_count', $group->getAttributes())
                        ? (int) $group->getAttribute('tasks_count')
                        : ($group->relationLoaded('tasks') ? $group->tasks->count() : $group->tasks()->count()),
                ])
                ->values()
                ->all()
            : [];

        $parentSection = $this->section->relationLoaded('parentSection') ? $this->section->parentSection : $this->section->parentSection()->first();

        return [
            'id' => (int) $this->section->id,
            'parent_section_id' => $this->section->parent_section_id !== null ? (int) $this->section->parent_section_id : null,
            'parent_section_name' => $parentSection?->name,
            'parent_section_icon' => $parentSection?->presenter()->iconLabel(),
            'is_child' => $this->section->hasParent(),
            'children_count' => $childrenCount,
            'children' => $childrenPayload,
            'lead_role_label' => $this->leadRoleLabel(),
            'lead_role_icon' => $this->leadRoleIcon(),
            'name' => (string) $this->section->name,
            'section_type' => $this->sectionTypeEnum()->value,
            'section_type_label' => $this->sectionTypeLabel(),
            'section_type_short_label' => $this->sectionTypeShortLabel(),
            'section_type_icon' => $this->sectionTypeIcon(),
            'section_type_badge_classes' => $this->sectionTypeBadgeClasses(),
            'is_headquarters' => (bool) $this->section->is_headquarters,
            'color' => (string) $this->section->color,
            'color_label' => self::COLOR_OPTIONS[$this->section->color] ?? (string) $this->section->color,
            'color_classes' => $this->colorClasses(),
            'icon' => $this->section->icon,
            'icon_label' => $this->iconLabel(),
            'description' => $this->section->description,
            'display_order' => (int) $this->section->display_order,
            'is_active' => (bool) $this->section->is_active,
            'edition_sections_count' => (int) ($this->section->edition_sections_count ?? $this->section->editionSections()->count()),
            'task_groups_count' => (int) ($this->section->task_groups_count ?? $this->section->taskGroups()->count()),
            'tasks_count' => (int) ($this->section->tasks_count ?? $this->section->tasks()->count()),
            'task_groups' => $taskGroupsPayload,
            'editions' => $editionsPayload,
            'update_url' => route('sections.update', $this->section),
            'destroy_url' => route('sections.destroy', $this->section),
        ];
    }

    /**
     * 指定カラーキーのCSSクラス配列を取得
     *
     * @return array{badge: string, border: string, bg: string, text: string}
     */
    public static function colorClassesFor(string $color): array
    {
        return match ($color) {
            'amber' => [
                'badge' => 'bg-amber-100 text-amber-800 border-amber-300',
                'border' => 'border-amber-300',
                'bg' => 'bg-amber-50',
                'text' => 'text-amber-800',
            ],
            'sky' => [
                'badge' => 'bg-sky-100 text-sky-800 border-sky-300',
                'border' => 'border-sky-300',
                'bg' => 'bg-sky-50',
                'text' => 'text-sky-800',
            ],
            'emerald' => [
                'badge' => 'bg-emerald-100 text-emerald-800 border-emerald-300',
                'border' => 'border-emerald-300',
                'bg' => 'bg-emerald-50',
                'text' => 'text-emerald-800',
            ],
            'purple' => [
                'badge' => 'bg-purple-100 text-purple-800 border-purple-300',
                'border' => 'border-purple-300',
                'bg' => 'bg-purple-50',
                'text' => 'text-purple-800',
            ],
            'pink' => [
                'badge' => 'bg-pink-100 text-pink-800 border-pink-300',
                'border' => 'border-pink-300',
                'bg' => 'bg-pink-50',
                'text' => 'text-pink-800',
            ],
            'red' => [
                'badge' => 'bg-rose-100 text-rose-800 border-rose-300',
                'border' => 'border-rose-300',
                'bg' => 'bg-rose-50',
                'text' => 'text-rose-800',
            ],
            'orange' => [
                'badge' => 'bg-orange-100 text-orange-800 border-orange-300',
                'border' => 'border-orange-300',
                'bg' => 'bg-orange-50',
                'text' => 'text-orange-800',
            ],
            'indigo' => [
                'badge' => 'bg-indigo-100 text-indigo-800 border-indigo-300',
                'border' => 'border-indigo-300',
                'bg' => 'bg-indigo-50',
                'text' => 'text-indigo-800',
            ],
            'teal' => [
                'badge' => 'bg-teal-100 text-teal-800 border-teal-300',
                'border' => 'border-teal-300',
                'bg' => 'bg-teal-50',
                'text' => 'text-teal-800',
            ],
            'yellow' => [
                'badge' => 'bg-yellow-100 text-yellow-800 border-yellow-300',
                'border' => 'border-yellow-500',
                'bg' => 'bg-yellow-50',
                'text' => 'text-yellow-800',
            ],
            default => [
                'badge' => 'bg-slate-100 text-slate-800 border-slate-300',
                'border' => 'border-slate-300',
                'bg' => 'bg-slate-50',
                'text' => 'text-slate-800',
            ],
        };
    }

    /**
     * 班別セクションカード左端アクセントボーダー用のCSSクラスを取得
     */
    public static function groupAccentBorderFor(string $color): string
    {
        return match ($color) {
            'amber' => 'border-l-amber-500',
            'sky' => 'border-l-sky-500',
            'emerald' => 'border-l-emerald-500',
            'purple' => 'border-l-purple-500',
            'pink' => 'border-l-pink-500',
            'red' => 'border-l-rose-500',
            'orange' => 'border-l-orange-500',
            'indigo' => 'border-l-indigo-500',
            'teal' => 'border-l-teal-500',
            'yellow' => 'border-l-yellow-500',
            default => 'border-l-slate-400',
        };
    }
}
