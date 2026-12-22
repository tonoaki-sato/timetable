@php
    $overlapSeed = $tasks->map(fn ($t) => [
        'id' => (int) $t->id,
        'task_group_id' => (int) $t->task_group_id,
        'lane_id' => $t->taskGroup?->lane_id !== null ? (int) $t->taskGroup->lane_id : null,
        'title' => (string) $t->title,
        'start_at' => $t->start_at?->format('Y-m-d\TH:i') ?? '',
        'end_at' => $t->end_at?->format('Y-m-d\TH:i') ?? '',
        'date_time_range' => $t->presenter()->dateTimeRange(),
    ])->values()->all();

    $viewMode = $filter->viewMode;
    $currentQueryBase = array_filter([
        'date_from' => $filter->dateFrom?->toDateString(),
        'date_to' => $filter->dateTo?->toDateString(),
        'scope' => ! $filter->hasDateRange() ? 'all' : null,
        'task_group_id' => $filter->taskGroupId,
        'lane' => $filter->laneFilter !== 'all' ? $filter->laneFilter : null,
        'search' => $filter->keyword,
    ], fn ($v) => $v !== null && $v !== '');
@endphp

<x-layouts.app title="タスク管理">
    <div id="tasks-workspace"
         class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 space-y-4"
         data-default-date="{{ $defaultTaskDate }}"
         data-tasks-summary='@json($overlapSeed, JSON_UNESCAPED_UNICODE)'>

        {{-- 1行ヘッダー（ui-list-and-nav-standards 準拠） --}}
        <x-page-header
            title="タスク管理"
            icon="📝"
            description="業務グループごとに日時ベースでタスクを管理し、担当班は後から割り当てできます。">
            <x-slot:breadcrumbs>
                <span class="text-slate-500">⏱️ 運行・人員</span>
                <span class="text-slate-300">/</span>
                <span class="text-slate-700 font-bold truncate">📝 タスク管理</span>
            </x-slot:breadcrumbs>

            <x-slot:actions>
                @can('create', \App\Models\TaskGroup::class)
                    <x-ui.button variant="header-action" id="open-group-create-modal-btn">
                        <span>📂</span>
                        <span>グループ追加</span>
                    </x-ui.button>
                @endcan
                @can('create', \App\Models\Task::class)
                    <x-ui.button variant="header-action" id="open-common-create-modal-btn">
                        <span>🌐</span>
                        <span>共通タスク一括</span>
                    </x-ui.button>
                    <x-ui.button variant="header-action" id="open-task-create-modal-btn">
                        <span>➕</span>
                        <span>タスク追加</span>
                    </x-ui.button>
                @endcan
            </x-slot:actions>
        </x-page-header>

        {{-- フラッシュメッセージ --}}
        @if(session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-bold text-emerald-800">
                {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-bold text-rose-800">
                {{ session('error') }}
            </div>
        @endif

        {{-- 1行サマリーバー --}}
        <div class="flex flex-wrap items-center gap-x-5 gap-y-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs text-slate-600 shadow-2xs">
            <div class="flex items-center gap-1.5">
                <span class="text-slate-400">全タスクグループ</span>
                <span class="font-bold font-mono text-slate-900">{{ $totalGroupsCount }}件</span>
            </div>
            <span class="text-slate-300">|</span>
            <div class="flex items-center gap-1.5">
                <span class="text-slate-400">担当班未割当</span>
                @if($unassignedGroupsCount > 0)
                    <a href="{{ route('tasks.index', array_merge($currentQueryBase, ['lane' => 'unassigned', 'view' => $viewMode])) }}"
                       class="inline-flex items-center gap-1 rounded-full border border-amber-300 bg-amber-50 px-2 py-0.5 text-[11px] font-bold text-amber-800 hover:bg-amber-100 transition">
                        <span>⚠️</span>
                        <span class="font-mono">{{ $unassignedGroupsCount }}グループ</span>
                    </a>
                @else
                    <span class="font-bold font-mono text-emerald-700">0件</span>
                @endif
            </div>
            <span class="text-slate-300">|</span>
            <div class="flex items-center gap-1.5">
                <span class="text-slate-400">表示中タスク</span>
                <span id="tasks-total-count" class="font-bold font-mono text-indigo-700">{{ $totalTasksCount }}件</span>
            </div>
            <div class="ml-auto flex items-center gap-2 text-[11px] text-slate-500">
                <span>表示期間:</span>
                <strong class="font-mono text-slate-700">
                    @if($filter->dateFrom && $filter->dateTo)
                        @if($filter->dateFrom->toDateString() === $filter->dateTo->toDateString())
                            {{ $filter->dateFrom->format('Y/m/d') }}
                        @else
                            {{ $filter->dateFrom->format('Y/m/d') }} 〜 {{ $filter->dateTo->format('Y/m/d') }}
                        @endif
                    @elseif($filter->dateFrom)
                        {{ $filter->dateFrom->format('Y/m/d') }} 以降
                    @elseif($filter->dateTo)
                        {{ $filter->dateTo->format('Y/m/d') }} 以前
                    @else
                        全期間
                    @endif
                </strong>
            </div>
        </div>

        {{-- 日付クイック切替＆詳細フィルタバー --}}
        <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 shadow-2xs space-y-2.5">
            {{-- 1段目: クイック日付チップ ＋ 表示モード切替 --}}
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="日付クイック絞り込み">
                    <span class="text-[11px] font-bold text-slate-500 mr-1">📅 期間:</span>
                    @foreach($quickDates as $chip)
                        @php
                            $chipQuery = array_filter([
                                'date_from' => $chip['date_from'],
                                'date_to' => $chip['date_to'],
                                'scope' => $chip['scope'],
                                'task_group_id' => $filter->taskGroupId,
                                'lane' => $filter->laneFilter !== 'all' ? $filter->laneFilter : null,
                                'search' => $filter->keyword,
                                'view' => $viewMode,
                            ], fn ($v) => $v !== null && $v !== '');
                        @endphp
                        <a href="{{ route('tasks.index', $chipQuery) }}"
                           class="rounded-full px-2.5 py-1 text-[11px] font-bold border transition whitespace-nowrap {{ $chip['is_active'] ? 'bg-indigo-600 text-white border-indigo-600 shadow-2xs' : 'bg-white text-slate-700 border-slate-300 hover:bg-indigo-50 hover:border-indigo-300 hover:text-indigo-700' }}">
                            {{ $chip['label'] }}
                        </a>
                    @endforeach
                </div>

                <div class="inline-flex items-center rounded-lg border border-slate-300 bg-white p-0.5 text-xs shrink-0" role="group" aria-label="表示モード切替">
                    <a href="{{ route('tasks.index', array_merge($currentQueryBase, ['view' => 'grouped'])) }}"
                       class="px-2.5 py-1 rounded-md font-bold transition {{ $viewMode === 'grouped' ? 'bg-indigo-600 text-white shadow-2xs' : 'text-slate-600 hover:text-slate-900' }}">
                        📂 グループ別
                    </a>
                    <a href="{{ route('tasks.index', array_merge($currentQueryBase, ['view' => 'timeline'])) }}"
                       class="px-2.5 py-1 rounded-md font-bold transition {{ $viewMode === 'timeline' ? 'bg-indigo-600 text-white shadow-2xs' : 'text-slate-600 hover:text-slate-900' }}">
                        ⏱️ 時系列一覧
                    </a>
                </div>
            </div>

            {{-- 2段目: 日付範囲・グループ・担当班割当・キーワード検索フォーム --}}
            <form method="GET" action="{{ route('tasks.index') }}" class="grid grid-cols-1 md:grid-cols-12 gap-2 items-center">
                <input type="hidden" name="view" value="{{ $viewMode }}">

                <div class="md:col-span-3 flex items-center gap-1">
                    <input type="date"
                           name="date_from"
                           value="{{ $filter->dateFrom?->toDateString() ?? '' }}"
                           aria-label="開始日"
                           class="w-full rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-xs text-slate-800 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-300">
                    <span class="text-slate-400 text-xs shrink-0">〜</span>
                    <input type="date"
                           name="date_to"
                           value="{{ $filter->dateTo?->toDateString() ?? '' }}"
                           aria-label="終了日"
                           class="w-full rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-xs text-slate-800 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-300">
                </div>

                <div class="md:col-span-2">
                    <select name="task_group_id"
                            aria-label="タスクグループで絞り込み"
                            class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-800 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-300">
                        <option value="">すべてのグループ</option>
                        @foreach($allGroups as $grp)
                            <option value="{{ $grp->id }}" @selected($filter->taskGroupId === $grp->id)>
                                {{ $grp->presenter()->iconLabel() }} {{ $grp->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-2">
                    <select name="lane"
                            aria-label="担当班割当で絞り込み"
                            class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-800 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-300">
                        <option value="all" @selected($filter->laneFilter === 'all')>すべての担当班</option>
                        <option value="unassigned" @selected($filter->laneFilter === 'unassigned')>⚠️ 担当班未割当のみ</option>
                        @foreach($activeLanes as $lane)
                            <option value="{{ $lane->id }}" @selected($filter->laneFilter === (string) $lane->id)>
                                {{ $lane->presenter()->iconLabel() }} {{ $lane->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-3 relative">
                    <span class="pointer-events-none absolute inset-y-0 left-2.5 flex items-center text-slate-400 text-xs">🔍</span>
                    <input type="text"
                           id="task-filter-search"
                           name="search"
                           value="{{ $filter->keyword ?? '' }}"
                           placeholder="タスク名・グループ・担当班・場所..."
                           class="w-full rounded-lg border border-slate-300 bg-white pl-7 pr-2.5 py-1.5 text-xs text-slate-900 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-300">
                </div>

                <div class="md:col-span-2 flex items-center gap-1.5">
                    <button type="submit"
                            class="flex-1 rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-indigo-700 transition cursor-pointer">
                        絞り込み
                    </button>
                    <a href="{{ route('tasks.index', ['scope' => 'all', 'view' => $viewMode]) }}"
                       class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-bold text-slate-600 hover:bg-slate-100 transition whitespace-nowrap">
                        解除
                    </a>
                </div>
            </form>
        </div>

        {{-- メインコンテンツ --}}
        @if($allGroups->isEmpty())
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center space-y-3">
                <div class="text-3xl">📂</div>
                <p class="text-sm font-bold text-slate-700">まだタスクグループが登録されていません</p>
                <p class="text-xs text-slate-500">
                    まず「ちょうちん」「カラーコーン」「設営準備」などのタスクグループを作成してください。<br>
                    担当班が未定のままでも作成でき、後から担当班を割り当てられます。
                </p>
                @can('create', \App\Models\TaskGroup::class)
                    <button type="button"
                            class="js-open-group-create inline-flex items-center gap-1.5 rounded-lg bg-indigo-600 px-4 py-2 text-xs font-bold text-white hover:bg-indigo-700 transition cursor-pointer">
                        <span>📂</span>
                        <span>最初のグループを作成</span>
                    </button>
                @endcan
            </div>
        @elseif($viewMode === 'grouped')
            {{-- グループ別表示 --}}
            <div id="task-groups-container" class="space-y-4">
                @forelse($visibleGroups as $group)
                    @php
                        $groupTasks = $tasksByGroup->get($group->id, collect());
                        $groupPayload = $group->presenter()->toModalPayload(
                            tasksCount: (int) ($group->tasks_count ?? $groupTasks->count()),
                            routineTasksCount: (int) ($dbRoutineCounts[$group->id] ?? 0),
                        );
                        $groupPresenter = $group->presenter();
                    @endphp
                    <section id="task-group-{{ $group->id }}"
                             class="js-task-group-card rounded-xl border {{ $group->isUnassigned() ? 'border-amber-300' : 'border-slate-200' }} bg-white shadow-xs overflow-hidden"
                             data-group-id="{{ $group->id }}"
                             data-group-payload='@json($groupPayload, JSON_UNESCAPED_UNICODE)'>

                        {{-- グループヘッダー --}}
                        <div class="flex flex-wrap items-center justify-between gap-2.5 border-b border-slate-100 {{ $group->isUnassigned() ? 'bg-amber-50/40' : 'bg-slate-50/80' }} px-4 py-3">
                            <div class="flex flex-wrap items-center gap-2 min-w-0">
                                <span class="text-base shrink-0">{{ $groupPresenter->iconLabel() }}</span>
                                <h2 class="text-sm font-bold text-slate-900 truncate">{{ $group->name }}</h2>

                                {{-- 担当班バッジ（クリックで後付け割当モーダルを開く） --}}
                                @can('update', $group)
                                    <button type="button"
                                            class="js-open-assign-lane inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-[11px] font-bold transition cursor-pointer hover:opacity-85 {{ $groupPresenter->laneBadgeClasses() }}"
                                            title="クリックして担当班を割り当て・変更・解除">
                                        @if($group->isUnassigned())
                                            <span>⚠️</span>
                                            <span>担当班未設定（割当）</span>
                                        @else
                                            <span>{{ $groupPresenter->laneIconLabel() }}</span>
                                            <span>{{ $group->lane?->name }}</span>
                                            <span class="opacity-70 text-[10px]">✎</span>
                                        @endif
                                    </button>
                                @else
                                    <span class="inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-[11px] font-bold {{ $groupPresenter->laneBadgeClasses() }}">
                                        <span>{{ $groupPresenter->laneIconLabel() }}</span>
                                        <span>{{ $group->isUnassigned() ? '担当班未設定' : $group->lane?->name }}</span>
                                    </span>
                                @endcan

                                <span class="rounded-full bg-slate-100 border border-slate-200 px-2 py-0.5 text-[10px] font-mono font-bold text-slate-600">
                                    {{ $groupTasks->count() }}件
                                </span>
                                @if(! $group->is_active)
                                    <span class="rounded-full bg-slate-200 px-2 py-0.5 text-[10px] font-bold text-slate-600">無効</span>
                                @endif
                            </div>

                            <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                                @can('create', \App\Models\Task::class)
                                    <button type="button"
                                            class="js-open-task-create-for-group inline-flex items-center gap-1 rounded-lg border border-indigo-200 bg-indigo-50 px-2.5 py-1 text-[11px] font-bold text-indigo-700 hover:bg-indigo-100 transition cursor-pointer"
                                            data-group-id="{{ $group->id }}">
                                        <span>➕</span>
                                        <span>タスク追加</span>
                                    </button>
                                @endcan
                                @can('update', $group)
                                    <button type="button"
                                            class="js-open-group-edit inline-flex items-center gap-1 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200 px-2.5 py-1 text-[11px] font-bold transition cursor-pointer">
                                        <span>✏️</span>
                                        <span>編集</span>
                                    </button>
                                @endcan
                                @can('delete', $group)
                                    <button type="button"
                                            class="js-open-group-delete inline-flex items-center gap-1 rounded-lg bg-red-50 hover:bg-red-100 text-red-600 border border-red-200 px-2.5 py-1 text-[11px] font-bold transition cursor-pointer">
                                        <span>🗑️</span>
                                        <span>削除</span>
                                    </button>
                                @endcan
                            </div>
                        </div>

                        @if($group->description)
                            <div class="border-b border-slate-100 bg-white px-4 py-1.5 text-[11px] text-slate-500">
                                {{ $group->description }}
                            </div>
                        @endif

                        {{-- グループ内タスクテーブル（3列: 日時 / タスク名・場所・作業内容 / 操作） --}}
                        @if($groupTasks->isEmpty())
                            <div class="px-4 py-6 text-center text-xs text-slate-400">
                                表示期間内にこのグループのタスクはありません。
                            </div>
                        @else
                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-slate-100 text-xs">
                                    <thead class="bg-slate-50/50 text-[11px] font-semibold text-slate-500">
                                        <tr>
                                            <th scope="col" class="px-4 py-2 text-left w-52">日時</th>
                                            <th scope="col" class="px-4 py-2 text-left">タスク名・場所・作業内容</th>
                                            <th scope="col" class="px-4 py-2 text-right w-40">操作</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 bg-white">
                                        @foreach($groupTasks as $task)
                                            @php
                                                $presenter = $task->presenter();
                                                $payload = $presenter->toModalPayload();
                                            @endphp
                                            <tr id="task-{{ $task->id }}"
                                                class="js-task-row transition hover:bg-slate-50/80 {{ $task->is_critical ? 'bg-rose-50/30' : '' }}"
                                                data-task-id="{{ $task->id }}"
                                                data-group-id="{{ $task->task_group_id }}"
                                                data-start-at="{{ $task->start_at?->format('Y-m-d\TH:i') ?? '' }}"
                                                data-task-payload='@json($payload, JSON_UNESCAPED_UNICODE)'>
                                                <td class="px-4 py-2.5 align-top whitespace-nowrap">
                                                    <div class="font-mono font-bold text-slate-800">
                                                        {{ $presenter->dateTimeRange() }}
                                                    </div>
                                                    <div class="mt-1 flex flex-wrap items-center gap-1">
                                                        @if($task->isMultiDay())
                                                            <span class="inline-flex items-center rounded bg-purple-50 px-1.5 py-0.5 text-[10px] font-bold text-purple-700 border border-purple-200">
                                                                日跨ぎ
                                                            </span>
                                                        @endif
                                                        @if($task->isRoutine())
                                                            <span class="inline-flex items-center rounded bg-sky-50 px-1.5 py-0.5 text-[10px] font-semibold text-sky-700 border border-sky-200">
                                                                🔄 定常
                                                            </span>
                                                        @endif
                                                        @if($task->is_critical)
                                                            <span class="inline-flex items-center rounded bg-rose-100 px-1.5 py-0.5 text-[10px] font-bold text-rose-700 border border-rose-200">
                                                                🚨 最優先
                                                            </span>
                                                        @endif
                                                    </div>
                                                </td>
                                                <td class="px-4 py-2.5 align-top">
                                                    <button type="button"
                                                            class="js-open-task-detail text-left text-xs font-bold text-slate-800 hover:text-indigo-600 hover:underline transition cursor-pointer">
                                                        {{ $task->title }}
                                                    </button>
                                                    @if($task->location)
                                                        <div class="mt-0.5 text-[11px] text-slate-600">
                                                            📍 {{ $task->location }}
                                                        </div>
                                                    @endif
                                                    @if($task->content)
                                                        <p class="mt-0.5 line-clamp-2 text-[11px] text-slate-500">
                                                            {{ $task->content }}
                                                        </p>
                                                    @endif
                                                </td>
                                                <td class="px-4 py-2.5 align-top text-right whitespace-nowrap">
                                                    <div class="inline-flex items-center justify-end gap-1.5">
                                                        @can('update', $task)
                                                            <button type="button"
                                                                    class="js-open-task-edit inline-flex items-center space-x-1 px-2.5 py-1 bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200 rounded-lg text-xs font-bold transition cursor-pointer">
                                                                <span>✏️</span>
                                                                <span>編集</span>
                                                            </button>
                                                        @endcan
                                                        @can('delete', $task)
                                                            <form method="POST"
                                                                  action="{{ route('tasks.destroy', $task) }}"
                                                                  class="js-task-delete-form inline"
                                                                  data-task-title="{{ $task->title }}">
                                                                @csrf
                                                                @method('DELETE')
                                                                <button type="submit"
                                                                        class="inline-flex items-center space-x-1 px-2.5 py-1 bg-red-50 hover:bg-red-100 text-red-600 border border-red-200 rounded-lg text-xs font-bold transition cursor-pointer">
                                                                    <span>🗑️</span>
                                                                    <span>削除</span>
                                                                </button>
                                                            </form>
                                                        @endcan
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </section>
                @empty
                    <div class="rounded-xl border border-dashed border-slate-300 bg-white px-6 py-10 text-center text-xs text-slate-500">
                        絞り込み条件に一致するタスクグループはありません。
                    </div>
                @endforelse
            </div>
        @else
            {{-- 時系列一覧表示（4列: 日時 / グループ・担当班 / タスク名・場所・作業内容 / 操作） --}}
            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs">
                <div class="overflow-x-auto">
                    <table id="tasks-timeline-table" class="min-w-full divide-y divide-slate-200 text-xs">
                        <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold">
                            <tr>
                                <th scope="col" class="px-4 py-2.5 text-left w-52">日時</th>
                                <th scope="col" class="px-4 py-2.5 text-left w-56">グループ・担当班</th>
                                <th scope="col" class="px-4 py-2.5 text-left">タスク名・場所・作業内容</th>
                                <th scope="col" class="px-4 py-2.5 text-right w-40">操作</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse($tasks as $task)
                                @php
                                    $group = $task->taskGroup;
                                    $presenter = $task->presenter();
                                    $payload = $presenter->toModalPayload();
                                @endphp
                                <tr id="task-{{ $task->id }}"
                                    class="js-task-row transition hover:bg-slate-50/80 {{ $task->is_critical ? 'bg-rose-50/30' : '' }}"
                                    data-task-id="{{ $task->id }}"
                                    data-group-id="{{ $task->task_group_id }}"
                                    data-start-at="{{ $task->start_at?->format('Y-m-d\TH:i') ?? '' }}"
                                    data-task-payload='@json($payload, JSON_UNESCAPED_UNICODE)'>
                                    <td class="px-4 py-2.5 align-top whitespace-nowrap">
                                        <div class="font-mono font-bold text-slate-800">
                                            {{ $presenter->dateTimeRange() }}
                                        </div>
                                        <div class="mt-1 flex flex-wrap items-center gap-1">
                                            @if($task->isMultiDay())
                                                <span class="inline-flex items-center rounded bg-purple-50 px-1.5 py-0.5 text-[10px] font-bold text-purple-700 border border-purple-200">
                                                    日跨ぎ
                                                </span>
                                            @endif
                                            @if($task->isRoutine())
                                                <span class="inline-flex items-center rounded bg-sky-50 px-1.5 py-0.5 text-[10px] font-semibold text-sky-700 border border-sky-200">
                                                    🔄 定常
                                                </span>
                                            @endif
                                            @if($task->is_critical)
                                                <span class="inline-flex items-center rounded bg-rose-100 px-1.5 py-0.5 text-[10px] font-bold text-rose-700 border border-rose-200">
                                                    🚨 最優先
                                                </span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-4 py-2.5 align-top space-y-1">
                                        <div class="font-bold text-slate-800 flex items-center gap-1">
                                            <span>{{ $presenter->groupIconLabel() }}</span>
                                            <span class="truncate">{{ $presenter->groupNameLabel() }}</span>
                                        </div>
                                        <div>
                                            <span class="inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-[10px] font-bold {{ $presenter->laneBadgeClass() }}">
                                                <span>{{ $presenter->laneIconLabel() }}</span>
                                                <span>{{ $presenter->laneNameLabel() }}</span>
                                            </span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-2.5 align-top">
                                        <button type="button"
                                                class="js-open-task-detail text-left text-xs font-bold text-slate-800 hover:text-indigo-600 hover:underline transition cursor-pointer">
                                            {{ $task->title }}
                                        </button>
                                        @if($task->location)
                                            <div class="mt-0.5 text-[11px] text-slate-600">
                                                📍 {{ $task->location }}
                                            </div>
                                        @endif
                                        @if($task->content)
                                            <p class="mt-0.5 line-clamp-2 text-[11px] text-slate-500">
                                                {{ $task->content }}
                                            </p>
                                        @endif
                                    </td>
                                    <td class="px-4 py-2.5 align-top text-right whitespace-nowrap">
                                        <div class="inline-flex items-center justify-end gap-1.5">
                                            @can('update', $task)
                                                <button type="button"
                                                        class="js-open-task-edit inline-flex items-center space-x-1 px-2.5 py-1 bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200 rounded-lg text-xs font-bold transition cursor-pointer">
                                                    <span>✏️</span>
                                                    <span>編集</span>
                                                </button>
                                            @endcan
                                            @can('delete', $task)
                                                <form method="POST"
                                                      action="{{ route('tasks.destroy', $task) }}"
                                                      class="js-task-delete-form inline"
                                                      data-task-title="{{ $task->title }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit"
                                                            class="inline-flex items-center space-x-1 px-2.5 py-1 bg-red-50 hover:bg-red-100 text-red-600 border border-red-200 rounded-lg text-xs font-bold transition cursor-pointer">
                                                        <span>🗑️</span>
                                                        <span>削除</span>
                                                    </button>
                                                </form>
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-6 py-12 text-center text-xs text-slate-500">
                                        表示条件に一致するタスクが見つかりませんでした。
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>

    {{-- モーダル群 --}}
    <x-tasks.detail-modal />
    @can('create', \App\Models\TaskGroup::class)
        <x-tasks.group-form-modal :active-lanes="$activeLanes"
                                  :color-options="$colorOptions"
                                  :color-palette-map="$colorPaletteMap"
                                  :emoji-presets="$emojiPresets" />
    @endcan
    @can('update', \App\Models\TaskGroup::class)
        <x-tasks.assign-lane-modal :active-lanes="$activeLanes" />
    @endcan
    @can('delete', \App\Models\TaskGroup::class)
        <x-tasks.group-delete-modal :all-groups="$allGroups" />
    @endcan
    @can('create', \App\Models\Task::class)
        <x-tasks.form-modal :all-groups="$allGroups"
                            :suggested-start-by-group="$suggestedStartByGroup"
                            :default-task-date="$defaultTaskDate" />
        <x-tasks.common-create-modal :all-groups="$allGroups"
                                     :default-task-date="$defaultTaskDate" />
    @endcan

    @vite(['resources/js/tasks.js'])
</x-layouts.app>
