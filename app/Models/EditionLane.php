<?php

namespace App\Models;

use App\Enums\LaneType;
use App\Presenters\EditionLanePresenter;
use Database\Factories\EditionLaneFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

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
     * 固定スタッフ一覧との多対多リレーション
     *
     * @return BelongsToMany<Staff, $this>
     */
    public function fixedStaff(): BelongsToMany
    {
        return $this->belongsToMany(Staff::class, 'edition_lane_fixed_staff')
            ->withTimestamps();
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

    /**
     * 固定スタッフID配列アクセサ
     *
     * @return array<int, int>
     */
    public function getFixedStaffIdsAttribute(): array
    {
        return $this->fixedStaff->pluck('id')->all();
    }
}
