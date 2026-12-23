<?php

namespace App\Models;

use App\Enums\SectionStaffRole;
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
     * 班長（主担当）を務める開催回次別担当班体制一覧との多対多リレーション
     *
     * @return BelongsToMany<EditionSection, $this>
     */
    public function ledEditionSections(): BelongsToMany
    {
        return $this->belongsToMany(EditionSection::class, 'edition_section_staff')
            ->wherePivot('role', SectionStaffRole::Leader->value)
            ->withPivot(['id', 'role', 'target_date', 'is_day_of', 'is_fixed', 'notes'])
            ->withTimestamps();
    }

    /**
     * 一時応援派遣履歴一覧とのリレーション
     *
     * @return HasMany<SectionDispatch, $this>
     */
    public function sectionDispatches(): HasMany
    {
        return $this->hasMany(SectionDispatch::class, 'staff_id')
            ->orderByDesc('dispatched_at')
            ->orderByDesc('id');
    }

    /**
     * 班長（主担当）を務めているかどうか
     */
    public function getIsLeaderAttribute(): bool
    {
        if (isset($this->attributes['led_edition_sections_exists'])) {
            return (bool) $this->attributes['led_edition_sections_exists'];
        }

        if ($this->relationLoaded('ledEditionSections')) {
            return $this->ledEditionSections->isNotEmpty();
        }

        return $this->ledEditionSections()->exists();
    }

    /**
     * 班所属メンバー配置一覧（計画配置・当日配置）とのリレーション
     *
     * @return HasMany<EditionSectionStaff, $this>
     */
    public function editionSectionAssignments(): HasMany
    {
        return $this->hasMany(EditionSectionStaff::class, 'staff_id')
            ->orderBy('id');
    }

    /**
     * メンバーとして所属する開催回次別担当班体制一覧との多対多リレーション
     *
     * @return BelongsToMany<EditionSection, $this>
     */
    public function editionSections(): BelongsToMany
    {
        return $this->belongsToMany(EditionSection::class, 'edition_section_staff')
            ->withPivot(['id', 'role', 'target_date', 'is_day_of', 'is_fixed', 'notes'])
            ->withTimestamps();
    }

    /**
     * 当日受付・出欠・配布物記録一覧とのリレーション
     *
     * @return HasMany<StaffDayCheckin, $this>
     */
    public function dayCheckins(): HasMany
    {
        return $this->hasMany(StaffDayCheckin::class, 'staff_id')
            ->orderByDesc('target_date')
            ->orderByDesc('id');
    }

    /**
     * 担当・主催するスケジュール一覧とのリレーション
     */
    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class, 'staff_id');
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
    public function sectionRequests(): HasMany
    {
        return $this->hasMany(SectionRequest::class, 'requested_by_staff_id');
    }

    /**
     * 立会・責任者を担当する搬入出作業一覧とのリレーション
     */
    public function witnessedLogisticsOperations(): HasMany
    {
        return $this->hasMany(LogisticsOperation::class, 'witness_staff_id');
    }

    /**
     * 所有する個人持込機材一覧とのリレーション
     */
    public function ownedEquipments(): HasMany
    {
        return $this->hasMany(Equipment::class, 'owner_staff_id')->ordered();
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
