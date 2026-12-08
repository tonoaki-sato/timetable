@php
    $overlapSeed = $tasks->map(fn ($t) => [
        'id' => $t->id,
        'timetable_lane_id' => $t->timetable_lane_id,
        'title' => $t->title,
        'start_time' => substr((string) $t->start_time, 0, 5),
        'end_time' => substr((string) $t->end_time, 0, 5),
    ])->values()->all();
@endphp

<x-layouts.app title="タスク管理">
    <div id="timetable-tasks-workspace"
         class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-4"
         data-initial-lane-id="{{ $initialLaneId ?? '' }}"
         data-tasks-summary='@json($overlapSeed)'>

        <x-timetable-context-bar :timetable="$timetable" active="tasks" />

        {{-- フラッシュメッセージ --}}
        @if(session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800">
                {{ session('error') }}
            </div>
        @endif

        {{-- 1行ヘッダー --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-extrabold text-slate-900 tracking-tight flex items-center gap-2">
                    <span>📝</span>
                    <span>タスク管理</span>
                </h1>
                <p class="mt-0.5 text-xs text-slate-500">
                    {{ $timetable->name }}（{{ $timetable->target_date?->format('Y/m/d') ?? '-' }}）— 各班の業務予定と必要人員を定義します
                </p>
            </div>

            @can('create', \App\Models\TimetableTask::class)
            <div class="flex flex-wrap items-center gap-2">
                <button type="button"
                        id="open-common-create-modal-btn"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-indigo-200 bg-indigo-50 px-3.5 py-2 text-xs font-bold text-indigo-700 hover:bg-indigo-100 transition shadow-xs">
                    <span>🌐</span>
                    <span>共通タスク一括</span>
                </button>
                <button type="button"
                        id="open-task-create-modal-btn"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-600 px-4 py-2 text-xs font-bold text-white hover:bg-indigo-700 transition shadow-xs">
                    <span>➕</span>
                    <span>タスク追加</span>
                </button>
            </div>
            @endcan
        </div>

        {{-- 1行サマリーバー --}}
        <div class="flex flex-wrap items-center gap-x-5 gap-y-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs text-slate-600 shadow-2xs">
            <div class="flex items-center gap-1.5">
                <span class="text-slate-400">全タスク</span>
                <span class="font-bold text-slate-900">{{ $totalTasksCount }}件</span>
            </div>
            <span class="text-slate-300">|</span>
            <div class="flex items-center gap-1.5">
                <span class="inline-block h-2 w-2 rounded-full bg-indigo-500"></span>
                <span>終日班</span>
                <span class="font-bold text-slate-800">{{ $fullDayTasksCount }}件</span>
            </div>
            <div class="flex items-center gap-1.5">
                <span class="inline-block h-2 w-2 rounded-full bg-amber-500"></span>
                <span>時間割班</span>
                <span class="font-bold text-slate-800">{{ $timeSlotTasksCount }}件</span>
            </div>
            <span class="text-slate-300">|</span>
            <div class="flex items-center gap-1.5">
                <span class="text-slate-400">延べ必要人員</span>
                <span class="font-bold text-indigo-700">{{ $totalRequiredPeopleCount }}名</span>
            </div>
            <div class="ml-auto text-[11px] text-slate-500">
                ※ 担当メンバーの配置は「<a href="{{ route('timetables.assignments', $timetable) }}" class="font-bold text-indigo-600 hover:underline">班別配置・応援</a>」で管理します
            </div>
        </div>

        {{-- 2段フィルタバー --}}
        <div class="rounded-xl border border-slate-200 bg-white p-3.5 shadow-2xs space-y-2.5">
            {{-- 1段目: 検索 / 2階層担当班フィルタ / 並び替えトグル --}}
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
                <div class="relative flex-1">
                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400 text-xs">🔍</span>
                    <input type="text"
                           id="task-filter-search"
                           placeholder="タスク名・場所・担当班・作業内容で検索..."
                           class="w-full rounded-lg border border-slate-300 bg-slate-50/50 pl-8 pr-3 py-1.5 text-xs text-slate-900 focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-200">
                </div>

                <div class="sm:w-64">
                    <select id="task-filter-lane"
                            aria-label="担当班で絞り込み"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-800 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200">
                        <option value="">すべての担当班</option>
                        @foreach($timetableLanes as $tl)
                            @php
                                $isChild = $tl->hasParent();
                                $hasChildren = $tl->relationLoaded('childTimetableLanes') && $tl->childTimetableLanes->isNotEmpty();
                                $laneLabel = ($isChild ? '　└ ' : '') . ($tl->lane?->icon ? $tl->lane->icon . ' ' : '') . ($tl->lane?->name ?? '担当班');
                            @endphp
                            @if($hasChildren)
                                <option value="parent:{{ $tl->id }}" @selected($initialLaneId === $tl->id)>
                                    {{ $tl->lane?->icon ? $tl->lane->icon . ' ' : '' }}{{ $tl->lane?->name }}（子班含むすべて）
                                </option>
                                <option value="{{ $tl->id }}">
                                    　{{ $tl->lane?->icon ? $tl->lane->icon . ' ' : '' }}{{ $tl->lane?->name }}（親班のみ）
                                </option>
                            @else
                                <option value="{{ $tl->id }}" @selected($initialLaneId === $tl->id)>
                                    {{ $laneLabel }}
                                </option>
                            @endif
                        @endforeach
                    </select>
                </div>

                <button type="button"
                        id="task-sort-toggle"
                        data-sort-mode="time"
                        class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-slate-300 bg-slate-50 px-3 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-100 transition shrink-0">
                    <span id="task-sort-toggle-label">⏱️ 時間順</span>
                </button>
            </div>

            {{-- 2段目: 班種別チップ・リセット・表示件数 --}}
            <div class="flex flex-wrap items-center justify-between gap-2 pt-0.5">
                <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="班種別フィルタ">
                    <button type="button"
                            data-lane-type-chip="all"
                            class="js-lane-type-chip rounded-full px-3 py-1 text-[11px] font-bold transition bg-slate-800 text-white">
                        すべて
                    </button>
                    <button type="button"
                            data-lane-type-chip="full_day"
                            class="js-lane-type-chip rounded-full px-3 py-1 text-[11px] font-bold transition bg-slate-100 text-slate-600 hover:bg-slate-200">
                        終日班
                    </button>
                    <button type="button"
                            data-lane-type-chip="time_slot"
                            class="js-lane-type-chip rounded-full px-3 py-1 text-[11px] font-bold transition bg-slate-100 text-slate-600 hover:bg-slate-200">
                        時間割班
                    </button>

                    <button type="button"
                            id="task-filter-reset"
                            class="ml-1 hidden rounded-full border border-slate-200 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-500 hover:bg-slate-50 hover:text-slate-700">
                        ✕ 条件をクリア
                    </button>
                </div>

                <div class="text-xs text-slate-500">
                    表示中: <span id="task-filter-visible-count" class="font-bold text-slate-800">{{ $tasks->count() }}</span> / {{ $tasks->count() }}件
                </div>
            </div>
        </div>

        {{-- 単一5列テーブル --}}
        @if($timetableLanes->isEmpty())
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center">
                <p class="text-sm font-bold text-slate-700">このタイムテーブルにはまだ担当班が設定されていません</p>
                <p class="mt-1 text-xs text-slate-500">先に「タイムテーブル担当班設定」から担当班を追加してください。</p>
                <a href="{{ route('timetables.lanes.index', $timetable) }}"
                   class="mt-4 inline-flex items-center gap-1.5 rounded-lg bg-indigo-600 px-4 py-2 text-xs font-bold text-white hover:bg-indigo-700">
                    担当班を設定する
                </a>
            </div>
        @else
            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-2xs">
                <div class="overflow-x-auto">
                    <table id="timetable-tasks-table" class="min-w-full divide-y divide-slate-200">
                        <thead class="bg-slate-50">
                            <tr>
                                <th scope="col" class="px-4 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500 w-36">
                                    時間帯
                                </th>
                                <th scope="col" class="px-4 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500 w-52">
                                    担当班
                                </th>
                                <th scope="col" class="px-4 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500">
                                    タスク名・場所・作業内容
                                </th>
                                <th scope="col" class="px-4 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500 w-32">
                                    必要人員
                                </th>
                                <th scope="col" class="px-4 py-3 text-right text-[11px] font-bold uppercase tracking-wider text-slate-500 w-36">
                                    操作
                                </th>
                            </tr>
                        </thead>
                        <tbody id="timetable-tasks-tbody" class="divide-y divide-slate-100 bg-white">
                            @forelse($tasks as $task)
                                @php
                                    $tl = $task->timetableLane;
                                    $presenter = $task->presenter();
                                    $payload = $presenter->toModalPayload($tl);
                                    $searchText = mb_strtolower(implode(' ', array_filter([
                                        $task->title,
                                        $task->location,
                                        $task->content,
                                        $tl?->lane?->name,
                                        $tl?->parentTimetableLane?->lane?->name,
                                    ])));
                                @endphp
                                <tr id="task-{{ $task->id }}"
                                    class="js-task-row transition hover:bg-slate-50/90 {{ $task->is_critical ? 'bg-rose-50/30' : '' }}"
                                    data-task-id="{{ $task->id }}"
                                    data-lane-id="{{ $tl?->id ?? '' }}"
                                    data-parent-lane-id="{{ $tl?->parent_timetable_lane_id ?? '' }}"
                                    data-lane-type="{{ $tl?->lane_type ?? 'full_day' }}"
                                    data-start-time="{{ substr((string) $task->start_time, 0, 5) ?: '00:00' }}"
                                    data-lane-order="{{ $laneTreeOrderMap[$tl?->id] ?? 999 }}"
                                    data-search-text="{{ $searchText }}"
                                    data-task-payload='@json($payload, JSON_UNESCAPED_UNICODE)'>

                                    {{-- 時間帯 --}}
                                    <td class="px-4 py-3 align-top whitespace-nowrap">
                                        <div class="font-mono text-xs font-bold text-slate-800">
                                            {{ substr((string) $task->start_time, 0, 5) }} 〜 {{ substr((string) $task->end_time, 0, 5) }}
                                        </div>
                                        <div class="mt-1 flex items-center gap-1">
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

                                    {{-- 担当班 --}}
                                    <td class="px-4 py-3 align-top">
                                        @if($tl?->hasParent() && $tl->parentTimetableLane?->lane)
                                            <div class="text-[10px] font-medium text-slate-400">
                                                {{ $tl->parentTimetableLane->lane->icon }} {{ $tl->parentTimetableLane->lane->name }}
                                            </div>
                                        @endif
                                        <div class="flex items-center gap-1.5 text-xs font-bold text-slate-800">
                                            @if($tl?->lane?->icon)
                                                <span>{{ $tl->lane->icon }}</span>
                                            @endif
                                            <span class="truncate">{{ $tl?->lane?->name ?? '担当班' }}</span>
                                        </div>
                                        <div class="mt-1">
                                            <span class="inline-flex items-center rounded px-1.5 py-0.5 text-[10px] font-semibold {{ $tl?->isTimeSlot() ? 'bg-amber-50 text-amber-800 border border-amber-200' : 'bg-indigo-50 text-indigo-700 border border-indigo-200' }}">
                                                {{ $tl?->isTimeSlot() ? '時間割班' : '終日班' }}
                                            </span>
                                        </div>
                                    </td>

                                    {{-- タスク名・場所・作業内容 --}}
                                    <td class="px-4 py-3 align-top">
                                        <button type="button"
                                                class="js-open-task-detail text-left text-sm font-bold text-slate-900 hover:text-indigo-600 transition">
                                            {{ $task->title }}
                                        </button>
                                        @if($task->location)
                                            <div class="mt-1 flex items-center gap-1 text-xs text-slate-600">
                                                <span>📍</span>
                                                <span>{{ $task->location }}</span>
                                            </div>
                                        @endif
                                        @if($task->content)
                                            <p class="mt-1 line-clamp-2 text-xs text-slate-500">
                                                {{ $task->content }}
                                            </p>
                                        @endif
                                    </td>

                                    {{-- 必要人員 --}}
                                    <td class="px-4 py-3 align-top whitespace-nowrap">
                                        <span class="inline-flex items-center rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-bold text-slate-800">
                                            {{ $presenter->requiredPeopleLabel() }}
                                        </span>
                                    </td>

                                    {{-- 操作 --}}
                                    <td class="px-4 py-3 align-top text-right whitespace-nowrap">
                                        <div class="inline-flex items-center justify-end gap-1.5">
                                            @can('update', $task)
                                                <button type="button"
                                                        class="js-open-task-edit inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-50 hover:border-indigo-300 transition">
                                                    <span>✏️</span>
                                                    <span>編集</span>
                                                </button>
                                            @endcan
                                            @can('delete', $task)
                                                <form method="POST"
                                                      action="{{ route('timetable-tasks.destroy', $task) }}"
                                                      class="js-task-delete-form inline"
                                                      data-task-title="{{ $task->title }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit"
                                                            class="inline-flex items-center gap-1 rounded-lg border border-rose-200 bg-white px-2.5 py-1.5 text-xs font-bold text-rose-700 hover:bg-rose-50 transition">
                                                        <span>🗑️</span>
                                                        <span>削除</span>
                                                    </button>
                                                </form>
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr id="tasks-empty-db-row">
                                    <td colspan="5" class="px-6 py-12 text-center text-sm text-slate-500">
                                        まだタスクが登録されていません。「➕ タスク追加」または「🌐 共通タスク一括」から登録してください。
                                    </td>
                                </tr>
                            @endforelse
                            <tr id="tasks-empty-filter-row" class="hidden">
                                <td colspan="5" class="px-6 py-10 text-center text-xs text-slate-500">
                                    条件に一致するタスクが見つかりませんでした。検索条件を変更してください。
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>

    <x-timetable-tasks.form-modal :timetable="$timetable"
                                  :timetable-lanes="$timetableLanes"
                                  :suggested-start-time-by-lane="$suggestedStartTimeByLane" />
    <x-timetable-tasks.detail-modal />
    @can('create', \App\Models\TimetableTask::class)
        <x-timetable-tasks.common-create-modal :timetable="$timetable"
                                               :timetable-lanes="$timetableLanes" />
    @endcan

    @vite(['resources/js/timetable-task-modal.js'])
</x-layouts.app>
