<?php

namespace App\Models;

use App\Enums\TaskGroupStaffRole;
use Carbon\Carbon;
use Database\Factories\EditionTaskGroupStaffFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'festival_edition_id',
    'task_group_id',
    'staff_id',
    'role',
    'target_date',
    'notes',
])]
class EditionTaskGroupStaff extends Model
{
    /** @use HasFactory<EditionTaskGroupStaffFactory> */
    use HasFactory;

    protected $table = 'edition_task_group_staff';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'festival_edition_id' => 'integer',
            'task_group_id' => 'integer',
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
     * 担当ロール Enum アクセサ
     */
    public function getRoleEnumAttribute(): TaskGroupStaffRole
    {
        return TaskGroupStaffRole::tryFrom((string) $this->role) ?? TaskGroupStaffRole::Member;
    }

    /**
     * 主担当かどうか
     */
    public function isLead(): bool
    {
        return $this->role_enum === TaskGroupStaffRole::Lead;
    }

    /**
     * 指定日にこの担当が有効かどうか（target_date が NULL なら回次全日程共通）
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
     * 対象開催回次とのリレーション
     *
     * @return BelongsTo<FestivalEdition, $this>
     */
    public function festivalEdition(): BelongsTo
    {
        return $this->belongsTo(FestivalEdition::class, 'festival_edition_id');
    }

    /**
     * 対象タスクグループとのリレーション（担当班とは疎結合）
     *
     * @return BelongsTo<TaskGroup, $this>
     */
    public function taskGroup(): BelongsTo
    {
        return $this->belongsTo(TaskGroup::class, 'task_group_id');
    }

    /**
     * 担当スタッフとのリレーション
     *
     * @return BelongsTo<Staff, $this>
     */
    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'staff_id');
    }

    /**
     * 指定開催回次で絞り込むスコープ
     */
    public function scopeForEdition(Builder $query, int $editionId): Builder
    {
        return $query->where('festival_edition_id', $editionId);
    }

    /**
     * 指定日に有効（NULL または一致日）な担当のみ抽出するスコープ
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
     * 主担当のみ抽出するスコープ
     */
    public function scopeLeads(Builder $query): Builder
    {
        return $query->where('role', TaskGroupStaffRole::Lead->value);
    }
}
