<?php

namespace App\Models;

use App\Enums\LaneDispatchStatus;
use App\Support\NavigationCacheInvalidatingBuilder;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'timetable_id',
    'source_timetable_lane_id',
    'target_timetable_lane_id',
    'staff_id',
    'lane_request_id',
    'status',
    'dispatched_at',
    'returned_at',
    'dispatched_by_user_id',
    'notes',
])]
#[UseEloquentBuilder(NavigationCacheInvalidatingBuilder::class)]
class TimetableLaneDispatch extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'timetable_id' => 'integer',
            'source_timetable_lane_id' => 'integer',
            'target_timetable_lane_id' => 'integer',
            'staff_id' => 'integer',
            'lane_request_id' => 'integer',
            'dispatched_at' => 'datetime',
            'returned_at' => 'datetime',
            'dispatched_by_user_id' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * ステータス Enum アクセサ
     */
    public function getStatusEnumAttribute(): LaneDispatchStatus
    {
        return LaneDispatchStatus::tryFrom((string) $this->status) ?? LaneDispatchStatus::Dispatched;
    }

    /**
     * 現在応援派遣中かどうか
     */
    public function isDispatched(): bool
    {
        return $this->status_enum === LaneDispatchStatus::Dispatched;
    }

    /**
     * 応援派遣中レコードのみ抽出するスコープ
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', LaneDispatchStatus::Dispatched->value);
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
     * 派遣元班（本部）とのリレーション
     *
     * @return BelongsTo<TimetableLane, $this>
     */
    public function sourceTimetableLane(): BelongsTo
    {
        return $this->belongsTo(TimetableLane::class, 'source_timetable_lane_id');
    }

    /**
     * 一時応援先班とのリレーション
     *
     * @return BelongsTo<TimetableLane, $this>
     */
    public function targetTimetableLane(): BelongsTo
    {
        return $this->belongsTo(TimetableLane::class, 'target_timetable_lane_id');
    }

    /**
     * 派遣スタッフとのリレーション
     *
     * @return BelongsTo<Staff, $this>
     */
    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class);
    }

    /**
     * 紐づく班長応援要請とのリレーション
     *
     * @return BelongsTo<LaneRequest, $this>
     */
    public function laneRequest(): BelongsTo
    {
        return $this->belongsTo(LaneRequest::class, 'lane_request_id');
    }

    /**
     * 派遣を実行した管理者ユーザーとのリレーション
     *
     * @return BelongsTo<User, $this>
     */
    public function dispatchedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dispatched_by_user_id');
    }
}
