<?php

namespace App\Models;

use App\Enums\TimetableTaskType;
use App\Presenters\TimetableTaskPresenter;
use Database\Factories\TimetableTaskFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'timetable_id',
    'timetable_lane_id',
    'task_type',
    'title',
    'content',
    'location',
    'start_time',
    'end_time',
    'required_people_count',
    'is_at_least',
    'is_critical',
])]
class TimetableTask extends Model
{
    /** @use HasFactory<TimetableTaskFactory> */
    use HasFactory;

    protected ?TimetableTaskPresenter $presenterInstance = null;

    /**
     * 表示用 Presenter インスタンスを取得
     */
    public function presenter(): TimetableTaskPresenter
    {
        return $this->presenterInstance ??= new TimetableTaskPresenter($this);
    }

    /**
     * タスク種別 Enum（定常 / スポット）
     */
    public function getTaskTypeEnumAttribute(): TimetableTaskType
    {
        return TimetableTaskType::tryFrom((string) $this->task_type) ?? TimetableTaskType::Spot;
    }

    /**
     * 定常タスクかどうか
     */
    public function isRoutine(): bool
    {
        return $this->task_type_enum === TimetableTaskType::Routine;
    }

    /**
     * スポットタスクかどうか
     */
    public function isSpot(): bool
    {
        return $this->task_type_enum === TimetableTaskType::Spot;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'required_people_count' => 'integer',
            'is_at_least' => 'boolean',
            'is_critical' => 'boolean',
        ];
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
     * 紐づく日別担当班編成とのリレーション
     *
     * @return BelongsTo<TimetableLane, $this>
     */
    public function timetableLane(): BelongsTo
    {
        return $this->belongsTo(TimetableLane::class, 'timetable_lane_id');
    }
}
