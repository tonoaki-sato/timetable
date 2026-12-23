@php
    $overlapSeed = $tasks->map(fn ($t) => [
        'id' => (int) $t->id,
        'task_group_id' => (int) $t->task_group_id,
        'section_id' => $t->taskGroup?->section_id !== null ? (int) $t->taskGroup->section_id : null,
        'title' => (string) $t->title,
        'start_at' => $t->start_at?->format('Y-m-d\TH:i') ?? '',
        'end_at' => $t->end_at?->format('Y-m-d\TH:i') ?? '',
        'date_time_range' => $t->presenter()->dateTimeRange(),
    ])->values()->all();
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
            description="担当班ごとに日時ベースでタスクと目安人数を管理し、未割当グループは後から班へ割り当てできます。">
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
                <span class="text-slate-400">担当班</span>
                <span class="font-bold font-mono text-slate-900">{{ $totalSectionsWithGroupsCount }}班</span>
            </div>
            <span class="text-slate-300">|</span>
            <div class="flex items-center gap-1.5">
                <span class="text-slate-400">全タスクグループ</span>
                <span class="font-bold font-mono text-slate-900">{{ $totalGroupsCount }}件</span>
            </div>
            <span class="text-slate-300">|</span>
            <div class="flex items-center gap-1.5">
                <span class="text-slate-400">担当班未割当</span>
                @if($unassignedGroupsCount > 0)
                    <a href="{{ route('tasks.index', ['sections' => 'unassigned']) }}"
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

        {{-- 自動反映・班別トグルフィルターバー（ui-list-and-nav-standards 準拠） --}}
        <div class="bg-slate-50 border border-slate-200 rounded-xl p-3 shadow-2xs">
            <form id="task-filter-form" method="GET" action="{{ route('tasks.index') }}" class="space-y-2.5">
                <input type="hidden" name="sections" id="task-filter-sections" value="{{ $filter->sectionsQueryValue() }}">

                {{-- 1段目: 担当班 複数選択トグルチップ --}}
                @if($sectionFilterOptions !== [])
                    <div id="section-filter-bar" class="space-y-2 border-b border-slate-200/80 pb-2.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-xs font-bold text-slate-700 flex items-center gap-1">
                                    <span>🏷️</span>
                                    <span>担当班:</span>
                                </span>
                                <div class="inline-flex rounded border border-slate-300 bg-white p-0.5 shrink-0">
                                    <button type="button"
                                            data-action="select-all-sections"
                                            title="すべての担当班を表示"
                                            class="px-2 py-0.5 text-slate-600 hover:text-indigo-600 hover:bg-slate-100 rounded text-[11px] font-bold transition cursor-pointer">
                                        全選択
                                    </button>
                                    <button type="button"
                                            data-action="deselect-all-sections"
                                            title="すべての担当班を非表示"
                                            class="px-2 py-0.5 text-slate-600 hover:text-indigo-600 hover:bg-slate-100 rounded text-[11px] font-bold transition cursor-pointer">
                                        全解除
                                    </button>
                                </div>
                            </div>
                            <span id="section-filter-count-indicator" class="text-[11px] font-mono text-slate-500 shrink-0">
                                {{ $selectedSectionOptionsCount }} / {{ $totalSectionOptionsCount }} 区分表示中
                            </span>
                        </div>

                        <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="担当班で絞り込み">
                            @foreach($sectionFilterOptions as $opt)
                                @php
                                    if ($opt->isSelected) {
                                        $chipClasses = $opt->isUnassigned
                                            ? 'bg-amber-50 text-amber-900 border-amber-400 shadow-2xs hover:bg-amber-100/70'
                                            : 'bg-white text-slate-800 border-indigo-400 shadow-2xs hover:bg-indigo-50/50';
                                    } else {
                                        $chipClasses = 'opacity-45 bg-slate-100 text-slate-500 border-slate-300 hover:opacity-75';
                                    }
                                @endphp
                                <button type="button"
                                        data-section-token="{{ $opt->token }}"
                                        aria-pressed="{{ $opt->isSelected ? 'true' : 'false' }}"
                                        class="js-section-toggle-btn inline-flex items-center gap-1 px-2 py-1 rounded-lg text-[11px] font-bold border transition whitespace-nowrap shrink-0 cursor-pointer {{ $chipClasses }}">
                                    <span class="text-[10px] font-bold {{ $opt->isSelected ? ($opt->isUnassigned ? 'text-amber-600' : 'text-emerald-600') : 'text-slate-400' }}" aria-hidden="true">{{ $opt->isSelected ? '✔' : '✕' }}</span>
                                    <span>{{ $opt->icon }} {{ $opt->name }}</span>
                                    <span class="font-mono text-[10px] {{ $opt->isSelected ? 'text-slate-500' : 'text-slate-400' }}">({{ $opt->taskCount }})</span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- 2段目: 日付範囲・タスクグループ・キーワード検索（変更・入力で自動反映） --}}
                <div class="grid grid-cols-1 md:grid-cols-12 gap-2 items-center">
                    <div class="md:col-span-4 flex items-center gap-1">
                        <input type="date"
                               id="task-filter-date-from"
                               name="date_from"
                               value="{{ $filter->dateFrom?->toDateString() ?? '' }}"
                               aria-label="開始日"
                               class="w-full rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-xs text-slate-800 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-300">
                        <span class="text-slate-400 text-xs shrink-0">〜</span>
                        <input type="date"
                               id="task-filter-date-to"
                               name="date_to"
                               value="{{ $filter->dateTo?->toDateString() ?? '' }}"
                               aria-label="終了日"
                               class="w-full rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-xs text-slate-800 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-300">
                    </div>

                    <div class="md:col-span-3">
                        <select id="task-filter-group-id"
                                name="task_group_id"
                                aria-label="タスクグループで絞り込み"
                                class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-800 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-300">
                            <option value="">すべてのグループ</option>
                            @foreach($groupsBySectionForSelect as $optGroup)
                                <optgroup label="{{ $optGroup['label'] }}">
                                    @foreach($optGroup['groups'] as $grp)
                                        <option value="{{ $grp->id }}" @selected($filter->taskGroupId === $grp->id)>
                                            {{ $grp->presenter()->iconLabel() }} {{ $grp->name }}
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </div>

                    <div class="md:col-span-4 relative">
                        <label for="task-filter-search" class="sr-only">フリーワード検索</label>
                        <span class="pointer-events-none absolute inset-y-0 left-2.5 flex items-center text-slate-400 text-xs">🔍</span>
                        <input type="search"
                               id="task-filter-search"
                               name="search"
                               value="{{ $filter->keyword ?? '' }}"
                               placeholder="タスク名・グループ・担当班・場所..."
                               class="w-full rounded-lg border border-slate-300 bg-white pl-7 pr-2.5 py-1.5 text-xs text-slate-900 placeholder-slate-400 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-300">
                    </div>

                    <div class="md:col-span-1 flex items-center justify-end">
                        <a href="{{ route('tasks.index') }}"
                           class="w-full md:w-auto text-center rounded-lg border px-2.5 py-1.5 text-xs font-bold transition whitespace-nowrap {{ $filter->hasActiveFilters() ? 'border-indigo-300 bg-indigo-50 text-indigo-700 hover:bg-indigo-100' : 'border-slate-300 bg-white text-slate-500 hover:bg-slate-100' }}">
                            条件クリア
                        </a>
                    </div>
                </div>
            </form>
        </div>

        {{-- メインコンテンツ: 担当班別セクション一覧 --}}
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
        @elseif($filter->isNoSectionsSelected())
            <div id="task-section-groups-container" class="rounded-xl border border-dashed border-slate-300 bg-white px-6 py-10 text-center space-y-3">
                <div class="text-2xl">🏷️</div>
                <p class="text-sm font-bold text-slate-700">表示する担当班が選択されていません</p>
                <p class="text-xs text-slate-500">
                    上の担当班チップから表示したい班を選択するか、「全選択」をクリックしてください。
                </p>
                <a href="{{ route('tasks.index') }}"
                   class="inline-flex items-center gap-1 rounded-lg border border-indigo-300 bg-indigo-50 px-3.5 py-1.5 text-xs font-bold text-indigo-700 hover:bg-indigo-100 transition">
                    全担当班を表示
                </a>
            </div>
        @else
            <div id="task-section-groups-container" class="space-y-4">
                @forelse($sectionGroups as $section)
                    @php
                        $accentBorder = \App\Presenters\SectionPresenter::groupAccentBorderFor($section->color);
                    @endphp

                    @if($section->isSingleSameNameGroup)
                        @php
                            $group = $section->groups->first();
                            $groupTasks = $tasksByGroup->get($group->id, collect());
                            $groupPayload = $group->presenter()->toModalPayload(
                                tasksCount: (int) ($group->tasks_count ?? $groupTasks->count()),
                                routineTasksCount: (int) ($dbRoutineCounts[$group->id] ?? 0),
                            );
                        @endphp
                        {{-- 班名と同名の単一グループ: 二重見出しを省いた統合カード --}}
                        <section id="section-group-{{ $section->token }}"
                                 class="js-task-group-card rounded-xl border border-slate-200 border-l-4 {{ $accentBorder }} bg-white shadow-xs overflow-hidden"
                                 data-section-token="{{ $section->token }}"
                                 data-group-id="{{ $group->id }}"
                                 data-group-payload='@json($groupPayload, JSON_UNESCAPED_UNICODE)'>
                            <div id="task-group-{{ $group->id }}"
                                 class="flex flex-wrap items-center justify-between gap-2.5 border-b border-slate-100 bg-slate-50/80 px-4 py-3">
                                <div class="flex flex-wrap items-center gap-2 min-w-0">
                                    <span class="text-base shrink-0">{{ $section->icon }}</span>
                                    <h2 class="text-sm font-bold text-slate-900 truncate">{{ $section->title }}</h2>
                                    <span class="inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-[10px] font-bold {{ $section->sectionTypeBadgeClasses }}">
                                        <span>{{ $section->sectionTypeIcon }}</span>
                                        <span>{{ $section->sectionTypeShortLabel }}</span>
                                    </span>
                                    <span class="rounded-full bg-slate-100 border border-slate-200 px-2 py-0.5 text-[10px] font-mono font-bold text-slate-600">
                                        {{ $groupTasks->count() }}件
                                    </span>
                                    @if(! $group->is_active)
                                        <span class="rounded-full bg-slate-200 px-2 py-0.5 text-[10px] font-bold text-slate-600">無効</span>
                                    @endif
                                </div>

                                <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                                    @can('update', $group)
                                        <button type="button"
                                                class="js-open-assign-section inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-[11px] font-bold text-slate-700 hover:border-indigo-300 hover:bg-indigo-50 hover:text-indigo-700 transition cursor-pointer"
                                                title="クリックして担当班を変更・解除">
                                            <span>🏷️</span>
                                            <span>班変更</span>
                                        </button>
                                    @endcan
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

                            <x-tasks.task-table :tasks="$groupTasks" empty-message="表示条件に一致するタスクはありません。" />
                        </section>
                    @else
                        {{-- 複数グループ・別名グループ・担当班未設定: 班セクション配下にグループサブカードをネスト表示 --}}
                        <section id="section-group-{{ $section->token }}"
                                 class="rounded-xl border {{ $section->isUnassigned ? 'border-amber-300' : 'border-slate-200' }} border-l-4 {{ $accentBorder }} bg-white shadow-xs overflow-hidden"
                                 data-section-token="{{ $section->token }}">
                            <div class="border-b border-slate-200/80 {{ $section->isUnassigned ? 'bg-amber-50/70' : 'bg-slate-50/90' }} px-4 py-2.5">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex flex-wrap items-center gap-2 min-w-0">
                                        <span class="text-base shrink-0">{{ $section->icon }}</span>
                                        <h2 class="text-sm font-bold {{ $section->isUnassigned ? 'text-amber-900' : 'text-slate-900' }} truncate">{{ $section->title }}</h2>
                                        @if(! $section->isUnassigned)
                                            <span class="inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-[10px] font-bold {{ $section->sectionTypeBadgeClasses }}">
                                                <span>{{ $section->sectionTypeIcon }}</span>
                                                <span>{{ $section->sectionTypeShortLabel }}</span>
                                            </span>
                                        @endif
                                        <span class="rounded-full bg-white border border-slate-200 px-2 py-0.5 text-[10px] font-mono font-bold text-slate-600">
                                            {{ $section->groups->count() }}グループ
                                        </span>
                                        <span class="rounded-full bg-white border border-slate-200 px-2 py-0.5 text-[10px] font-mono font-bold text-indigo-700">
                                            {{ $section->taskCount }}件
                                        </span>
                                    </div>
                                </div>
                                @if($section->description)
                                    <p class="mt-1 text-[11px] {{ $section->isUnassigned ? 'text-amber-800/90' : 'text-slate-500' }}">
                                        {{ $section->description }}
                                    </p>
                                @endif
                            </div>

                            <div class="p-3 bg-slate-50/40 space-y-3">
                                @foreach($section->groups as $group)
                                    @php
                                        $groupTasks = $tasksByGroup->get($group->id, collect());
                                        $groupPayload = $group->presenter()->toModalPayload(
                                            tasksCount: (int) ($group->tasks_count ?? $groupTasks->count()),
                                            routineTasksCount: (int) ($dbRoutineCounts[$group->id] ?? 0),
                                        );
                                        $groupPresenter = $group->presenter();
                                    @endphp
                                    <div id="task-group-{{ $group->id }}"
                                         class="js-task-group-card rounded-xl border {{ $group->isUnassigned() ? 'border-amber-200' : 'border-slate-200' }} bg-white shadow-2xs overflow-hidden"
                                         data-group-id="{{ $group->id }}"
                                         data-group-payload='@json($groupPayload, JSON_UNESCAPED_UNICODE)'>
                                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 {{ $group->isUnassigned() ? 'bg-amber-50/30' : 'bg-slate-50/60' }} px-4 py-2.5">
                                            <div class="flex flex-wrap items-center gap-2 min-w-0">
                                                <span class="text-sm shrink-0">{{ $groupPresenter->iconLabel() }}</span>
                                                <h3 class="text-xs font-bold text-slate-900 truncate">{{ $group->name }}</h3>

                                                @can('update', $group)
                                                    <button type="button"
                                                            class="js-open-assign-section inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-[10px] font-bold transition cursor-pointer hover:opacity-85 {{ $groupPresenter->sectionBadgeClasses() }}"
                                                            title="クリックして担当班を割り当て・変更・解除">
                                                        @if($group->isUnassigned())
                                                            <span>⚠️</span>
                                                            <span>担当班未設定（割当）</span>
                                                        @else
                                                            <span>🏷️</span>
                                                            <span>班変更</span>
                                                        @endif
                                                    </button>
                                                @else
                                                    @if($group->isUnassigned())
                                                        <span class="inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-[10px] font-bold {{ $groupPresenter->sectionBadgeClasses() }}">
                                                            <span>⚠️</span>
                                                            <span>担当班未設定</span>
                                                        </span>
                                                    @endif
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

                                        <x-tasks.task-table :tasks="$groupTasks" empty-message="表示条件に一致するタスクはありません。" />
                                    </div>
                                @endforeach
                            </div>
                        </section>
                    @endif
                @empty
                    <div class="rounded-xl border border-dashed border-slate-300 bg-white px-6 py-10 text-center text-xs text-slate-500">
                        絞り込み条件に一致する担当班・タスクグループはありません。
                    </div>
                @endforelse
            </div>
        @endif
    </div>

    {{-- モーダル群 --}}
    <x-tasks.detail-modal />
    @can('create', \App\Models\TaskGroup::class)
        <x-tasks.group-form-modal :active-sections="$activeSections"
                                  :color-options="$colorOptions"
                                  :color-palette-map="$colorPaletteMap"
                                  :emoji-presets="$emojiPresets" />
    @endcan
    @can('update', \App\Models\TaskGroup::class)
        <x-tasks.assign-section-modal :active-sections="$activeSections" />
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
