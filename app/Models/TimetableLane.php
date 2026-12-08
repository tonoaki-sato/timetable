<?php

namespace App\Models;

use App\Enums\LaneDispatchStatus;
use App\Enums\LaneType;
use App\Presenters\TimetableLanePresenter;
use Database\Factories\TimetableLaneFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'timetable_id',
    'lane_id',
    'parent_timetable_lane_id',
    'lead_staff_id',
    'display_order',
    'notes',
])]
class TimetableLane extends Model
{
    /** @use HasFactory<TimetableLaneFactory> */
    use HasFactory;

    protected ?TimetableLanePresenter $presenterInstance = null;

    /**
     * 表示用 Presenter インスタンスを取得
     */
    public function presenter(): TimetableLanePresenter
    {
        return $this->presenterInstance ??= new TimetableLanePresenter($this);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'timetable_id' => 'integer',
            'lane_id' => 'integer',
            'parent_timetable_lane_id' => 'integer',
            'lead_staff_id' => 'integer',
            'display_order' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * 表示順序でソートするスコープ
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('display_order', 'asc')->orderBy('id', 'asc');
    }

    /**
     * 親タイムテーブルとのリレーション
     *
     * @return BelongsTo<Timetable, $this>
     */
    public function timetable(): BelongsTo
    {
        return $this->belongsTo(Timetable::class);
    }

    /**
     * 親担当班マスターとのリレーション
     *
     * @return BelongsTo<Lane, $this>
     */
    public function lane(): BelongsTo
    {
        return $this->belongsTo(Lane::class, 'lane_id');
    }

    /**
     * 同一運行日内の統括親班とのリレーション
     *
     * @return BelongsTo<TimetableLane, $this>
     */
    public function parentTimetableLane(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_timetable_lane_id');
    }

    /**
     * 配下の子班一覧とのリレーション
     *
     * @return HasMany<TimetableLane, $this>
     */
    public function childTimetableLanes(): HasMany
    {
        return $this->hasMany(self::class, 'parent_timetable_lane_id')->ordered();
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
        return $this->belongsToMany(Staff::class, 'timetable_lane_fixed_staff')
            ->withTimestamps();
    }

    /**
     * 班長からの要請・機材申請一覧とのリレーション
     *
     * @return HasMany<LaneRequest, $this>
     */
    public function laneRequests(): HasMany
    {
        return $this->hasMany(LaneRequest::class, 'timetable_lane_id')->orderByDesc('id');
    }

    /**
     * 所属作業タスク一覧とのリレーション
     *
     * @return HasMany<TimetableTask, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(TimetableTask::class, 'timetable_lane_id')->orderBy('start_time', 'asc');
    }

    /**
     * 他班から当班への一時応援派遣一覧とのリレーション
     *
     * @return HasMany<TimetableLaneDispatch, $this>
     */
    public function incomingDispatches(): HasMany
    {
        return $this->hasMany(TimetableLaneDispatch::class, 'target_timetable_lane_id')
            ->orderByDesc('dispatched_at')
            ->orderByDesc('id');
    }

    /**
     * 現在この班へ応援派遣中のレコード一覧とのリレーション
     *
     * @return HasMany<TimetableLaneDispatch, $this>
     */
    public function activeIncomingDispatches(): HasMany
    {
        return $this->incomingDispatches()
            ->where('status', LaneDispatchStatus::Dispatched->value);
    }

    /**
     * 当班（本部）から他班への一時応援派遣一覧とのリレーション
     *
     * @return HasMany<TimetableLaneDispatch, $this>
     */
    public function outgoingDispatches(): HasMany
    {
        return $this->hasMany(TimetableLaneDispatch::class, 'source_timetable_lane_id')
            ->orderByDesc('dispatched_at')
            ->orderByDesc('id');
    }

    /**
     * 現在この班（本部）から他班へ応援派遣中のレコード一覧とのリレーション
     *
     * @return HasMany<TimetableLaneDispatch, $this>
     */
    public function activeOutgoingDispatches(): HasMany
    {
        return $this->outgoingDispatches()
            ->where('status', LaneDispatchStatus::Dispatched->value);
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
     * トップレベル（親班未設定）か判定
     */
    public function isTopLevel(): bool
    {
        return $this->parent_timetable_lane_id === null;
    }

    /**
     * 親班を持つ子班か判定
     */
    public function hasParent(): bool
    {
        return $this->parent_timetable_lane_id !== null;
    }

    /**
     * 配下に子班を持つか判定
     */
    public function hasChildren(): bool
    {
        if (array_key_exists('child_timetable_lanes_count', $this->attributes)) {
            return (int) $this->attributes['child_timetable_lanes_count'] > 0;
        }

        if ($this->relationLoaded('childTimetableLanes')) {
            return $this->childTimetableLanes->isNotEmpty();
        }

        return $this->childTimetableLanes()->exists();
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
     * 固定スタッフID配列アクセサ
     *
     * @return array<int, int>
     */
    public function getFixedStaffIdsAttribute(): array
    {
        return $this->fixedStaff->pluck('id')->all();
    }
}
