<?php

namespace App\Models;

use App\Enums\TimetableStatus;
use App\Presenters\TimetablePresenter;
use App\Support\NavigationCacheInvalidatingBuilder;
use Carbon\Carbon;
use Database\Factories\TimetableFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'festival_edition_id',
    'target_date',
    'name',
    'description',
    'start_time',
    'end_time',
    'goza_reception_start_time',
    'site_base_map_id',
    'road_periods',
    'festival_periods',
    'created_by',
])]
#[UseEloquentBuilder(NavigationCacheInvalidatingBuilder::class)]
class Timetable extends Model
{
    /** @use HasFactory<TimetableFactory> */
    use HasFactory;

    protected ?TimetablePresenter $presenterInstance = null;

    /**
     * 表示用 Presenter インスタンスを取得
     */
    public function presenter(): TimetablePresenter
    {
        return $this->presenterInstance ??= new TimetablePresenter($this);
    }

    /**
     * 開催日に基づいて運行ステータスを自動判定
     */
    public function resolveStatus(?Carbon $now = null): TimetableStatus
    {
        return TimetableStatus::fromTargetDate($this->target_date, $now);
    }

    /**
     * ステータス文字列アクセサ（開催日から動的算出）
     */
    public function getStatusAttribute(): string
    {
        return $this->resolveStatus()->value;
    }

