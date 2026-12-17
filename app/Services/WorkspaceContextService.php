<?php

namespace App\Services;

use App\DTOs\WorkspaceContextDTO;
use App\Enums\Goza\FestivalEditionStatus;
use App\Enums\WorkspaceMode;
use App\Models\FestivalEdition;
use App\Models\Timetable;
use App\Repositories\Contracts\FestivalEditionRepositoryInterface;
use App\Repositories\Contracts\TimetableRepositoryInterface;
use App\Support\NavigationCache;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class WorkspaceContextService
{
    public const string SESSION_EDITION_ID = 'workspace.festival_edition_id';

    public const string SESSION_TIMETABLE_ID = 'workspace.timetable_id';

    public const string SESSION_MODE = 'workspace.mode';

    protected ?WorkspaceContextDTO $memoizedContext = null;

    protected ?Request $memoizedRequest = null;

    public function __construct(
        protected FestivalEditionRepositoryInterface $editionRepository,
        protected TimetableRepositoryInterface $timetableRepository,
        protected PhaseService $phaseService,
        protected NavigationCache $navigationCache,
    ) {}

    /**
     * 現在リクエストのルートパラメータ・クエリから選択コンテキストをセッションへ同期
     */
    public function syncFromRequest(Request $request): void
    {
        if (! $request->hasSession()) {
            return;
        }

        $routeTimetable = $request->route('timetable');
        $resolvedTimetable = null;

        if ($routeTimetable instanceof Timetable) {
            $resolvedTimetable = $routeTimetable;
        } elseif (is_numeric($routeTimetable) && (int) $routeTimetable > 0) {
            $resolvedTimetable = $this->timetableRepository->findById((int) $routeTimetable);
        } elseif ($request->filled('timetable_id') && is_numeric($request->input('timetable_id'))) {
            $timetableId = (int) $request->input('timetable_id');
            if ($timetableId > 0) {
                $resolvedTimetable = $this->timetableRepository->findById($timetableId);
            }
        }

        if ($resolvedTimetable !== null) {
            $request->session()->put(self::SESSION_TIMETABLE_ID, $resolvedTimetable->id);
            if ($resolvedTimetable->festival_edition_id) {
                $request->session()->put(self::SESSION_EDITION_ID, $resolvedTimetable->festival_edition_id);
            }
            $this->memoizedContext = null;

            return;
        }

        if ($request->filled('festival_edition_id') && is_numeric($request->input('festival_edition_id'))) {
            $editionId = (int) $request->input('festival_edition_id');
            if ($editionId > 0) {
                $request->session()->put(self::SESSION_EDITION_ID, $editionId);
                $this->memoizedContext = null;
            }
        }
    }

    /**
     * グローバルコンテキスト（回次・運行日・モード）を解決して取得
     */
    public function resolve(?Request $request = null, ?Carbon $now = null): WorkspaceContextDTO
    {
        $request = $request ?? request();

        if ($this->memoizedContext !== null && $this->memoizedRequest === $request && $now === null) {
            return $this->memoizedContext;
        }

        $now = $now ?? Carbon::now('Asia/Tokyo');

        $editions = $this->navigationCache->getFestivalEditions(
            fn (): EloquentCollection => $this->editionRepository->getAllWithCounts()
        );
        $activeTimetables = $this->timetableRepository->getSelectableTimetables();
        $completedTimetables = $this->timetableRepository->getCompletedTimetables();

        $allTimetables = $activeTimetables->concat($completedTimetables);

        $sessionEditionId = $request->hasSession() ? $request->session()->get(self::SESSION_EDITION_ID) : null;
        $sessionTimetableId = $request->hasSession() ? $request->session()->get(self::SESSION_TIMETABLE_ID) : null;
        $sessionModeRaw = $request->hasSession() ? $request->session()->get(self::SESSION_MODE) : null;

        // 1. 運行日の解決（セッション優先 → 未設定時のみアクティブ/直近）
        $selectedTimetable = null;
        if (is_numeric($sessionTimetableId)) {
            $selectedTimetable = $allTimetables->firstWhere('id', (int) $sessionTimetableId);
        }

        // 2. 開催回次の解決（セッション優先 → 運行日親回次 → open/active/最新）
        $selectedEdition = null;
        if (is_numeric($sessionEditionId)) {
            $selectedEdition = $editions->firstWhere('id', (int) $sessionEditionId);
        }

        if ($selectedEdition === null && $selectedTimetable?->festival_edition_id) {
            $selectedEdition = $editions->firstWhere('id', (int) $selectedTimetable->festival_edition_id);
        }

        if ($selectedEdition === null) {
            $selectedEdition = $editions->firstWhere('status', FestivalEditionStatus::Active->value)
                ?? $editions->firstWhere('status', FestivalEditionStatus::Preparing->value)
                ?? $editions->firstWhere('status', FestivalEditionStatus::Recruiting->value)
                ?? $editions->firstWhere('status', FestivalEditionStatus::Planning->value)
                ?? $editions->first();
        }

        if ($selectedTimetable === null) {
            if ($selectedEdition !== null) {
                $selectedTimetable = $this->pickTimetableForEdition($selectedEdition->id, $activeTimetables, $completedTimetables, $now);
            }
            if ($selectedTimetable === null) {
                $selectedTimetable = $this->pickClosestTimetable($activeTimetables, $now)
                    ?? $completedTimetables->first();
            }
        }

        // 3. モードの解決（セッション明示設定優先 → 本日開催日なら自動当日モード）
        $isAutoOperationsDay = $this->phaseService->getCurrentContext($now)->isMainEventDay;
        $mode = is_string($sessionModeRaw) ? WorkspaceMode::tryFrom($sessionModeRaw) : null;
        if ($mode === null) {
            $mode = $isAutoOperationsDay ? WorkspaceMode::Operations : WorkspaceMode::Planning;
        }

        $context = new WorkspaceContextDTO(
            edition: $selectedEdition,
            timetable: $selectedTimetable,
            mode: $mode,
            isAutoOperationsDay: $isAutoOperationsDay,
            editions: $editions,
            activeTimetables: $activeTimetables,
            completedTimetables: $completedTimetables,
        );

        if ($now->isSameMinute(Carbon::now('Asia/Tokyo'))) {
            $this->memoizedContext = $context;
            $this->memoizedRequest = $request;
        }

        return $context;
    }

    /**
     * 現在選択中の運行日を取得
     */
    public function getSelectedTimetable(?Request $request = null): ?Timetable
    {
        return $this->resolve($request)->timetable;
    }

    /**
     * 現在選択中の開催回次を取得
     */
    public function getSelectedEdition(?Request $request = null): ?FestivalEdition
    {
        return $this->resolve($request)->edition;
    }

    /**
     * ユーザーのコンテキスト切替操作をセッションへ反映
     */
    public function updateSelection(
        Request $request,
        ?int $editionId,
        ?int $timetableId,
        ?WorkspaceMode $mode,
        string $changedField = 'timetable',
    ): WorkspaceContextDTO {
        $this->memoizedContext = null;

        $activeTimetables = $this->timetableRepository->getSelectableTimetables();
        $completedTimetables = $this->timetableRepository->getCompletedTimetables();
        $allTimetables = $activeTimetables->concat($completedTimetables);

        if ($changedField === 'edition' && $editionId !== null) {
            $request->session()->put(self::SESSION_EDITION_ID, $editionId);

            // 新回次に紐づく運行日を自動選択（存在する場合）
            $editionTimetable = $this->pickTimetableForEdition(
                $editionId,
                $activeTimetables,
                $completedTimetables,
                Carbon::now('Asia/Tokyo')
            );
            if ($editionTimetable !== null) {
                $request->session()->put(self::SESSION_TIMETABLE_ID, $editionTimetable->id);
            }
        } elseif ($timetableId !== null) {
            $targetTimetable = $allTimetables->firstWhere('id', $timetableId);
            if ($targetTimetable !== null) {
                $request->session()->put(self::SESSION_TIMETABLE_ID, $targetTimetable->id);
                if ($targetTimetable->festival_edition_id) {
                    $request->session()->put(self::SESSION_EDITION_ID, (int) $targetTimetable->festival_edition_id);
                }
            }
        } elseif ($editionId !== null) {
            $request->session()->put(self::SESSION_EDITION_ID, $editionId);
        }

        if ($mode !== null) {
            $request->session()->put(self::SESSION_MODE, $mode->value);
        }

        return $this->resolve($request);
    }

    /**
     * コンテキスト切替後の安全なリダイレクト先URLを解決
     */
    public function resolveSwitchRedirectUrl(
        ?string $currentUrl,
        WorkspaceContextDTO $context,
        string $changedField = 'timetable',
    ): string {
        $fallback = route('dashboard');
        if (! is_string($currentUrl) || trim($currentUrl) === '') {
            return $fallback;
        }

        $parsed = parse_url($currentUrl);
        if (! is_array($parsed)) {
            return $fallback;
        }

        // オープンリダイレクト防止: 同一ホストまたは相対パスのみ許可
        if (isset($parsed['host'])) {
            $appHost = parse_url(config('app.url'), PHP_URL_HOST);
            $requestHost = request()->getHost();
            if ($parsed['host'] !== $requestHost && $parsed['host'] !== $appHost) {
                return $fallback;
            }
        }

        $path = $parsed['path'] ?? '/dashboard';
        if (! str_starts_with($path, '/')) {
            return $fallback;
        }

        $queryParams = [];
        if (! empty($parsed['query'])) {
            parse_str($parsed['query'], $queryParams);
        }

        $selectedTimetableId = $context->timetable?->id;
        $selectedEditionId = $context->edition?->id;

        if (($changedField === 'timetable' || $changedField === 'edition') && $selectedTimetableId !== null) {
            // /timetables/{id}(/...) 形式なら同一機能のまま新運行日IDへ切り替え
            if (preg_match('#^/timetables/\d+(/.*)?$#', $path, $matches) === 1) {
                $suffix = $matches[1] ?? '';

                return '/timetables/'.$selectedTimetableId.$suffix
                    .($queryParams !== [] ? '?'.http_build_query($queryParams) : '');
            }

            // /timetable (進行表マトリクス) なら ?timetable_id= を差し替え
            if ($path === '/timetable') {
                $queryParams['timetable_id'] = $selectedTimetableId;

                return '/timetable?'.http_build_query($queryParams);
            }
        }

        if ($changedField === 'edition' && $selectedEditionId !== null) {
            $editionScopedPaths = [
                '/booth-facility-masters',
                '/site-maps',
                '/visitor-maps',
                '/goza/applications',
                '/goza/applications/import',
                '/goza/equipments',
                '/goza/settlement',
                '/logistics',
                '/logistics/timeline',
                '/logistics/lookup',
            ];
            if (in_array($path, $editionScopedPaths, true)) {
                $queryParams['festival_edition_id'] = $selectedEditionId;

                return $path.'?'.http_build_query($queryParams);
            }
        }

        return $path.($queryParams !== [] ? '?'.http_build_query($queryParams) : '');
    }

    /**
     * リクエスト内メモ化をクリア
     */
    public function clearMemoized(): void
    {
        $this->memoizedContext = null;
    }

    /**
     * @param  EloquentCollection<int, Timetable>  $activeTimetables
     * @param  EloquentCollection<int, Timetable>  $completedTimetables
     */
    protected function pickTimetableForEdition(
        int $editionId,
        EloquentCollection $activeTimetables,
        EloquentCollection $completedTimetables,
        Carbon $now,
    ): ?Timetable {
        $editionActive = $activeTimetables->where('festival_edition_id', $editionId)->values();
        if ($editionActive->isNotEmpty()) {
            return $this->pickClosestTimetable($editionActive, $now);
        }

        return $completedTimetables->where('festival_edition_id', $editionId)->first();
    }

    /**
     * @param  Collection<int, Timetable>  $timetables
     */
    protected function pickClosestTimetable(Collection $timetables, Carbon $now): ?Timetable
    {
        if ($timetables->isEmpty()) {
            return null;
        }

        $today = $now->toDateString();
        $todayActive = $timetables->first(
            fn (Timetable $t): bool => $t->target_date?->format('Y-m-d') === $today && $t->status === 'active'
        );
        if ($todayActive !== null) {
            return $todayActive;
        }

        $active = $timetables->firstWhere('status', 'active');
        if ($active !== null) {
            return $active;
        }

        return $timetables->sortBy(function (Timetable $t) use ($now): int {
            $targetDateStr = $t->target_date?->format('Y-m-d') ?? $now->toDateString();
            $startAt = Carbon::parse($targetDateStr.' '.($t->start_time ?: '09:00:00'), 'Asia/Tokyo');

            return (int) abs($now->diffInSeconds($startAt, false));
        })->first();
    }
}
