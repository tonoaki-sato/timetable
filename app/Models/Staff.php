<?php

namespace App\Models;

use App\Enums\StaffAttribute;
use App\Presenters\StaffPresenter;
use Database\Factories\StaffFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable([
    'name',
    'kana',
    'affiliation',
    'staff_attribute',
    'is_active',
    'access_token',
    'registered_via',
    'last_accessed_at',
    'token_reissued_at',
    'reissue_count',
])]
#[Hidden(['access_token'])]
class Staff extends Model
{
    /** @use HasFactory<StaffFactory> */
    use HasFactory;

    protected ?StaffPresenter $presenterInstance = null;

    /**
     * 表示用 Presenter インスタンスを取得
     */
    public function presenter(): StaffPresenter
    {
        return $this->presenterInstance ??= new StaffPresenter($this);
    }

    /**
     * モデルの起動処理
     */
    protected static function booted(): void
    {
        static::creating(function (Staff $staff) {
            if (empty($staff->access_token)) {
                $staff->access_token = Str::random(32);
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'last_accessed_at' => 'datetime',
            'token_reissued_at' => 'datetime',
            'reissue_count' => 'integer',
        ];
    }

    /**
     * スタッフ属性 Enum アクセサ
     */
    public function getStaffAttributeEnumAttribute(): StaffAttribute
    {
        return StaffAttribute::tryFrom((string) $this->staff_attribute) ?? StaffAttribute::General;
    }

    /**
     * スタッフ属性ミューテータ（Enum または文字列を受け入れ）
     */
    public function setStaffAttributeAttribute(StaffAttribute|string|null $value): void
    {
        if ($value instanceof StaffAttribute) {
            $this->attributes['staff_attribute'] = $value->value;

            return;
        }

        $this->attributes['staff_attribute'] = ($value !== null && $value !== '')
            ? $value
            : StaffAttribute::General->value;
    }

    /**
     * 幹事または幹事会メンバーかどうか
     */
    public function isExecutiveGroup(): bool
    {
        return $this->staff_attribute_enum->isExecutiveGroup();
    }

    /**
     * トークンが再発行されたスタッフかどうか
     */
    public function getIsReissuedAttribute(): bool
    {
        return $this->reissue_count > 0;
    }

    /**
     * チェックイン済みかどうか（属性が明示設定された場合は運行情報単位の値を優先）
     */
    public function getIsCheckedInAttribute(): bool
    {
        if (array_key_exists('is_checked_in', $this->attributes)) {
            return (bool) $this->attributes['is_checked_in'];
        }

        if ($this->relationLoaded('checkIns')) {
            return $this->checkIns->isNotEmpty();
        }

        return $this->checkIns()->exists();
    }

    /**
     * 指定運行計画に対する到着チェックイン記録を取得
     */
    public function checkInForTimetable(int $timetableId): ?StaffCheckIn
    {
        if ($this->relationLoaded('checkIns')) {
            return $this->checkIns->firstWhere('timetable_id', $timetableId);
        }

        return $this->checkIns()->where('timetable_id', $timetableId)->first();
    }

    /**
     * 運行情報ごとの現場到着チェックイン記録一覧とのリレーション
     */
    public function checkIns(): HasMany
    {
        return $this->hasMany(StaffCheckIn::class)->orderByDesc('checked_in_at');
    }

    /**
     * アサイン中間情報とのリレーション
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(TaskStaffAssignment::class);
    }

    /**
     * 班長（主担当）を務める日別担当班編成一覧とのリレーション
     *
     * @return HasMany<TimetableLane, $this>
     */
    public function ledTimetableLanes(): HasMany
    {
        return $this->hasMany(TimetableLane::class, 'lead_staff_id');
    }

    /**
     * 班長（主担当）を務めているかどうか
     */
    public function getIsLeaderAttribute(): bool
    {
        if (isset($this->attributes['led_timetable_lanes_exists'])) {
            return (bool) $this->attributes['led_timetable_lanes_exists'];
        }

        if ($this->relationLoaded('ledTimetableLanes')) {
            return $this->ledTimetableLanes->isNotEmpty();
        }

        return $this->ledTimetableLanes()->exists();
    }

    /**
     * 固定スタッフとして所属する日別担当班編成一覧との多対多リレーション
     *
     * @return BelongsToMany<TimetableLane, $this>
     */
    public function fixedTimetableLanes(): BelongsToMany
    {
        return $this->belongsToMany(TimetableLane::class, 'timetable_lane_fixed_staff')
            ->withTimestamps();
    }

    /**
     * 担当・主催するスケジュール一覧とのリレーション
     */
    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class, 'staff_id');
    }

    /**
     * 割り当てられたタスク一覧との多対多リレーション
     */
    public function tasks(): BelongsToMany
    {
        return $this->belongsToMany(TimetableTask::class, 'task_staff_assignments')
            ->withPivot(['id', 'role_description', 'attendance_status', 'notes'])
            ->withTimestamps();
    }

    /**
     * 所属する組織ユニット一覧との多対多リレーション
     */
    public function organizationUnits(): BelongsToMany
    {
        return $this->belongsToMany(OrganizationUnit::class, 'organization_unit_staff')
            ->withPivot(['id', 'role', 'display_order'])
            ->withTimestamps();
    }

    /**
     * 組織ユニット割り当て中間情報とのリレーション
     */
    public function organizationUnitAssignments(): HasMany
    {
        return $this->hasMany(OrganizationUnitStaff::class, 'staff_id');
    }

    /**
     * 送信した班長応援・機材申請一覧とのリレーション
     */
    public function laneRequests(): HasMany
    {
        return $this->hasMany(LaneRequest::class, 'requested_by_staff_id');
    }

    /**
     * 立会・責任者を担当する搬入出作業一覧とのリレーション
     */
    public function witnessedLogisticsOperations(): HasMany
    {
        return $this->hasMany(LogisticsOperation::class, 'witness_staff_id');
    }

    /**
     * 稼働可能スタッフのスコープ
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * キーワード検索（氏名・フリガナ・所属）
     */
    public function scopeSearch(Builder $query, ?string $search): Builder
    {
        if ($search) {
            return $query->where(function (Builder $q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('kana', 'like', "%{$search}%")
                    ->orWhere('affiliation', 'like', "%{$search}%");
            });
        }

        return $query;
    }
}
