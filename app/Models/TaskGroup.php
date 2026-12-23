<?php

namespace App\Models;

use App\Presenters\TaskGroupPresenter;
use Database\Factories\TaskGroupFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'section_id',
    'name',
    'color',
    'icon',
    'description',
    'display_order',
    'is_active',
])]
class TaskGroup extends Model
{
    /** @use HasFactory<TaskGroupFactory> */
    use HasFactory;

    protected ?TaskGroupPresenter $presenterInstance = null;

    /**
     * 表示用 Presenter インスタンスを取得
     */
    public function presenter(): TaskGroupPresenter
    {
        return $this->presenterInstance ??= new TaskGroupPresenter($this);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'section_id' => 'integer',
            'display_order' => 'integer',
            'is_active' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * 担当班マスターとのリレーション（未割当可）
     *
     * @return BelongsTo<Section, $this>
     */
    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class, 'section_id');
    }

    /**
     * 所属タスク一覧（時系列順）
     *
     * @return HasMany<Task, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, 'task_group_id')
            ->orderBy('start_at', 'asc')
            ->orderBy('end_at', 'asc')
            ->orderBy('id', 'asc');
    }

    /**
     * 開催回次別の年次担当者割当一覧（担当班とは疎結合）
     *
     * @return HasMany<EditionTaskGroupStaff, $this>
     */
    public function editionStaffAssignments(): HasMany
    {
        return $this->hasMany(EditionTaskGroupStaff::class, 'task_group_id')
            ->orderByRaw("CASE WHEN role = 'lead' THEN 0 ELSE 1 END")
            ->orderBy('id');
    }

    /**
     * 担当班が割り当てられているか判定
     */
    public function isAssignedToSection(): bool
    {
        return $this->section_id !== null;
    }

    /**
     * 担当班が未割当か判定
     */
    public function isUnassigned(): bool
    {
        return $this->section_id === null;
    }

    /**
     * 個別時間帯担当班へ割り当てられているか判定
     */
    public function isTimeSlotSection(): bool
    {
        return $this->section?->isTimeSlot() ?? false;
    }

    /**
     * 担当班割当済みグループのみ抽出するスコープ
     */
    public function scopeAssigned(Builder $query): Builder
    {
        return $query->whereNotNull('section_id');
    }

    /**
     * 担当班未割当グループのみ抽出するスコープ
     */
    public function scopeUnassigned(Builder $query): Builder
    {
        return $query->whereNull('section_id');
    }

    /**
     * 有効なタスクグループのみ抽出するスコープ
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * 表示順序でソートするスコープ
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('display_order', 'asc')->orderBy('id', 'asc');
    }
}
