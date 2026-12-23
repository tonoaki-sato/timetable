<?php

namespace App\Models;

use App\Enums\AssignmentPhase;
use App\Enums\LaneType;
use App\Presenters\EditionLanePresenter;
use Carbon\Carbon;
use Database\Factories\EditionLaneFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'festival_edition_id',
    'lane_id',
    'lead_staff_id',
    'notes',
])]
class EditionLane extends Model
{
    /** @use HasFactory<EditionLaneFactory> */
    use HasFactory;

    protected ?EditionLanePresenter $presenterInstance = null;

    /**
     * 表示用 Presenter インスタンスを取得
     */
    public function presenter(): EditionLanePresenter
    {
        return $this->presenterInstance ??= new EditionLanePresenter($this);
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
            'lane_id' => 'integer',
            'lead_staff_id' => 'integer',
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
     * @return BelongsTo<Lane, $this>
     */
    public function lane(): BelongsTo
    {
        return $this->belongsTo(Lane::class, 'lane_id');
    }

    /**
     * 班長（主担当スタッフ）とのリレーション
     *
     * @return BelongsTo<Staff, $this>
     */
    public function leadStaff(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'lead_staff_id');
    }

    /**
     * 班所属メンバー配置一覧（計画配置・当日配置）とのリレーション
     *
     * @return HasMany<EditionLaneStaff, $this>
     */
    public function staffAssignments(): HasMany
    {
        return $this->hasMany(EditionLaneStaff::class, 'edition_lane_id')
            ->orderByRaw("CASE WHEN assignment_phase = 'planned' THEN 0 ELSE 1 END")
            ->orderBy('id');
    }

    /**
     * 班所属メンバー一覧との多対多リレーション
     *
     * @return BelongsToMany<Staff, $this>
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(Staff::class, 'edition_lane_staff')
            ->withPivot(['id', 'assignment_phase', 'mobility_type', 'target_date', 'notes'])
            ->withTimestamps();
    }

    /**
     * 指定日に有効な班所属メンバー配置一覧を取得
     *
     * @return Collection<int, EditionLaneStaff>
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
            ->filter(static fn (EditionLaneStaff $assignment): bool => $assignment->appliesToDate($date))
            ->values();
    }

    /**
     * 回次共通の計画配置メンバー（assignment_phase = planned, target_date = NULL）のユニークスタッフID配列
     *
     * @return array<int, int>
     */
    public function plannedCommonStaffIds(): array
    {
        $assignments = $this->relationLoaded('staffAssignments')
            ? $this->staffAssignments
            : $this->staffAssignments()->get();

        return $assignments
            ->filter(static fn (EditionLaneStaff $assignment): bool => $assignment->assignment_phase_enum === AssignmentPhase::Planned && $assignment->target_date === null)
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
        $ids = [];
        if ($this->lead_staff_id !== null) {
            $ids[(int) $this->lead_staff_id] = (int) $this->lead_staff_id;
        }

        foreach ($this->staffAssignmentsForDate($date) as $assignment) {
            $ids[(int) $assignment->staff_id] = (int) $assignment->staff_id;
        }

        return array_values($ids);
    }

    /**
     * 本部（応援派遣元）班かどうか判定（マスター委譲）
     */
    public function isHeadquarters(): bool
    {
        return (bool) ($this->lane?->is_headquarters ?? false);
    }

    /**
     * 班長（主担当）が設定されているか
     */
    public function hasLead(): bool
    {
        return $this->lead_staff_id !== null;
    }

    /**
     * 稼働区分文字列（マスター委譲）
     */
    public function getLaneTypeAttribute(): string
    {
        return (string) ($this->lane?->lane_type ?? LaneType::FullDay->value);
    }

    /**
     * 稼働区分 Enum（マスター委譲）
     */
    public function getLaneTypeEnumAttribute(): LaneType
    {
        return $this->lane?->lane_type_enum ?? LaneType::FullDay;
    }

    /**
     * 終日担当か判定
     */
    public function isFullDay(): bool
    {
        return $this->lane_type_enum === LaneType::FullDay;
    }

    /**
     * 個別時間帯担当か判定
     */
    public function isTimeSlot(): bool
    {
        return $this->lane_type_enum === LaneType::TimeSlot;
    }

    /**
     * トップレベル（親班未設定）か判定（マスター委譲）
     */
    public function isTopLevel(): bool
    {
        return $this->lane?->isTopLevel() ?? true;
    }

    /**
     * 親班を持つ子班か判定（マスター委譲）
     */
    public function hasParent(): bool
    {
        return $this->lane?->hasParent() ?? false;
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
        return (string) ($this->lane?->name ?? '');
    }

    /**
     * テーマカラー（マスター委譲）
     */
    public function getColorAttribute(): string
    {
        return (string) ($this->lane?->color ?? 'slate');
    }

    /**
     * アイコン（マスター委譲）
     */
    public function getIconAttribute(): ?string
    {
        return $this->lane?->icon;
    }

    /**
     * 標準役割概要（マスター委譲）
     */
    public function getDescriptionAttribute(): ?string
    {
        return $this->lane?->description;
    }

    /**
     * 表示順（マスター委譲）
     */
    public function getDisplayOrderAttribute(): int
    {
        return (int) ($this->lane?->display_order ?? 0);
    }
}
