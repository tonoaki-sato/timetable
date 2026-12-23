<?php

namespace App\Support;

use App\Models\FeatureSetting;
use App\Models\FestivalEdition;
use App\Models\SectionRequest;
use App\Models\Timetable;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class NavigationCache
{
    public const string KEY_NAV_TIMETABLES = 'nav.timetables';

    public const string KEY_COMPLETED_TIMETABLES = 'nav.timetables.completed';

    public const string KEY_FESTIVAL_EDITIONS = 'nav.festival_editions';

    public const string KEY_FEATURE_SETTINGS = 'feature.settings';

    public const string KEY_PENDING_SECTION_REQUESTS = 'header.pending_section_requests';

    public const int TTL_NAV_TIMETABLES = 600;

    public const int TTL_FEATURE_SETTING = 600;

    public const int TTL_PENDING_SECTION_REQUESTS = 60;

    /** @var Collection<int, Timetable>|null */
    protected ?Collection $memoizedTimetables = null;

    protected ?string $memoizedTimetablesDate = null;

    /** @var Collection<int, Timetable>|null */
    protected ?Collection $memoizedCompletedTimetables = null;

    protected ?string $memoizedCompletedTimetablesDate = null;

    /** @var Collection<int, FestivalEdition>|null */
    protected ?Collection $memoizedFestivalEditions = null;

    /** @var array<string, FeatureSetting> */
    protected array $memoizedFeatures = [];

    /** @var array{count: int, recent: Collection<int, SectionRequest>}|null */
    protected ?array $memoizedPendingSectionRequests = null;

    /**
     * ナビゲーション・セレクタ用の未完了タイムテーブル一覧を取得（リクエスト内メモ化 + Cache::remember）
     *
     * @param  callable(): Collection<int, Timetable>  $loader
     * @return Collection<int, Timetable>
     */
    public function getNavTimetables(callable $loader): Collection
    {
        $today = Carbon::now()->toDateString();

        if ($this->memoizedTimetables !== null && $this->memoizedTimetablesDate === $today) {
            return $this->memoizedTimetables;
        }

        $cacheKey = self::KEY_NAV_TIMETABLES.'.'.$today;
        $cached = Cache::get($cacheKey);

        if (is_array($cached)) {
            /** @var Collection<int, Timetable> $timetables */
            $timetables = Timetable::hydrate($cached);
            $this->memoizedTimetables = $timetables;
            $this->memoizedTimetablesDate = $today;

            return $timetables;
        }

        // 不正なキャッシュ値（__PHP_Incomplete_Class や古いシリアライズ形式など）を安全に自己修復
        if ($cached !== null) {
            Cache::forget($cacheKey);
        }

        /** @var Collection<int, Timetable> $timetables */
        $timetables = $loader();

        if (! $timetables instanceof Collection) {
            $timetables = new Collection($timetables);
        }

        $rawAttributes = $timetables->map(
            fn (Timetable $t): array => $t->getRawOriginal() ?: $t->getAttributes()
        )->all();

        Cache::put($cacheKey, $rawAttributes, self::TTL_NAV_TIMETABLES);
        $this->memoizedTimetables = $timetables;
        $this->memoizedTimetablesDate = $today;

        return $timetables;
    }

    /**
     * コンテキストバー用の運行完了（アーカイブ）タイムテーブル一覧を取得（リクエスト内メモ化 + Cache）
     *
     * @param  callable(): Collection<int, Timetable>  $loader
     * @return Collection<int, Timetable>
     */
    public function getCompletedTimetables(callable $loader): Collection
    {
        $today = Carbon::now()->toDateString();

        if ($this->memoizedCompletedTimetables !== null && $this->memoizedCompletedTimetablesDate === $today) {
            return $this->memoizedCompletedTimetables;
        }

        $cacheKey = self::KEY_COMPLETED_TIMETABLES.'.'.$today;
        $cached = Cache::get($cacheKey);

        if (is_array($cached)) {
            /** @var Collection<int, Timetable> $timetables */
            $timetables = Timetable::hydrate($cached);
            $this->memoizedCompletedTimetables = $timetables;
            $this->memoizedCompletedTimetablesDate = $today;

            return $timetables;
        }

        if ($cached !== null) {
            Cache::forget($cacheKey);
        }

        /** @var Collection<int, Timetable> $timetables */
        $timetables = $loader();

        if (! $timetables instanceof Collection) {
            $timetables = new Collection($timetables);
        }

        $rawAttributes = $timetables->map(
            fn (Timetable $t): array => $t->getRawOriginal() ?: $t->getAttributes()
        )->all();

        Cache::put($cacheKey, $rawAttributes, self::TTL_NAV_TIMETABLES);
        $this->memoizedCompletedTimetables = $timetables;
        $this->memoizedCompletedTimetablesDate = $today;

        return $timetables;
    }

    /**
     * 機能設定モデルを取得（リクエスト内メモ化 + Cache）
     *
     * @param  callable(): FeatureSetting  $loader
     */
    public function getFeatureSetting(string $featureKey, callable $loader): FeatureSetting
    {
        if (isset($this->memoizedFeatures[$featureKey])) {
            return $this->memoizedFeatures[$featureKey];
        }

        $cachedMap = Cache::get(self::KEY_FEATURE_SETTINGS);

        if (is_array($cachedMap) && isset($cachedMap[$featureKey]) && is_array($cachedMap[$featureKey])) {
            $setting = (new FeatureSetting)->newFromBuilder($cachedMap[$featureKey]);
            $this->memoizedFeatures[$featureKey] = $setting;

            return $setting;
        }

        if ($cachedMap !== null && ! is_array($cachedMap)) {
            Cache::forget(self::KEY_FEATURE_SETTINGS);
            $cachedMap = [];
        }

        $setting = $loader();
        $map = is_array($cachedMap) ? $cachedMap : [];
        $map[$featureKey] = $setting->getRawOriginal() ?: $setting->getAttributes();
        Cache::put(self::KEY_FEATURE_SETTINGS, $map, self::TTL_FEATURE_SETTING);
        $this->memoizedFeatures[$featureKey] = $setting;

        return $setting;
    }

    /**
     * ヘッダー通知ベル用の未処理班長要請サマリー（件数＋直近一覧）を取得
     *
     * @param  callable(): array{count: int, recent: Collection<int, SectionRequest>}  $loader
     * @return array{count: int, recent: Collection<int, SectionRequest>}
     */
    public function getPendingSectionRequestsSummary(callable $loader): array
    {
        if ($this->memoizedPendingSectionRequests !== null) {
            return $this->memoizedPendingSectionRequests;
        }

        $cached = Cache::get(self::KEY_PENDING_SECTION_REQUESTS);

        if (is_array($cached) && isset($cached['count'], $cached['recent']) && is_array($cached['recent'])) {
            /** @var Collection<int, SectionRequest> $recent */
            $recent = SectionRequest::hydrate($cached['recent']);
            if ($recent->isNotEmpty()) {
                $recent->load(['festivalEdition', 'section', 'requestedByStaff']);
            }
            $summary = [
                'count' => (int) $cached['count'],
                'recent' => $recent,
            ];
            $this->memoizedPendingSectionRequests = $summary;

            return $summary;
        }

        if ($cached !== null) {
            Cache::forget(self::KEY_PENDING_SECTION_REQUESTS);
        }

        /** @var array{count: int, recent: Collection<int, SectionRequest>} $summary */
        $summary = $loader();

        $recent = $summary['recent'] instanceof Collection ? $summary['recent'] : new Collection($summary['recent']);
        $cachedPayload = [
            'count' => (int) $summary['count'],
            'recent' => $recent->map(
                fn (SectionRequest $r): array => $r->getRawOriginal() ?: $r->getAttributes()
            )->all(),
        ];

        Cache::put(self::KEY_PENDING_SECTION_REQUESTS, $cachedPayload, self::TTL_PENDING_SECTION_REQUESTS);
        $this->memoizedPendingSectionRequests = $summary;

        return $summary;
    }

    public function forgetTimetables(): void
    {
        $today = Carbon::now()->toDateString();

        $this->memoizedTimetables = null;
        $this->memoizedTimetablesDate = null;
        $this->memoizedCompletedTimetables = null;
        $this->memoizedCompletedTimetablesDate = null;
        Cache::forget(self::KEY_NAV_TIMETABLES);
        Cache::forget(self::KEY_COMPLETED_TIMETABLES);
        Cache::forget(self::KEY_NAV_TIMETABLES.'.'.$today);
        Cache::forget(self::KEY_COMPLETED_TIMETABLES.'.'.$today);
    }

    public function forgetFeature(?string $featureKey = null): void
    {
        if ($featureKey === null) {
            $this->memoizedFeatures = [];
        } else {
            unset($this->memoizedFeatures[$featureKey]);
        }

        Cache::forget(self::KEY_FEATURE_SETTINGS);
    }

    public function forgetPendingSectionRequests(): void
    {
        $this->memoizedPendingSectionRequests = null;
        Cache::forget(self::KEY_PENDING_SECTION_REQUESTS);
    }

    /**
     * グローバルコンテキスト用の開催回次一覧を取得（リクエスト内メモ化 + Cache）
     *
     * @param  callable(): Collection<int, FestivalEdition>  $loader
     * @return Collection<int, FestivalEdition>
     */
    public function getFestivalEditions(callable $loader): Collection
    {
        if ($this->memoizedFestivalEditions !== null) {
            return $this->memoizedFestivalEditions;
        }

        $cached = Cache::get(self::KEY_FESTIVAL_EDITIONS);

        if (is_array($cached)) {
            /** @var Collection<int, FestivalEdition> $editions */
            $editions = FestivalEdition::hydrate($cached);
            $this->memoizedFestivalEditions = $editions;

            return $editions;
        }

        if ($cached !== null) {
            Cache::forget(self::KEY_FESTIVAL_EDITIONS);
        }

        /** @var Collection<int, FestivalEdition> $editions */
        $editions = $loader();

        if (! $editions instanceof Collection) {
            $editions = new Collection($editions);
        }

        $rawAttributes = $editions->map(
            fn (FestivalEdition $e): array => $e->getRawOriginal() ?: $e->getAttributes()
        )->all();

        Cache::put(self::KEY_FESTIVAL_EDITIONS, $rawAttributes, self::TTL_NAV_TIMETABLES);
        $this->memoizedFestivalEditions = $editions;

        return $editions;
    }

    public function forgetFestivalEditions(): void
    {
        $this->memoizedFestivalEditions = null;
        Cache::forget(self::KEY_FESTIVAL_EDITIONS);
    }

    /**
     * 対象モデルに対応するキャッシュをまとめて無効化
     */
    public function forgetForModel(Model $model): void
    {
        if ($model instanceof Timetable) {
            $this->forgetTimetables();
            $this->forgetPendingSectionRequests();

            return;
        }

        if ($model instanceof FestivalEdition) {
            $this->forgetFestivalEditions();

            return;
        }

        if ($model instanceof FeatureSetting) {
            $key = $model->getAttribute('feature_key');
            $this->forgetFeature(is_string($key) && $key !== '' ? $key : null);

            return;
        }

        if ($model instanceof SectionRequest) {
            $this->forgetPendingSectionRequests();
        }
    }

    public function clearRequestCache(): void
    {
        $this->memoizedTimetables = null;
        $this->memoizedTimetablesDate = null;
        $this->memoizedCompletedTimetables = null;
        $this->memoizedCompletedTimetablesDate = null;
        $this->memoizedFestivalEditions = null;
        $this->memoizedFeatures = [];
        $this->memoizedPendingSectionRequests = null;
    }
}
