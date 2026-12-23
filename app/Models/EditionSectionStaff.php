<?php

namespace App\Models;

use App\Enums\AssignmentPhase;
use App\Enums\StaffMobilityType;
use Carbon\Carbon;
use Database\Factories\EditionSectionStaffFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'edition_section_id',
    'staff_id',
    'assignment_phase',
    'mobility_type',
    'target_date',
    'notes',
])]
class EditionSectionStaff extends Model
{
    /** @use HasFactory<EditionSectionStaffFactory> */
    use HasFactory;

    protected $table = 'edition_section_staff';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'edition_section_id' => 'integer',
            'staff_id' => 'integer',
            'target_date' => 'date',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * target_date のミューテタ（空文字は null、日付は Y-m-d に正規化）
     */
    public function setTargetDateAttribute(mixed $value): void
    {
        if ($value === null || $value === '') {
            $this->attributes['target_date'] = null;

            return;
        }

        if ($value instanceof \DateTimeInterface) {
            $this->attributes['target_date'] = $value->format('Y-m-d');

            return;
        }

        if (is_string($value)) {
            $trimmed = trim($value);
            $this->attributes['target_date'] = $trimmed === '' ? null : substr($trimmed, 0, 10);

            return;
        }

        $this->attributes['target_date'] = $value;
    }

    /**
     * 配置段階 Enum アクセサ
     */
    public function getAssignmentPhaseEnumAttribute(): AssignmentPhase
    {
        return AssignmentPhase::tryFrom((string) $this->assignment_phase) ?? AssignmentPhase::Planned;
    }

    /**
     * 流動性区分 Enum アクセサ
     */
    public function getMobilityTypeEnumAttribute(): StaffMobilityType
    {
        return StaffMobilityType::tryFrom((string) $this->mobility_type) ?? StaffMobilityType::Flexible;
    }

    /**
     * 計画配置かどうか
     */
    public function isPlanned(): bool
    {
        return $this->assignment_phase_enum === AssignmentPhase::Planned;
    }

    /**
     * 当日配置かどうか
     */
    public function isDayOf(): bool
    {
        return $this->assignment_phase_enum === AssignmentPhase::DayOf;
    }

    /**
     * 流動可かどうか
     */
    public function isFlexible(): bool
    {
        return $this->mobility_type_enum === StaffMobilityType::Flexible;
    }

    /**
     * 専任固定かどうか
     */
    public function isFixed(): bool
    {
        return $this->mobility_type_enum === StaffMobilityType::Fixed;
    }

    /**
     * 指定日にこの配置が有効かどうか（target_date が NULL なら全日程共通）
     */
    public function appliesToDate(Carbon|string|null $date): bool
    {
        if ($date === null || $this->target_date === null) {
            return true;
        }

        $dateStr = $date instanceof Carbon ? $date->toDateString() : substr(trim($date), 0, 10);

        return $this->target_date->toDateString() === $dateStr;
    }

    /**
     * 所属先の開催回次別担当班とのリレーション
     *
     * @return BelongsTo<EditionSection, $this>
     */
    public function editionSection(): BelongsTo
    {
        return $this->belongsTo(EditionSection::class, 'edition_section_id');
    }

    /**
     * 所属スタッフとのリレーション
     *
     * @return BelongsTo<Staff, $this>
     */
    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'staff_id');
    }

    /**
     * 計画配置のみ抽出するスコープ
     */
    public function scopePlanned(Builder $query): Builder
    {
        return $query->where('assignment_phase', AssignmentPhase::Planned->value);
    }

    /**
     * 当日配置のみ抽出するスコープ
     */
    public function scopeDayOf(Builder $query): Builder
    {
        return $query->where('assignment_phase', AssignmentPhase::DayOf->value);
    }

    /**
     * 指定日に有効（NULL または一致日）な配置のみ抽出するスコープ
     */
    public function scopeForDate(Builder $query, Carbon|string $date): Builder
    {
        $dateStr = $date instanceof Carbon ? $date->toDateString() : substr(trim($date), 0, 10);

        return $query->where(function (Builder $q) use ($dateStr): void {
            $q->whereNull('target_date')
                ->orWhereDate('target_date', $dateStr);
        });
    }

    /**
     * 流動可のみ抽出するスコープ
     */
    public function scopeFlexible(Builder $query): Builder
    {
        return $query->where('mobility_type', StaffMobilityType::Flexible->value);
    }

    /**
     * 専任固定のみ抽出するスコープ
     */
    public function scopeFixed(Builder $query): Builder
    {
        return $query->where('mobility_type', StaffMobilityType::Fixed->value);
    }
}
