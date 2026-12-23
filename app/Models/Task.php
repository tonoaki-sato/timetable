<?php

namespace App\Models;

use App\Enums\TaskType;
use App\Presenters\TaskPresenter;
use Carbon\Carbon;
use Database\Factories\TaskFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'task_group_id',
    'task_type',
    'title',
    'content',
    'location',
    'start_at',
    'end_at',
    'required_people_count',
    'is_at_least',
    'is_critical',
])]
class Task extends Model
{
    /** @use HasFactory<TaskFactory> */
    use HasFactory;

    protected ?TaskPresenter $presenterInstance = null;

    /**
     * 表示用 Presenter インスタンスを取得
     */
    public function presenter(): TaskPresenter
    {
        return $this->presenterInstance ??= new TaskPresenter($this);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'task_group_id' => 'integer',
            'start_at' => 'datetime',
            'end_at' => 'datetime',
            'required_people_count' => 'integer',
            'is_at_least' => 'boolean',
            'is_critical' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * 所属タスクグループとのリレーション
     *
     * @return BelongsTo<TaskGroup, $this>
     */
    public function taskGroup(): BelongsTo
    {
        return $this->belongsTo(TaskGroup::class, 'task_group_id');
    }

    /**
     * 親タスクグループ経由で解決された担当班マスターを取得
     */
    public function resolvedSection(): ?Section
    {
        return $this->taskGroup?->section;
    }

    /**
     * タスク種別 Enum（定常 / スポット）
     */
    public function getTaskTypeEnumAttribute(): TaskType
    {
        return TaskType::tryFrom((string) $this->task_type) ?? TaskType::Spot;
    }

    /**
     * 定常タスクかどうか
     */
    public function isRoutine(): bool
    {
        return $this->task_type_enum === TaskType::Routine;
    }

    /**
     * スポットタスクかどうか
     */
    public function isSpot(): bool
    {
        return $this->task_type_enum === TaskType::Spot;
    }

    /**
     * 目安人数（必要人員数）が設定されているか判定
     */
    public function hasRequiredPeopleCount(): bool
    {
        return $this->required_people_count !== null && $this->required_people_count > 0;
    }

    /**
     * 日跨ぎタスクかどうか判定
     */
    public function isMultiDay(): bool
    {
        if (! $this->start_at || ! $this->end_at) {
            return false;
        }

        // ちょうど翌日 00:00 終了は実質その日の終端（24:00）として扱うかチェック
        if ($this->end_at->format('H:i:s') === '00:00:00'
            && $this->end_at->copy()->subSecond()->toDateString() === $this->start_at->toDateString()) {
            return false;
        }

        return $this->start_at->toDateString() !== $this->end_at->toDateString();
    }

    /**
     * 指定日に重なる開始・終了 Carbon を [00:00:00, 翌日00:00:00] の範囲へクリップして返却
     *
     * @return array{start: Carbon, end: Carbon}
     */
    public function clippedRangeCarbonForDate(Carbon|string $date): array
    {
        $dayStart = ($date instanceof Carbon ? $date->copy() : Carbon::parse($date))->startOfDay();
        $dayEnd = $dayStart->copy()->addDay();

        $start = $this->start_at && $this->start_at->gt($dayStart) ? $this->start_at->copy() : $dayStart->copy();
        $end = $this->end_at && $this->end_at->lt($dayEnd) ? $this->end_at->copy() : $dayEnd->copy();

        if ($end->lt($start)) {
            $end = $start->copy();
        }

        return [
            'start' => $start,
            'end' => $end,
        ];
    }

    /**
     * 指定日に重なる時刻レンジ（HH:mm、翌日00:00は '24:00'）を返却
     *
     * @return array{start: string, end: string}
     */
    public function clippedTimeRangeForDate(Carbon|string $date): array
    {
        $dayStart = ($date instanceof Carbon ? $date->copy() : Carbon::parse($date))->startOfDay();
        $dayEnd = $dayStart->copy()->addDay();
        $clipped = $this->clippedRangeCarbonForDate($dayStart);

        return [
            'start' => $clipped['start']->format('H:i'),
            'end' => $clipped['end']->equalTo($dayEnd) ? '24:00' : $clipped['end']->format('H:i'),
        ];
    }

    /**
     * 指定日（[00:00:00, 翌日00:00:00)）と重なるタスクを抽出するスコープ
     */
    public function scopeOverlappingDate(Builder $query, Carbon|string $date): Builder
    {
        $dayStart = ($date instanceof Carbon ? $date->copy() : Carbon::parse($date))->startOfDay();
        $dayEnd = $dayStart->copy()->addDay();

        return $this->scopeOverlappingRange($query, $dayStart, $dayEnd);
    }

    /**
     * 指定日時区間 [$from, $to) と重なるタスクを抽出するスコープ
     */
    public function scopeOverlappingRange(Builder $query, Carbon $from, Carbon $to): Builder
    {
        return $query->where(function (Builder $q) use ($from, $to): void {
            $q->where(function (Builder $normal) use ($from, $to): void {
                $normal->where('start_at', '<', $to)
                    ->where('end_at', '>', $from);
            })->orWhere(function (Builder $point) use ($from, $to): void {
                $point->whereColumn('start_at', 'end_at')
                    ->where('start_at', '>=', $from)
                    ->where('start_at', '<', $to);
            });
        });
    }

    /**
     * 日時順でソートするスコープ
     */
    public function scopeOrderedBySchedule(Builder $query): Builder
    {
        return $query->orderBy('start_at', 'asc')
            ->orderBy('end_at', 'asc')
            ->orderBy('id', 'asc');
    }

    /**
     * 指定担当班ID配列に割り当てられたタスクグループのタスクのみ抽出
     *
     * @param  array<int, int>  $sectionIds
     */
    public function scopeForSectionIds(Builder $query, array $sectionIds): Builder
    {
        if ($sectionIds === []) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereHas('taskGroup', function (Builder $gq) use ($sectionIds): void {
            $gq->whereIn('section_id', $sectionIds);
        });
    }

    /**
     * 担当班未割当のタスクグループに属するタスクのみ抽出
     */
    public function scopeUnassignedSection(Builder $query): Builder
    {
        return $query->whereHas('taskGroup', function (Builder $gq): void {
            $gq->whereNull('section_id');
        });
    }
}
