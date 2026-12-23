<?php

namespace App\Models;

use App\Enums\SectionType;
use App\Presenters\SectionPresenter;
use Database\Factories\SectionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

#[Fillable([
    'parent_section_id',
    'name',
    'section_type',
    'is_headquarters',
    'color',
    'icon',
    'description',
    'display_order',
    'is_active',
])]
class Section extends Model
{
    /** @use HasFactory<SectionFactory> */
    use HasFactory;

    protected ?SectionPresenter $presenterInstance = null;

    /**
     * 表示用 Presenter インスタンスを取得
     */
    public function presenter(): SectionPresenter
    {
        return $this->presenterInstance ??= new SectionPresenter($this);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'parent_section_id' => 'integer',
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
    public function getSectionTypeEnumAttribute(): SectionType
    {
        return SectionType::tryFrom((string) ($this->section_type ?? '')) ?? SectionType::FullDay;
    }

    /**
     * 終日担当か判定
     */
    public function isFullDay(): bool
    {
        return $this->section_type_enum === SectionType::FullDay;
    }

    /**
     * 個別時間帯担当か判定
     */
    public function isTimeSlot(): bool
    {
        return $this->section_type_enum === SectionType::TimeSlot;
    }

    /**
     * トップレベル（親班未設定）か判定
     */
    public function isTopLevel(): bool
    {
        return $this->parent_section_id === null;
    }

    /**
     * 親班を持つ子班か判定
     */
    public function hasParent(): bool
    {
        return $this->parent_section_id !== null;
    }

    /**
     * 配下に子班を持つか判定
     */
    public function hasChildren(): bool
    {
        if (array_key_exists('child_sections_count', $this->attributes)) {
            return (int) $this->attributes['child_sections_count'] > 0;
        }

        if ($this->relationLoaded('childSections')) {
            return $this->childSections->isNotEmpty();
        }

        return $this->childSections()->exists();
    }

    /**
     * トップレベルの終日担当班（班長が適用される親班）か判定
     */
    public function isTopLevelFullDay(): bool
    {
        return $this->isTopLevel() && $this->isFullDay();
    }

    /**
     * リーダー呼称（親班=班長、子班または個別時間帯担当=主担当）を取得
     */
    public function leadRoleLabel(): string
    {
        if ($this->hasParent() || $this->isTimeSlot()) {
            return '主担当';
        }

        return '班長';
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
        return $query->where('section_type', SectionType::FullDay->value);
    }

    /**
     * 個別時間帯担当のみ抽出するスコープ
     */
    public function scopeTimeSlot(Builder $query): Builder
    {
        return $query->where('section_type', SectionType::TimeSlot->value);
    }

    /**
     * トップレベル班のみ抽出するスコープ
     */
    public function scopeTopLevel(Builder $query): Builder
    {
        return $query->whereNull('parent_section_id');
    }

    /**
     * 親班候補（トップレベル・終日担当）のみ抽出するスコープ
     */
    public function scopeParentCandidates(Builder $query, ?int $excludeSectionId = null): Builder
    {
        $query->whereNull('parent_section_id')
            ->where('section_type', SectionType::FullDay->value)
            ->ordered();

        if ($excludeSectionId !== null && $excludeSectionId > 0) {
            $query->where('id', '!=', $excludeSectionId);
        }

        return $query;
    }

    /**
     * 表示順序でソートするスコープ
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('display_order', 'asc')->orderBy('id', 'asc');
    }

    /**
     * 統括親班マスターとのリレーション
     *
     * @return BelongsTo<self, $this>
     */
    public function parentSection(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_section_id');
    }

    /**
     * 配下の子班マスター一覧とのリレーション
     *
     * @return HasMany<self, $this>
     */
    public function childSections(): HasMany
    {
        return $this->hasMany(self::class, 'parent_section_id')->ordered();
    }

    /**
     * 開催回次別担当班体制一覧とのリレーション
     *
     * @return HasMany<EditionSection, $this>
     */
    public function editionSections(): HasMany
    {
        return $this->hasMany(EditionSection::class, 'section_id');
    }

    /**
     * この担当班を編成している開催回次一覧との多対多リレーション
     *
     * @return BelongsToMany<FestivalEdition, $this>
     */
    public function festivalEditions(): BelongsToMany
    {
        return $this->belongsToMany(FestivalEdition::class, 'edition_sections')
            ->withPivot(['id', 'meeting_point', 'notes'])
            ->withTimestamps();
    }

    /**
     * 班長からの応援要請・機材申請一覧とのリレーション
     *
     * @return HasMany<SectionRequest, $this>
     */
    public function sectionRequests(): HasMany
    {
        return $this->hasMany(SectionRequest::class, 'section_id')->orderByDesc('id');
    }

    /**
     * 他班から当班への一時応援派遣一覧とのリレーション
     *
     * @return HasMany<SectionDispatch, $this>
     */
    public function incomingDispatches(): HasMany
    {
        return $this->hasMany(SectionDispatch::class, 'target_section_id')
            ->orderByDesc('dispatched_at')
            ->orderByDesc('id');
    }

    /**
     * 当班（本部）から他班への一時応援派遣一覧とのリレーション
     *
     * @return HasMany<SectionDispatch, $this>
     */
    public function outgoingDispatches(): HasMany
    {
        return $this->hasMany(SectionDispatch::class, 'source_section_id')
            ->orderByDesc('dispatched_at')
            ->orderByDesc('id');
    }

    /**
     * この担当班マスターに割り当てられたタスクグループ一覧
     *
     * @return HasMany<TaskGroup, $this>
     */
    public function taskGroups(): HasMany
    {
        return $this->hasMany(TaskGroup::class, 'section_id')->ordered();
    }

    /**
     * タスクグループ経由で紐づく全作業タスク一覧とのリレーション
     *
     * @return HasManyThrough<Task, TaskGroup, $this>
     */
    public function tasks(): HasManyThrough
    {
        return $this->hasManyThrough(Task::class, TaskGroup::class, 'section_id', 'task_group_id');
    }

    /**
     * 主担当として紐づく搬入出作業一覧とのリレーション
     *
     * @return HasMany<LogisticsOperation, $this>
     */
    public function logisticsOperations(): HasMany
    {
        return $this->hasMany(LogisticsOperation::class, 'section_id')->ordered();
    }
}
