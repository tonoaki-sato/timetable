<?php

namespace App\Models;

use App\Enums\SectionStaffRole;
use App\Enums\SectionType;
use App\Presenters\EditionSectionPresenter;
use Carbon\Carbon;
use Database\Factories\EditionSectionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection as SupportCollection;

#[Fillable([
    'festival_edition_id',
    'section_id',
    'meeting_point',
    'notes',
])]
class EditionSection extends Model
{
    /** @use HasFactory<EditionSectionFactory> */
    use HasFactory;

    protected ?EditionSectionPresenter $presenterInstance = null;

    /**
     * 表示用 Presenter インスタンスを取得
     */
    public function presenter(): EditionSectionPresenter
    {
        return $this->presenterInstance ??= new EditionSectionPresenter($this);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'festival_edition_id' => 'integer',
            'section_id' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * 所属する開催回次とのリレーション
     *
     * @return BelongsTo<FestivalEdition, $this>
     */
    public function festivalEdition(): BelongsTo
    {
        return $this->belongsTo(FestivalEdition::class, 'festival_edition_id');
    }

    /**
     * 担当班マスターとのリレーション
     *
     * @return BelongsTo<Section, $this>
     */
    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class, 'section_id');
    }

    /**
     * 班所属メンバー配置一覧（班長・計画配置・当日配置）とのリレーション
     *
     * @return HasMany<EditionSectionStaff, $this>
     */
    public function staffAssignments(): HasMany
    {
        return $this->hasMany(EditionSectionStaff::class, 'edition_section_id')
            ->orderByRaw("CASE WHEN role = 'leader' THEN 0 ELSE 1 END")
            ->orderBy('is_day_of')
            ->orderBy('id');
    }

    /**
     * 班所属メンバー一覧との多対多リレーション
     *
     * @return BelongsToMany<Staff, $this>
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(Staff::class, 'edition_section_staff')
            ->withPivot(['id', 'role', 'target_date', 'is_day_of', 'is_fixed', 'notes'])
            ->withTimestamps();
    }

    /**
     * 指定日に有効な班所属配置一覧を取得
     *
     * @return Collection<int, EditionSectionStaff>
     */
    public function staffAssignmentsForDate(Carbon|string|null $date): Collection
    {
        $assignments = $this->relationLoaded('staffAssignments')
            ? $this->staffAssignments
            : $this->staffAssignments()->with('staff')->get();

        if ($date === null) {
            return $assignments;
        }

        return $assignments
            ->filter(static fn (EditionSectionStaff $assignment): bool => $assignment->appliesToDate($date))
            ->values();
    }

    /**
     * 班長/主担当の配置レコード一覧を取得
     *
     * @return Collection<int, EditionSectionStaff>
     */
    public function leaderAssignments(Carbon|string|null $date = null): Collection
    {
        return $this->staffAssignmentsForDate($date)
            ->filter(static fn (EditionSectionStaff $assignment): bool => $assignment->isLeader())
            ->values();
    }

    /**
     * メンバー（班長除く）の配置レコード一覧を取得
     *
     * @return Collection<int, EditionSectionStaff>
     */
    public function memberAssignments(Carbon|string|null $date = null): Collection
    {
        return $this->staffAssignmentsForDate($date)
            ->filter(static fn (EditionSectionStaff $assignment): bool => $assignment->isMember())
            ->values();
    }

    /**
     * 班長/主担当スタッフ（ユニーク）一覧を取得
     *
     * @return SupportCollection<int, Staff>
     */
    public function leaders(Carbon|string|null $date = null): SupportCollection
    {
        return $this->leaderAssignments($date)
            ->map(static fn (EditionSectionStaff $assignment): ?Staff => $assignment->staff)
            ->filter()
            ->unique('id')
            ->values();
    }

    /**
     * 代表の班長/主担当スタッフを取得
     */
    public function primaryLeader(Carbon|string|null $date = null): ?Staff
    {
        return $this->leaders($date)->first();
    }

    /**
     * 班長/主担当の氏名表示文字列を取得（複数名時は「・」連結）
     */
    public function leaderNamesLabel(Carbon|string|null $date = null): string
    {
        return $this->leaders($date)
            ->pluck('name')
            ->filter()
            ->implode('・');
    }

    /**
     * 班長（主担当）が1名以上設定されているか
     */
    public function hasLead(Carbon|string|null $date = null): bool
    {
        return $this->leaderAssignments($date)->isNotEmpty();
    }

    /**
     * 指定スタッフが班長（主担当）かどうか
     */
    public function isLedBy(int $staffId, Carbon|string|null $date = null): bool
    {
        return $this->leaderAssignments($date)
            ->contains(static fn (EditionSectionStaff $assignment): bool => (int) $assignment->staff_id === $staffId);
    }

    /**
     * 回次共通の計画配置（is_day_of = false, target_date = NULL）の班長スタッフID配列
     *
     * @return array<int, int>
     */
    public function plannedCommonLeaderStaffIds(): array
    {
        $assignments = $this->relationLoaded('staffAssignments')
            ? $this->staffAssignments
            : $this->staffAssignments()->get();

        return $assignments
            ->filter(static fn (EditionSectionStaff $a): bool => $a->isLeader() && ! $a->is_day_of && $a->target_date === null)
            ->pluck('staff_id')
            ->map(static fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * 回次共通の計画配置（is_day_of = false, target_date = NULL）のメンバースタッフID配列
     *
     * @return array<int, int>
     */
    public function plannedCommonMemberStaffIds(): array
    {
        $assignments = $this->relationLoaded('staffAssignments')
            ? $this->staffAssignments
            : $this->staffAssignments()->get();

        return $assignments
            ->filter(static fn (EditionSectionStaff $a): bool => $a->isMember() && ! $a->is_day_of && $a->target_date === null)
            ->pluck('staff_id')
            ->map(static fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * 班長および対象日の所属メンバーを合算したユニークスタッフID配列を取得
     *
     * @return array<int, int>
     */
    public function allUniqueMemberStaffIds(Carbon|string|null $date = null): array
    {
        return $this->staffAssignmentsForDate($date)
            ->pluck('staff_id')
            ->map(static fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * 指定スタッフが全日程共通で班長か判定するクエリヘルパー用
     */
    public function hasLeaderRoleValue(SectionStaffRole $role): bool
    {
        return $role === SectionStaffRole::Leader;
    }

    /**
     * 本部（応援派遣元）班かどうか判定（マスター委譲）
     */
    public function isHeadquarters(): bool
    {
        return (bool) ($this->section?->is_headquarters ?? false);
    }

    /**
     * 稼働区分文字列（マスター委譲）
     */
    public function getSectionTypeAttribute(): string
    {
        return (string) ($this->section?->section_type ?? SectionType::FullDay->value);
    }

    /**
     * 稼働区分 Enum（マスター委譲）
     */
    public function getSectionTypeEnumAttribute(): SectionType
    {
        return $this->section?->section_type_enum ?? SectionType::FullDay;
    }

    /**
     * 終日担当か判定
     */
    public function isFullDay(): bool
    {
        return $this->section_type_enum === SectionType::FullDay;
    }

    /**
     * 個別時間帯担当か判定
     */
    public function isTimeSlot(): bool
    {
        return $this->section_type_enum === SectionType::TimeSlot;
    }

    /**
     * トップレベル（親班未設定）か判定（マスター委譲）
     */
    public function isTopLevel(): bool
    {
        return $this->section?->isTopLevel() ?? true;
    }

    /**
     * 親班を持つ子班か判定（マスター委譲）
     */
    public function hasParent(): bool
    {
        return $this->section?->hasParent() ?? false;
    }

    /**
     * トップレベルの終日担当班（班長が適用される親班）か判定
     */
    public function isTopLevelFullDay(): bool
    {
        return $this->isTopLevel() && $this->isFullDay();
    }

    /**
     * リーダー呼称（親班=班長、子班または個別時間帯担当=主担当）を取得
     */
    public function leadRoleLabel(): string
    {
        if ($this->hasParent() || $this->isTimeSlot()) {
            return '主担当';
        }

        return '班長';
    }

    /**
     * 担当班名（マスター委譲）
     */
    public function getNameAttribute(): string
    {
        return (string) ($this->section?->name ?? '');
    }

    /**
     * テーマカラー（マスター委譲）
     */
    public function getColorAttribute(): string
    {
        return (string) ($this->section?->color ?? 'slate');
    }

    /**
     * アイコン（マスター委譲）
     */
    public function getIconAttribute(): ?string
    {
        return $this->section?->icon;
    }

    /**
     * 標準役割概要（マスター委譲）
     */
    public function getDescriptionAttribute(): ?string
    {
        return $this->section?->description;
    }

    /**
     * 表示順（マスター委譲）
     */
    public function getDisplayOrderAttribute(): int
    {
        return (int) ($this->section?->display_order ?? 0);
    }
}
