<?php

namespace App\Models;

use App\Enums\StaffAttendanceStatus;
use Carbon\Carbon;
use Database\Factories\StaffDayCheckinFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'festival_edition_id',
    'target_date',
    'staff_id',
    'attendance_status',
    'checked_in_at',
    'badge_distributed',
    'happi_distributed',
    'materials_distributed',
    'checked_in_by_user_id',
    'notes',
])]
class StaffDayCheckin extends Model
{
    /** @use HasFactory<StaffDayCheckinFactory> */
    use HasFactory;

    protected $table = 'staff_day_checkins';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'festival_edition_id' => 'integer',
            'target_date' => 'date',
            'staff_id' => 'integer',
            'checked_in_at' => 'datetime',
            'badge_distributed' => 'boolean',
            'happi_distributed' => 'boolean',
            'materials_distributed' => 'boolean',
            'checked_in_by_user_id' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * target_date のミューテタ（Y-m-d に正規化）
     */
    public function setTargetDateAttribute(mixed $value): void
    {
        $this->attributes['target_date'] = $value instanceof \DateTimeInterface
            ? $value->format('Y-m-d')
            : (is_string($value) ? substr(trim($value), 0, 10) : $value);
    }

    /**
     * 出席ステータス Enum アクセサ
     */
    public function getAttendanceStatusEnumAttribute(): StaffAttendanceStatus
    {
        return StaffAttendanceStatus::tryFrom((string) $this->attendance_status) ?? StaffAttendanceStatus::Unconfirmed;
    }

    /**
     * 受付済（定刻）かどうか
     */
    public function isPresent(): bool
    {
        return $this->attendance_status_enum === StaffAttendanceStatus::Present;
    }

    /**
     * 遅刻到着かどうか
     */
    public function isLate(): bool
    {
        return $this->attendance_status_enum === StaffAttendanceStatus::Late;
    }

    /**
     * 欠席かどうか
     */
    public function isAbsent(): bool
    {
        return $this->attendance_status_enum === StaffAttendanceStatus::Absent;
    }

    /**
     * 到着済み（受付済または遅刻到着）かどうか
     */
    public function isCheckedIn(): bool
    {
        return $this->attendance_status_enum->isCheckedIn();
    }

    /**
     * 開催回次とのリレーション
     *
     * @return BelongsTo<FestivalEdition, $this>
     */
    public function festivalEdition(): BelongsTo
    {
        return $this->belongsTo(FestivalEdition::class, 'festival_edition_id');
    }

    /**
     * スタッフとのリレーション
     *
     * @return BelongsTo<Staff, $this>
     */
    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'staff_id');
    }

    /**
     * 受付処理を行ったユーザーとのリレーション
     *
     * @return BelongsTo<User, $this>
     */
    public function checkedInByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_in_by_user_id');
    }

    /**
     * 開催回次と対象日で絞り込むスコープ
     */
    public function scopeForEditionAndDate(Builder $query, int $editionId, Carbon|string $date): Builder
    {
        $dateStr = $date instanceof Carbon ? $date->toDateString() : substr(trim($date), 0, 10);

        return $query
            ->where('festival_edition_id', $editionId)
            ->whereDate('target_date', $dateStr);
    }
}
