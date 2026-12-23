<?php

namespace App\Models;

use App\Enums\LaneDispatchStatus;
use App\Support\NavigationCacheInvalidatingBuilder;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'festival_edition_id',
    'target_date',
    'source_lane_id',
    'target_lane_id',
    'target_task_group_id',
    'staff_id',
    'lane_request_id',
    'status',
    'dispatched_at',
    'returned_at',
    'dispatched_by_user_id',
    'notes',
])]
#[UseEloquentBuilder(NavigationCacheInvalidatingBuilder::class)]
class LaneDispatch extends Model
{
    protected $table = 'lane_dispatches';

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
            'source_lane_id' => 'integer',
            'target_lane_id' => 'integer',
            'target_task_group_id' => 'integer',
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
     * target_date のミューテタ（DB保存時に Y-m-d 形式を担保）
     */
    public function setTargetDateAttribute(mixed $value): void
    {
        $this->attributes['target_date'] = $value instanceof \DateTimeInterface
            ? $value->format('Y-m-d')
            : (is_string($value) ? substr($value, 0, 10) : $value);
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
     * 指定実施日のレコードのみ抽出するスコープ
     */
    public function scopeForDate(Builder $query, Carbon|string $date): Builder
    {
        $dateStr = $date instanceof Carbon ? $date->toDateString() : substr($date, 0, 10);

        return $query->whereDate('target_date', $dateStr);
    }

    /**
     * 対象開催回次とのリレーション
     *
     * @return BelongsTo<FestivalEdition, $this>
     */
    public function festivalEdition(): BelongsTo
    {
        return $this->belongsTo(FestivalEdition::class, 'festival_edition_id');
    }

    /**
     * 派遣元班（本部）とのリレーション
     *
     * @return BelongsTo<Lane, $this>
     */
    public function sourceLane(): BelongsTo
    {
        return $this->belongsTo(Lane::class, 'source_lane_id');
    }

    /**
     * 一時応援先班とのリレーション
     *
     * @return BelongsTo<Lane, $this>
     */
    public function targetLane(): BelongsTo
    {
        return $this->belongsTo(Lane::class, 'target_lane_id');
    }

    /**
     * 応援先の対象タスクグループとのリレーション（任意）
     *
     * @return BelongsTo<TaskGroup, $this>
     */
    public function targetTaskGroup(): BelongsTo
    {
        return $this->belongsTo(TaskGroup::class, 'target_task_group_id');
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
