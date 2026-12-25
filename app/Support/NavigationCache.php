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
     * @param  callable(): Collection<int, Timetable>  $loader
     * @return Collection<int, Timetable>
     */
    public function getNavTimetables(callable $loader): Collection
    {
        $today = $this->todayJst();
        if ($this->memoizedTimetables !== null && $this->memoizedTimetablesDate === $today) {
            return $this->memoizedTimetables;
        }

        $timetables = $this->rememberModelCollection(
            cacheKey: self::KEY_NAV_TIMETABLES.'.'.$today,
            modelClass: Timetable::class,
            ttl: self::TTL_NAV_TIMETABLES,
            loader: $loader,
        );

        $this->memoizedTimetables = $timetables;
        $this->memoizedTimetablesDate = $today;

        return $timetables;
    }

    /**
     * @param  callable(): Collection<int, Timetable>  $loader
     * @return Collection<int, Timetable>
     */
    public function getCompletedTimetables(callable $loader): Collection
    {
        $today = $this->todayJst();
        if ($this->memoizedCompletedTimetables !== null && $this->memoizedCompletedTimetablesDate === $today) {
            return $this->memoizedCompletedTimetables;
        }

        $timetables = $this->rememberModelCollection(
            cacheKey: self::KEY_COMPLETED_TIMETABLES.'.'.$today,
            modelClass: Timetable::class,
            ttl: self::TTL_NAV_TIMETABLES,
            loader: $loader,
        );

        $this->memoizedCompletedTimetables = $timetables;
        $this->memoizedCompletedTimetablesDate = $today;

        return $timetables;
    }

    /**
     * @param  callable(): Collection<int, FestivalEdition>  $loader
     * @return Collection<int, FestivalEdition>
     */
    public function getFestivalEditions(callable $loader): Collection
    {
        if ($this->memoizedFestivalEditions !== null) {
            return $this->memoizedFestivalEditions;
        }

        $editions = $this->rememberModelCollection(
            cacheKey: self::KEY_FESTIVAL_EDITIONS,
            modelClass: FestivalEdition::class,
            ttl: self::TTL_NAV_TIMETABLES,
            loader: $loader,
        );

        $this->memoizedFestivalEditions = $editions;

        return $editions;
    }

    /**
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

            return $this->memoizedPendingSectionRequests = [
                'count' => (int) $cached['count'],
                'recent' => $recent,
            ];
        }

        if ($cached !== null) {
            Cache::forget(self::KEY_PENDING_SECTION_REQUESTS);
        }

        $summary = $loader();
        $recent = $summary['recent'] instanceof Collection ? $summary['recent'] : new Collection($summary['recent']);

        Cache::put(self::KEY_PENDING_SECTION_REQUESTS, [
            'count' => (int) $summary['count'],
            'recent' => $this->serializeModels($recent),
        ], self::TTL_PENDING_SECTION_REQUESTS);

        return $this->memoizedPendingSectionRequests = $summary;
    }

    public function forgetTimetables(): void
    {
        $today = $this->todayJst();

        $this->memoizedTimetables = null;
        $this->memoizedTimetablesDate = null;
        $this->memoizedCompletedTimetables = null;
        $this->memoizedCompletedTimetablesDate = null;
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

    public function forgetFestivalEditions(): void
    {
        $this->memoizedFestivalEditions = null;
        Cache::forget(self::KEY_FESTIVAL_EDITIONS);
    }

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

    /**
     * @template TModel of Model
     *
     * @param  class-string<TModel>  $modelClass
     * @param  callable(): Collection<int, TModel>  $loader
     * @return Collection<int, TModel>
     */
    protected function rememberModelCollection(string $cacheKey, string $modelClass, int $ttl, callable $loader): Collection
    {
        $cached = Cache::get($cacheKey);

        if (is_array($cached)) {
            /** @var Collection<int, TModel> $hydrated */
            $hydrated = $modelClass::hydrate($cached);

            return $hydrated;
        }

        // 不正なキャッシュ値（古いシリアライズ形式など）を安全に自己修復
        if ($cached !== null) {
            Cache::forget($cacheKey);
        }

        $models = $loader();
        if (! $models instanceof Collection) {
            $models = new Collection($models);
        }

        Cache::put($cacheKey, $this->serializeModels($models), $ttl);

        return $models;
    }

    /**
     * @param  Collection<int, Model>  $models
     * @return array<int, array<string, mixed>>
     */
    protected function serializeModels(Collection $models): array
    {
        return $models->map(
            static fn (Model $model): array => $model->getRawOriginal() ?: $model->getAttributes()
        )->all();
    }

    protected function todayJst(): string
    {
        return Carbon::now('Asia/Tokyo')->toDateString();
    }
}
