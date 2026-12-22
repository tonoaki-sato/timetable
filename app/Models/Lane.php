<?php

namespace App\Models;

use App\Enums\LaneType;
use App\Presenters\LanePresenter;
use Database\Factories\LaneFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

#[Fillable([
    'name',
    'lane_type',
    'is_headquarters',
    'color',
    'icon',
    'description',
    'display_order',
    'is_active',
])]
class Lane extends Model
{
    /** @use HasFactory<LaneFactory> */
    use HasFactory;

    protected ?LanePresenter $presenterInstance = null;

    /**
     * 表示用 Presenter インスタンスを取得
     */
    public function presenter(): LanePresenter
    {
        return $this->presenterInstance ??= new LanePresenter($this);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_headquarters' => 'boolean',
            'display_order' => 'integer',
            'is_active' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * 本部（一時応援派遣元）マスターかどうか判定
     */
    public function isHeadquarters(): bool
    {
        return (bool) $this->is_headquarters;
    }

    /**
     * 本部マスターのみ抽出するスコープ
     */
    public function scopeHeadquarters(Builder $query): Builder
    {
        return $query->where('is_headquarters', true);
    }

    /**
     * 稼働区分 Enum を取得
     */
    public function getLaneTypeEnumAttribute(): LaneType
    {
        return LaneType::tryFrom((string) ($this->lane_type ?? '')) ?? LaneType::FullDay;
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
     * 有効な担当班マスターのみ抽出するスコープ
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * 終日担当のみ抽出するスコープ
     */
    public function scopeFullDay(Builder $query): Builder
    {
        return $query->where('lane_type', LaneType::FullDay->value);
    }

    /**
     * 個別時間帯担当のみ抽出するスコープ
     */
    public function scopeTimeSlot(Builder $query): Builder
    {
        return $query->where('lane_type', LaneType::TimeSlot->value);
    }

    /**
     * 表示順序でソートするスコープ
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('display_order', 'asc')->orderBy('id', 'asc');
    }

    /**
     * 運行日別担当班編成一覧とのリレーション
     *
     * @return HasMany<TimetableLane, $this>
     */
    public function timetableLanes(): HasMany
    {
        return $this->hasMany(TimetableLane::class, 'lane_id');
    }

    /**
     * この担当班を編成している運行計画一覧との多対多リレーション
     *
     * @return BelongsToMany<Timetable, $this>
     */
    public function timetables(): BelongsToMany
    {
        return $this->belongsToMany(Timetable::class, 'timetable_lanes')
            ->withPivot(['id', 'parent_timetable_lane_id', 'lead_staff_id', 'display_order', 'notes'])
            ->withTimestamps();
    }

    /**
     * この担当班マスターに割り当てられたタスクグループ一覧
     *
     * @return HasMany<TaskGroup, $this>
     */
    public function taskGroups(): HasMany
    {
        return $this->hasMany(TaskGroup::class, 'lane_id')->ordered();
    }

    /**
     * タスクグループ経由で紐づく全作業タスク一覧とのリレーション
     *
     * @return HasManyThrough<Task, TaskGroup, $this>
     */
    public function tasks(): HasManyThrough
    {
        return $this->hasManyThrough(Task::class, TaskGroup::class, 'lane_id', 'task_group_id');
    }

    /**
     * 主担当として紐づく搬入出作業一覧とのリレーション
     *
     * @return HasMany<LogisticsOperation, $this>
     */
    public function logisticsOperations(): HasMany
    {
        return $this->hasMany(LogisticsOperation::class, 'lane_id')->ordered();
    }
}
