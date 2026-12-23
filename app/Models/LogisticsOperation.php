<?php

namespace App\Models;

use App\Enums\LogisticsDayPhase;
use App\Enums\LogisticsOperationStatus;
use App\Enums\LogisticsOperationType;
use App\Enums\LogisticsOperatorType;
use App\Presenters\LogisticsOperationPresenter;
use Database\Factories\LogisticsOperationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'festival_edition_id',
    'day_phase',
    'operation_type',
    'title',
    'target_date',
    'start_time',
    'end_time',
    'from_location_id',
    'from_location',
    'to_location_id',
    'to_location',
    'operator_type',
    'section_id',
    'witness_required',
    'witness_staff_id',
    'status',
    'source_key',
    'notes',
    'display_order',
    'created_by',
])]
class LogisticsOperation extends Model
{
    /** @use HasFactory<LogisticsOperationFactory> */
    use HasFactory;

    protected ?LogisticsOperationPresenter $presenterInstance = null;

    /**
     * 表示用 Presenter インスタンスを取得
     */
    public function presenter(): LogisticsOperationPresenter
    {
        return $this->presenterInstance ??= new LogisticsOperationPresenter($this);
    }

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
            'from_location_id' => 'integer',
            'to_location_id' => 'integer',
            'section_id' => 'integer',
            'witness_required' => 'boolean',
            'witness_staff_id' => 'integer',
            'display_order' => 'integer',
            'created_by' => 'integer',
        ];
    }

    public function getDayPhaseEnumAttribute(): LogisticsDayPhase
    {
        return LogisticsDayPhase::tryFrom((string) $this->day_phase) ?? LogisticsDayPhase::Other;
    }

    public function getOperationTypeEnumAttribute(): LogisticsOperationType
    {
        return LogisticsOperationType::tryFrom((string) $this->operation_type) ?? LogisticsOperationType::Other;
    }

    public function getOperatorTypeEnumAttribute(): LogisticsOperatorType
    {
        return LogisticsOperatorType::tryFrom((string) $this->operator_type) ?? LogisticsOperatorType::Committee;
    }

    public function getStatusEnumAttribute(): LogisticsOperationStatus
    {
        return LogisticsOperationStatus::tryFrom((string) $this->status) ?? LogisticsOperationStatus::Planned;
    }

    public function setDayPhaseAttribute(LogisticsDayPhase|string|null $value): void
    {
        $this->attributes['day_phase'] = $value instanceof LogisticsDayPhase ? $value->value : (string) $value;
    }

    public function setOperationTypeAttribute(LogisticsOperationType|string|null $value): void
    {
        $this->attributes['operation_type'] = $value instanceof LogisticsOperationType ? $value->value : (string) $value;
    }

    public function setOperatorTypeAttribute(LogisticsOperatorType|string|null $value): void
    {
        $this->attributes['operator_type'] = $value instanceof LogisticsOperatorType ? $value->value : (string) $value;
    }

    public function setStatusAttribute(LogisticsOperationStatus|string|null $value): void
    {
        $this->attributes['status'] = $value instanceof LogisticsOperationStatus ? $value->value : (string) $value;
    }

    /**
     * 所属する開催回次とのリレーション
     */
    public function festivalEdition(): BelongsTo
    {
        return $this->belongsTo(FestivalEdition::class, 'festival_edition_id');
    }

    /**
     * 対象機材・荷物明細一覧とのリレーション
     */
    public function items(): HasMany
    {
        return $this->hasMany(LogisticsOperationItem::class, 'logistics_operation_id')->ordered();
    }

    /**
     * 出発拠点モデルとのリレーション
     */
    public function fromLocationModel(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'from_location_id');
    }

    /**
     * 到着拠点モデルとのリレーション
     */
    public function toLocationModel(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'to_location_id');
    }

    /**
     * 主担当班とのリレーション
     */
    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class, 'section_id');
    }

    /**
     * 立会・責任者スタッフとのリレーション
     */
    public function witnessStaff(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'witness_staff_id');
    }

    /**
     * 作成ユーザーとのリレーション
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * 完了済み判定
     */
    public function isCompleted(): bool
    {
        return $this->status_enum === LogisticsOperationStatus::Completed;
    }

    /**
     * 中止済み判定
     */
    public function isCancelled(): bool
    {
        return $this->status_enum === LogisticsOperationStatus::Cancelled;
    }

    /**
     * 実施日または開始時刻が未指定かどうかを判定
     */
    public function isTimeUnspecified(): bool
    {
        return blank($this->target_date) || blank($this->start_time);
    }

    /**
     * 時間未指定の警告表示が必要かどうかを判定（完了・中止を除く）
     */
    public function needsTimeWarning(): bool
    {
        return $this->isTimeUnspecified() && ! $this->isCompleted() && ! $this->isCancelled();
    }

    /**
     * フェーズ順・実施予定日時順でソートするスコープ
     */
    public function scopeOrdered(Builder $query): Builder
    {
        $phaseCases = [];
        foreach (LogisticsDayPhase::cases() as $phase) {
            $phaseCases[] = "WHEN '{$phase->value}' THEN {$phase->order()}";
        }

        $phaseColumn = $this->qualifyColumn('day_phase');
        $targetDateColumn = $this->qualifyColumn('target_date');
        $startTimeColumn = $this->qualifyColumn('start_time');
        $endTimeColumn = $this->qualifyColumn('end_time');
        $displayOrderColumn = $this->qualifyColumn('display_order');
        $idColumn = $this->qualifyColumn('id');

        $phaseSql = sprintf('CASE %s %s ELSE 99 END ASC', $phaseColumn, implode(' ', $phaseCases));

        return $query->orderByRaw($phaseSql)
            ->orderByRaw("{$targetDateColumn} IS NULL ASC")
            ->orderBy($targetDateColumn, 'asc')
            ->orderByRaw("{$startTimeColumn} IS NULL ASC")
            ->orderBy($startTimeColumn, 'asc')
            ->orderByRaw("{$endTimeColumn} IS NULL ASC")
            ->orderBy($endTimeColumn, 'asc')
            ->orderBy($displayOrderColumn, 'asc')
            ->orderBy($idColumn, 'asc');
    }

    /**
     * 特定の開催回次に属する作業を抽出
     */
    public function scopeForEdition(Builder $query, FestivalEdition|int $edition): Builder
    {
        $id = $edition instanceof FestivalEdition ? $edition->id : $edition;

        return $query->where('festival_edition_id', $id);
    }

    /**
     * フェーズ絞り込みスコープ
     */
    public function scopePhase(Builder $query, ?string $phase): Builder
    {
        if ($phase) {
            return $query->where('day_phase', $phase);
        }

        return $query;
    }

    /**
     * ステータス絞り込みスコープ
     */
    public function scopeStatus(Builder $query, ?string $status): Builder
    {
        if ($status) {
            return $query->where('status', $status);
        }

        return $query;
    }
}
