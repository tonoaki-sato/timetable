<?php

namespace App\Services;

use App\DTOs\WorkspaceContextDTO;
use App\Enums\Goza\FestivalEditionStatus;
use App\Enums\WorkspaceMode;
use App\Models\FestivalEdition;
use App\Models\SiteMap;
use App\Models\Timetable;
use App\Models\VisitorMap;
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

    /**
     * @var array<int, string>
     */
    private const array EDITION_SCOPED_PATHS = [
        '/edition-sections',
        '/assignments',
        '/booth-facility-masters',
        '/site-maps',
        '/visitor-maps',
        '/goza/applications',
        '/goza/applications/import',
        '/goza/roster',
        '/goza/equipments',
        '/goza/checkin',
        '/goza/incidents',
        '/goza/settlement',
        '/logistics',
        '/logistics/timeline',
        '/logistics/lookup',
        '/logistics/rentals',
        '/equipments/requirements',
    ];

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

        $resolvedTimetable = $this->resolveRequestedTimetable($request);
        if ($resolvedTimetable !== null) {
            $request->session()->put(self::SESSION_TIMETABLE_ID, $resolvedTimetable->id);
            if ($resolvedTimetable->festival_edition_id !== null) {
                $request->session()->put(self::SESSION_EDITION_ID, (int) $resolvedTimetable->festival_edition_id);
            }
            $this->memoizedContext = null;

            return;
        }

        $routeSiteMap = $request->route('siteMap');
        if ($routeSiteMap instanceof SiteMap && $routeSiteMap->festival_edition_id) {
            $this->syncEditionSelectionToSession($request, (int) $routeSiteMap->festival_edition_id);

            return;
        }

        $routeVisitorMap = $request->route('visitorMap');
        if ($routeVisitorMap instanceof VisitorMap && $routeVisitorMap->festival_edition_id) {
            $this->syncEditionSelectionToSession($request, (int) $routeVisitorMap->festival_edition_id);

            return;
        }

        if ($request->filled('festival_edition_id') && is_numeric($request->input('festival_edition_id'))) {
            $editionId = (int) $request->input('festival_edition_id');
            if ($editionId > 0) {
                $this->syncEditionSelectionToSession($request, $editionId);
            }
        }
    }

    /**
     * グローバルコンテキスト（開催回次・当該回次の運行日・モード）を解決して取得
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
        $allTimetables = $this->getAllTimetablesSorted();

        $sessionEditionId = $request->hasSession() ? $request->session()->get(self::SESSION_EDITION_ID) : null;
        $sessionTimetableId = $request->hasSession() ? $request->session()->get(self::SESSION_TIMETABLE_ID) : null;
        $sessionModeRaw = $request->hasSession() ? $request->session()->get(self::SESSION_MODE) : null;

        // 1. 開催回次（親）の解決（セッション優先 → セッション運行日の親回次 → Active/Preparing/Recruiting/Planning → 最新）
        $selectedEdition = null;
        if (is_numeric($sessionEditionId)) {
            $selectedEdition = $editions->firstWhere('id', (int) $sessionEditionId);
        }

        if ($selectedEdition === null && is_numeric($sessionTimetableId)) {
            $sessionTimetableObj = $allTimetables->firstWhere('id', (int) $sessionTimetableId);
            if ($sessionTimetableObj?->festival_edition_id !== null) {
                $selectedEdition = $editions->firstWhere('id', (int) $sessionTimetableObj->festival_edition_id);
            }
        }

        if ($selectedEdition === null) {
            $selectedEdition = $editions->firstWhere('status', FestivalEditionStatus::Active->value)
                ?? $editions->firstWhere('status', FestivalEditionStatus::Preparing->value)
                ?? $editions->firstWhere('status', FestivalEditionStatus::Recruiting->value)
                ?? $editions->firstWhere('status', FestivalEditionStatus::Planning->value)
                ?? $editions->first();
        }

        // 2. 選択中回次に属する運行日一覧のみを抽出（別回次へのフォールバックは行わない）
        $editionTimetables = $selectedEdition !== null
            ? new EloquentCollection(
                $allTimetables
                    ->filter(static fn (Timetable $t): bool => (int) $t->festival_edition_id === (int) $selectedEdition->id)
                    ->values()
                    ->all()
            )
            : $allTimetables;

        // 3. 選択中運行日（子）の解決（当該回次内のセッション一致 → 推奨運行日）
        $selectedTimetable = null;
        if (is_numeric($sessionTimetableId)) {
            $selectedTimetable = $editionTimetables->firstWhere('id', (int) $sessionTimetableId);

            // 例外救済: 開催回次未紐づけ（festival_edition_id = null）の運行日をルート/クエリで直接閲覧中
            if ($selectedTimetable === null && $this->isExplicitlyTargetingTimetable($request, (int) $sessionTimetableId)) {
                $orphan = $allTimetables->firstWhere('id', (int) $sessionTimetableId);
                if ($orphan !== null && $orphan->festival_edition_id === null) {
                    $selectedTimetable = $orphan;
                }
            }
        }

        if ($selectedTimetable === null) {
            $selectedTimetable = $this->pickPreferredTimetable($editionTimetables, $now);
        }

        // 4. モードの解決（セッション明示設定優先 → 本日開催日なら自動当日モード）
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
            editionTimetables: $editionTimetables,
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
     * 指定運行日と同じ開催回次に属する運行日一覧（開催日昇順）を取得
     *
     * @return EloquentCollection<int, Timetable>
     */
    public function getSiblingTimetables(Timetable $timetable): EloquentCollection
    {
        $all = $this->getAllTimetablesSorted();

        $siblings = $timetable->festival_edition_id !== null
            ? $all->filter(static fn (Timetable $t): bool => (int) $t->festival_edition_id === (int) $timetable->festival_edition_id)
            : $all->filter(static fn (Timetable $t): bool => $t->festival_edition_id === null);

        if (! $siblings->contains('id', $timetable->id)) {
            $siblings = $siblings->push($timetable)
                ->sortBy(static fn (Timetable $t): array => [$t->target_date?->format('Y-m-d') ?? '9999-12-31', (int) $t->id]);
        }

        return new EloquentCollection($siblings->values()->all());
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

        $allTimetables = $this->getAllTimetablesSorted();

        if ($changedField === 'edition' && $editionId !== null) {
            $this->syncEditionSelectionToSession($request, $editionId);
        } elseif ($timetableId !== null) {
            $targetTimetable = $allTimetables->firstWhere('id', $timetableId);
            if ($targetTimetable !== null) {
                $request->session()->put(self::SESSION_TIMETABLE_ID, $targetTimetable->id);
                if ($targetTimetable->festival_edition_id !== null) {
                    $request->session()->put(self::SESSION_EDITION_ID, (int) $targetTimetable->festival_edition_id);
                }
            }
        } elseif ($editionId !== null) {
            $this->syncEditionSelectionToSession($request, $editionId);
        }

        if ($mode !== null) {
            $request->session()->put(self::SESSION_MODE, $mode->value);
        }

        return $this->resolve($request);
    }

    /**
     * コンテキスト切替後の安全なリダイレクト先URLおよび案内メッセージを解決
     *
     * @return array{url: string, notice: ?string}
     */
    public function resolveSwitchRedirect(
        ?string $currentUrl,
        WorkspaceContextDTO $context,
        string $changedField = 'timetable',
    ): array {
        $fallback = ['url' => route('dashboard'), 'notice' => null];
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

        if ($changedField === 'timetable' || $changedField === 'edition') {
            // 1. 運行日依存画面（/timetables/{id}/... または /timetable）
            if (preg_match('#^/timetables/\d+(/.*)?$#', $path, $matches) === 1) {
                if ($selectedTimetableId !== null) {
                    $suffix = $matches[1] ?? '';

                    return [
                        'url' => '/timetables/'.$selectedTimetableId.$suffix
                            .($queryParams !== [] ? '?'.http_build_query($queryParams) : ''),
                        'notice' => null,
                    ];
                }

                return [
                    'url' => route('timetables.index'),
                    'notice' => $this->buildNoTimetableNotice($context->edition),
                ];
            }

            if ($path === '/timetable') {
                if ($selectedTimetableId !== null) {
                    $queryParams['timetable_id'] = $selectedTimetableId;

                    return [
                        'url' => '/timetable?'.http_build_query($queryParams),
                        'notice' => null,
                    ];
                }

                return [
                    'url' => route('timetables.index'),
                    'notice' => $this->buildNoTimetableNotice($context->edition),
                ];
            }

            // 2. 白地図・来場者マップのエディタ/プレビューからは新回次の一覧へ戻る
            if (preg_match('#^/site-maps/\d+/editor$#', $path) === 1) {
                return [
                    'url' => route('site-maps.index', $selectedEditionId !== null ? ['festival_edition_id' => $selectedEditionId] : []),
                    'notice' => null,
                ];
            }

            if (preg_match('#^/visitor-maps/\d+/(editor|preview)$#', $path) === 1) {
                return [
                    'url' => route('visitor-maps.index', $selectedEditionId !== null ? ['festival_edition_id' => $selectedEditionId] : []),
                    'notice' => null,
                ];
            }

            // 3. 回次スコープ一覧画面の ?festival_edition_id= を追従させる
            if ($selectedEditionId !== null && in_array($path, self::EDITION_SCOPED_PATHS, true)) {
                unset($queryParams['page']);
                $queryParams['festival_edition_id'] = $selectedEditionId;

                return [
                    'url' => $path.'?'.http_build_query($queryParams),
                    'notice' => null,
                ];
            }
        }

        return [
            'url' => $path.($queryParams !== [] ? '?'.http_build_query($queryParams) : ''),
            'notice' => null,
        ];
    }

    /**
     * リクエスト内メモ化をクリア
     */
    public function clearMemoized(): void
    {
        $this->memoizedContext = null;
    }

    /**
     * 開催回次切替時にセッションの親子整合（edition ⇔ timetable）を維持する
     */
    protected function syncEditionSelectionToSession(Request $request, int $editionId, ?Carbon $now = null): void
    {
        $now ??= Carbon::now('Asia/Tokyo');
        $request->session()->put(self::SESSION_EDITION_ID, $editionId);

        $allTimetables = $this->getAllTimetablesSorted();
        $editionTimetables = new EloquentCollection(
            $allTimetables
                ->filter(static fn (Timetable $t): bool => (int) $t->festival_edition_id === $editionId)
                ->values()
                ->all()
        );

        $currentTimetableId = $request->session()->get(self::SESSION_TIMETABLE_ID);
        if (is_numeric($currentTimetableId) && $editionTimetables->contains('id', (int) $currentTimetableId)) {
            $this->memoizedContext = null;

            return;
        }

        $preferred = $this->pickPreferredTimetable($editionTimetables, $now);
        if ($preferred !== null) {
            $request->session()->put(self::SESSION_TIMETABLE_ID, $preferred->id);
        } else {
            $request->session()->forget(self::SESSION_TIMETABLE_ID);
        }

        $this->memoizedContext = null;
    }

    /**
     * NavigationCache 経由で全運行日（開催日昇順・ID昇順）を取得
     *
     * @return EloquentCollection<int, Timetable>
     */
    protected function getAllTimetablesSorted(): EloquentCollection
    {
        $activeTimetables = $this->timetableRepository->getSelectableTimetables();
        $completedTimetables = $this->timetableRepository->getCompletedTimetables();

        $sorted = $activeTimetables->concat($completedTimetables)
            ->sortBy(static fn (Timetable $t): array => [$t->target_date?->format('Y-m-d') ?? '9999-12-31', (int) $t->id])
            ->values();

        return new EloquentCollection($sorted->all());
    }

    protected function resolveRequestedTimetable(Request $request): ?Timetable
    {
        $routeTimetable = $request->route('timetable');
        if ($routeTimetable instanceof Timetable) {
            return $routeTimetable;
        }
        if (is_numeric($routeTimetable) && (int) $routeTimetable > 0) {
            return $this->timetableRepository->findById((int) $routeTimetable);
        }
        if ($request->filled('timetable_id') && is_numeric($request->input('timetable_id'))) {
            $timetableId = (int) $request->input('timetable_id');
            if ($timetableId > 0) {
                return $this->timetableRepository->findById($timetableId);
            }
        }

        return null;
    }

    protected function isExplicitlyTargetingTimetable(Request $request, int $timetableId): bool
    {
        $routeTimetable = $request->route('timetable');
        if ($routeTimetable instanceof Timetable && (int) $routeTimetable->id === $timetableId) {
            return true;
        }
        if (is_numeric($routeTimetable) && (int) $routeTimetable === $timetableId) {
            return true;
        }

        return $request->filled('timetable_id') && is_numeric($request->input('timetable_id')) && (int) $request->input('timetable_id') === $timetableId;
    }

    /**
     * 運行日一覧から最適な代表運行日を選定（当日 → 未来最寄り → 過去最新）
     *
     * @param  Collection<int, Timetable>  $timetables
     */
    protected function pickPreferredTimetable(Collection $timetables, Carbon $now): ?Timetable
    {
        if ($timetables->isEmpty()) {
            return null;
        }

        $today = $now->toDateString();

        $todayTimetable = $timetables->first(
            static fn (Timetable $t): bool => $t->target_date?->format('Y-m-d') === $today
        );
        if ($todayTimetable !== null) {
            return $todayTimetable;
        }

        $upcoming = $timetables
            ->filter(static fn (Timetable $t): bool => $t->target_date !== null && $t->target_date->format('Y-m-d') > $today)
            ->sortBy(static fn (Timetable $t): array => [$t->target_date->format('Y-m-d'), (int) $t->id])
            ->first();
        if ($upcoming !== null) {
            return $upcoming;
        }

        return $timetables
            ->sortByDesc(static fn (Timetable $t): array => [$t->target_date?->format('Y-m-d') ?? '0000-00-00', (int) $t->id])
            ->first();
    }

    protected function buildNoTimetableNotice(?FestivalEdition $edition): string
    {
        $editionLabel = $edition?->name ?? '選択した開催回次';

        return "「{$editionLabel}」にはまだ運行日程が登録されていません。運行日程を登録してください。";
    }
}