    /**
     * ステータス Enum
     */
    public function getStatusEnumAttribute(): TimetableStatus
    {
        return $this->resolveStatus();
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
            'site_base_map_id' => 'integer',
            'road_periods' => 'array',
            'festival_periods' => 'array',
        ];
    }

    /**
     * 指定時刻における道路状況を取得
     *
     * @return array{status: string, label: string}
     */
    public function getRoadStatusAt(string $timeStr): array
    {
        if (empty($this->road_periods)) {
            return ['status' => 'open', 'label' => '-'];
        }

        foreach ($this->road_periods as $period) {
            $start = substr($period['start_time'] ?? '', 0, 5);
            $end = substr($period['end_time'] ?? '', 0, 5);

            if ($start && $end && $timeStr >= $start && $timeStr < $end) {
                return [
                    'status' => $period['status'] ?? 'closed',
                    'label' => $period['label'] ?? '通行止め',
                ];
            }
        }

        return ['status' => 'open', 'label' => '-'];
    }

    /**
     * 指定時刻におけるまつり状況を取得
     *
     * @return array{status: string, label: string}
     */
    public function getFestivalStatusAt(string $timeStr): array
    {
        if (empty($this->festival_periods)) {
            return ['status' => 'inactive', 'label' => '-'];
        }

        foreach ($this->festival_periods as $period) {
            $start = substr($period['start_time'] ?? '', 0, 5);
            $end = substr($period['end_time'] ?? '', 0, 5);

            if ($start && $end && $timeStr >= $start && $timeStr < $end) {
                return [
                    'status' => $period['status'] ?? 'active',
                    'label' => $period['label'] ?? '開催中',
                ];
            }
        }

        return ['status' => 'inactive', 'label' => '-'];
    }

    /**
     * 車両通行止めが設定されているか判定
     */
    public function hasRoadClosure(): bool
    {
        if (empty($this->road_periods)) {
            return false;
        }

        foreach ($this->road_periods as $period) {
            if (($period['status'] ?? 'closed') === 'closed') {
                return true;
            }
        }

        return false;
    }

    /**
     * 道路規制・通行止めの予定が設定されているか判定
     */
    public function hasRoadPeriods(): bool
    {
        if (empty($this->road_periods) || ! is_array($this->road_periods)) {
            return false;
        }

        foreach ($this->road_periods as $period) {
            if (! empty($period['start_time']) && ! empty($period['end_time'])) {
                return true;
            }
        }

        return false;
    }

    /**
     * まつり運行の予定が設定されているか判定
     */
    public function hasFestivalPeriods(): bool
    {
        if (empty($this->festival_periods) || ! is_array($this->festival_periods)) {
            return false;
        }

        foreach ($this->festival_periods as $period) {
            if (! empty($period['start_time']) && ! empty($period['end_time'])) {
                return true;
            }
        }

        return false;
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
     * 紐づく作業タスク一覧とのリレーション
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(TimetableTask::class)->orderBy('start_time', 'asc');
    }

    /**
     * 紐づく運行日別担当班編成一覧とのリレーション
     */
    public function timetableLanes(): HasMany
    {
        return $this->hasMany(TimetableLane::class)->orderBy('display_order', 'asc')->orderBy('id', 'asc');
    }

    /**
     * 現場配置図面を経由した全配置アイテム（ブース・現場設備）一覧
     */
    public function layoutItems(): HasManyThrough
    {
        return $this->hasManyThrough(LayoutItem::class, LayoutMap::class);
    }

    /**
     * 現場配置アイテム一覧（ルートバインディング用リレーション）
     */
    public function items(): HasManyThrough
    {
        return $this->layoutItems();
    }

    /**
     * 運行完了状態かどうか
     */
    public function isCompleted(?Carbon $now = null): bool
    {
        return $this->resolveStatus($now) === TimetableStatus::Completed;
    }

    /**
     * 運行日当日に到達しているか判定（target_date <= 本日）
     */
    public function hasReachedOperationDay(?Carbon $now = null): bool
    {
        if (! $this->target_date) {
            return false;
        }

        $todayDate = ($now ?? now())->format('Y-m-d');

        return $this->target_date->format('Y-m-d') <= $todayDate;
    }

    /**
     * マイシフト画面上で現場操作（到着受付・進捗報告・班長要請）が可能か判定
     */
    public function canOperateOnMyShift(?Carbon $now = null): bool
    {
        return ! $this->isCompleted() && $this->hasReachedOperationDay($now);
    }

    /**
     * 作成者ユーザーとのリレーション
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * ステータスによる絞り込みスコープ（開催日ベースで動的判定）
     */
    public function scopeStatus(Builder $query, ?string $status): Builder
    {
        $today = Carbon::now()->toDateString();

        return match ($status) {
            TimetableStatus::Draft->value => $query->whereDate('target_date', '>', $today),
            TimetableStatus::Active->value => $query->whereDate('target_date', '=', $today),
            TimetableStatus::Completed->value => $query->whereDate('target_date', '<', $today),
            default => $query,
        };
    }

    /**
     * 本日開催かどうか
     */
    public function getIsTodayAttribute(): bool
    {
        return $this->target_date !== null && $this->target_date->isToday();
    }

    /**
     * 開催中（active）かどうか
     */
    public function getIsActiveAttribute(): bool
    {
        return $this->resolveStatus() === TimetableStatus::Active;
    }

    /**
     * 終了（completed）かどうか
     */
    public function getIsCompletedAttribute(): bool
    {
        return $this->isCompleted();
    }

    /**
     * 対象日が土日かどうか
     */
    public function getIsWeekendAttribute(): bool
    {
        return $this->target_date !== null && in_array($this->target_date->dayOfWeek, [0, 6], true);
    }

    /**
     * この運行情報で使用する白地図マスター
     *
     * @return BelongsTo<SiteBaseMap, $this>
     */
    public function siteBaseMap(): BelongsTo
    {
        return $this->belongsTo(SiteBaseMap::class, 'site_base_map_id');
    }

    /**
     * 運行情報に紐づく白地図上の全配置アイテムを取得
     *
     * @return HasMany<SiteMapPlacement, $this>
     */
    public function placements(): HasMany
    {
        return $this->hasMany(SiteMapPlacement::class, 'timetable_id');
    }

    /**
     * 運行情報に紐づくカラーコーン配置一覧
     *
     * @return HasMany<ConeMapCone, $this>
     */
    public function coneMapCones(): HasMany
    {
        return $this->hasMany(ConeMapCone::class, 'timetable_id');
    }

    /**
     * 運行情報に紐づくコーンバー配置一覧
     *
     * @return HasMany<ConeMapBar, $this>
     */
    public function coneMapBars(): HasMany
    {
        return $this->hasMany(ConeMapBar::class, 'timetable_id');
    }

    /**
     * 運行情報に紐づくバリケード配置一覧
     *
     * @return HasMany<ConeMapBarricade, $this>
     */
    public function coneMapBarricades(): HasMany
    {
        return $this->hasMany(ConeMapBarricade::class, 'timetable_id');
    }

    /**
     * 運行情報に紐づく吹き出し（注意事項）一覧
     *
     * @return HasMany<ConeMapCallout, $this>
     */
    public function coneMapCallouts(): HasMany
    {
        return $this->hasMany(ConeMapCallout::class, 'timetable_id');
    }

    /**
     * 運行情報に紐づく配置図面マスター一覧とのリレーション
     */
    public function layoutMaps(): HasMany
    {
        return $this->hasMany(LayoutMap::class);
    }

    /**
     * 運行情報に紐づく配置図面マスターとの1対1リレーション
     */
    public function layoutMap(): HasOne
    {
        return $this->hasOne(LayoutMap::class);
    }

    /**
     * 所属する開催回次とのリレーション
     */
    public function festivalEdition(): BelongsTo
    {
        return $this->belongsTo(FestivalEdition::class, 'festival_edition_id');
    }

    /**
     * 運行情報に紐づくござ市当日受付・集金・確認記録一覧
     */
    public function gozaDayCheckins(): HasMany
    {
        return $this->hasMany(GozaDayCheckin::class, 'timetable_id');
    }

    /**
     * 運行情報に紐づくござ市消火器配布計画一覧
     */
    public function gozaExtinguisherAllocations(): HasMany
    {
        return $this->hasMany(GozaExtinguisherAllocation::class, 'timetable_id');
    }

    /**
     * 運行情報に紐づくござ市インシデント記録一覧
     */
    public function gozaIncidents(): HasMany
    {
        return $this->hasMany(GozaIncident::class, 'timetable_id');
    }

    /**
     * 運行情報に紐づく班長応援・機材申請一覧とのリレーション
     */
    public function laneRequests(): HasMany
    {
        return $this->hasMany(LaneRequest::class);
    }

    /**
     * 運行情報に紐づく本部一時応援派遣一覧とのリレーション
     *
     * @return HasMany<TimetableLaneDispatch, $this>
     */
    public function laneDispatches(): HasMany
    {
        return $this->hasMany(TimetableLaneDispatch::class);
    }
}
