@props([
    'operations',
    'overview',
    'workspaceContext' => null,
])

@php
    $tt = $operations->timetable;
    $edition = $workspaceContext?->edition;
    $editionTimetables = $workspaceContext?->editionTimetables ?? collect();
    $goza = $operations->gozaReceptionSummary;
    $approvedGoza = (int) ($goza['approved_count'] ?? 0);
    $checkedInGoza = (int) ($goza['checked_in_count'] ?? 0);
    $unpaidGoza = (int) ($goza['unpaid_all_count'] ?? 0);
    $totalCashGoza = (int) ($goza['total_cash_today_amount'] ?? 0);
@endphp

<div id="dashboard-realtime-root"
    data-realtime-url="{{ route('dashboard.realtime') }}"
    class="space-y-3">

    @if($editionTimetables->isNotEmpty())
        <!-- 当日モード 運行日切替バー（選択中回次内の運行日） -->
        <div id="ops-timetable-day-switcher"
            class="bg-white rounded-xl border border-emerald-200/90 shadow-2xs px-3.5 py-2 flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2 text-xs">
                <span class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-800 border border-emerald-200 font-bold">
                    🗓️ {{ $edition?->name ?? '対象運行日' }}
                </span>
                <span class="text-slate-500 font-bold text-[11px]">表示中の運行日:</span>
            </div>

            <div class="flex flex-wrap items-center gap-1.5">
                @foreach($editionTimetables as $day)
                    @php $isCurrentDay = $tt?->id === $day->id; @endphp
                    <form action="{{ route('workspace-context.update') }}" method="POST" class="inline">
                        @csrf
                        <input type="hidden" name="changed_field" value="timetable">
                        <input type="hidden" name="timetable_id" value="{{ $day->id }}">
                        <input type="hidden" name="current_url" value="{{ route('dashboard') }}">
                        <button type="submit"
                            @if($isCurrentDay) aria-current="true" @endif
                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-bold border transition cursor-pointer whitespace-nowrap {{ $isCurrentDay ? 'bg-emerald-600 text-white border-emerald-600 shadow-2xs' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-emerald-50 hover:text-emerald-800 hover:border-emerald-300' }}">
                            <span>{{ $day->isCompleted() ? '📦' : ($day->is_active ? '🟢' : '⏱️') }}</span>
                            <span>{{ $day->target_date ? $day->target_date->format('m/d') . ' ' : '' }}{{ $day->name }}</span>
                        </button>
                    </form>
                @endforeach
            </div>
        </div>
    @endif

    @if(! $tt)
        <div class="bg-white rounded-xl border border-slate-200 p-8 text-center space-y-3 shadow-2xs">
            <div class="text-3xl">⏱️</div>
            <h2 class="text-sm font-bold text-slate-900">当日モードの対象運行日が登録されていません</h2>
            <p class="text-xs text-slate-500">
                選択中の開催回次（{{ $edition?->name ?? '未設定' }}）に運行日程が登録されていません。運行日程管理から開催日を登録してください。
            </p>
            <a href="{{ route('timetables.index') }}" class="inline-flex items-center px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold transition">
                運行日程管理へ →
            </a>
        </div>
    @else
        <!-- 1. 当日リアルタイム4大KPIストリップ -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-3">
            <!-- 班別配置・本部応援状況 -->
            <a href="{{ route('assignments.index', array_filter(['festival_edition_id' => $tt->festival_edition_id, 'date' => $tt->target_date?->toDateString()])) }}" class="bg-white rounded-xl border border-slate-200/90 shadow-2xs p-3 hover:border-emerald-400 transition flex flex-col justify-between">
                <div class="flex items-center justify-between text-[11px] font-bold text-slate-500">
                    <span>👥 班別配置・本部応援</span>
                    <span class="font-mono text-indigo-700 bg-indigo-50 border border-indigo-200 px-1.5 py-0.2 rounded text-[10px]">
                        配置 <span id="ops-staff-assigned-count">{{ $operations->assignedStaffCount }}</span>名
                    </span>
                </div>
                <div class="mt-1 flex items-baseline justify-between">
                    <div class="text-lg font-black text-slate-900 font-mono">
                        <span class="text-xs font-normal text-slate-500">待機 </span><span id="ops-hq-standby-count">{{ $operations->hqStandbyCount }}</span><span class="text-xs font-normal text-slate-500">名</span>
                    </div>
                    <span class="text-[10px] font-bold text-emerald-700">班別配置 →</span>
                </div>
                <div class="mt-1 text-[10px] text-slate-500 truncate">
                    本部応援派遣中: <strong id="ops-active-dispatches-count" class="text-amber-700 font-mono">{{ $operations->activeDispatchesCount }}</strong>名
                </div>
            </a>

            <!-- 本日の予定タスク ＆ 本部応援状況 -->
            <a href="{{ route('timetable.index', ['timetable_id' => $tt->id]) }}" class="bg-white rounded-xl border border-slate-200/90 shadow-2xs p-3 hover:border-indigo-400 transition flex flex-col justify-between">
                <div class="flex items-center justify-between text-[11px] font-bold text-slate-500">
                    <span>⚡ NOW / 運行タスク</span>
                    <span class="font-mono text-indigo-700 bg-indigo-50 border border-indigo-200 px-1.5 py-0.2 rounded text-[10px]">
                        進行中 <span id="ops-now-tasks-count">{{ $operations->nowTasks->count() }}</span>件
                    </span>
                </div>
                <div class="mt-1 flex items-baseline justify-between">
                    <div class="text-lg font-black text-slate-900 font-mono">
                        {{ $operations->totalTasks }}
                        <span class="text-xs font-normal text-slate-500">件予定</span>
                    </div>
                    <span class="text-[10px] font-bold text-indigo-700">進行表 →</span>
                </div>
                <div class="mt-1 text-[10px] text-slate-500 truncate">
                    本部応援派遣中: <strong class="text-amber-700 font-mono">{{ $operations->activeDispatchesCount }}名</strong>
                </div>
            </a>

            <!-- 未対応の班長現場要請 -->
            <div class="bg-white rounded-xl border {{ $operations->pendingSectionRequestsCount > 0 ? 'border-red-300 bg-red-50/20' : 'border-slate-200/90' }} shadow-2xs p-3 flex flex-col justify-between">
                <div class="flex items-center justify-between text-[11px] font-bold text-slate-500">
                    <span>🔔 未対応 現場要請</span>
                    <span class="font-mono px-1.5 py-0.2 rounded text-[10px] border {{ $operations->pendingSectionRequestsCount > 0 ? 'bg-red-100 text-red-800 border-red-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200' }}">
                        {{ $operations->pendingSectionRequestsCount > 0 ? '要対応' : '対応完了' }}
                    </span>
                </div>
                <div class="mt-1 flex items-baseline justify-between">
                    <div class="text-lg font-black font-mono {{ $operations->pendingSectionRequestsCount > 0 ? 'text-red-700' : 'text-slate-900' }}">
                        <span id="ops-pending-requests-count" data-section-request-count="timetable">{{ $operations->pendingSectionRequestsCount }}</span>
                        <span class="text-xs font-normal text-slate-500">件</span>
                    </div>
                    <a href="{{ route('timetables.show', $tt) }}" class="text-[10px] font-bold text-indigo-700 hover:underline">運行詳細 →</a>
                </div>
                <div class="mt-1 text-[10px] text-slate-500 truncate">班長からの応援・機材要請</div>
            </div>

            <!-- ござ市 当日受付・集金・インシデント -->
            <a href="{{ route('goza.checkin.index', array_filter(['festival_edition_id' => $tt->festival_edition_id])) }}" class="bg-white rounded-xl border border-slate-200/90 shadow-2xs p-3 hover:border-orange-400 transition flex flex-col justify-between">
                <div class="flex items-center justify-between text-[11px] font-bold text-slate-500">
                    <span>🧾 ござ市 当日受付</span>
                    <span class="font-mono px-1.5 py-0.2 rounded text-[10px] border {{ $unpaidGoza > 0 ? 'bg-amber-50 text-amber-800 border-amber-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200' }}">
                        未集金 <span id="ops-goza-unpaid-count">{{ $unpaidGoza }}</span>件
                    </span>
                </div>
                <div class="mt-1 flex items-baseline justify-between">
                    <div class="text-lg font-black text-slate-900 font-mono">
                        <span id="ops-goza-checkedin-count">{{ $checkedInGoza }}</span>
                        <span class="text-xs font-normal text-slate-500">/ {{ $approvedGoza }}店</span>
                    </div>
                    <span class="text-[10px] font-bold text-orange-700">受付画面 →</span>
                </div>
                <div class="mt-1 text-[10px] text-slate-500">
                    本日現金: <span class="font-mono font-bold text-emerald-700">¥{{ number_format($totalCashGoza) }}</span> ／ 事案: <span id="ops-goza-incidents-count">{{ $operations->recentGozaIncidents->count() }}</span>件
                </div>
            </a>
        </div>

        <!-- 2. 3カラム司令塔ワークスペース -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-3 items-start">

            <!-- 左カラム (5): 道路・まつり状況 ＋ NOW / NEXT タスク -->
            <div class="lg:col-span-5 space-y-3">
                <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs p-3 space-y-2">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                        <h3 class="text-xs font-bold text-slate-900 flex items-center space-x-1.5">
                            <span>🚦</span>
                            <span>{{ $tt->name }} 規制・開催状況</span>
                        </h3>
                        <a href="{{ route('timetable.index', ['timetable_id' => $tt->id]) }}" class="text-[11px] font-bold text-indigo-600 hover:underline">
                            進行表を開く →
                        </a>
                    </div>
                    <div class="grid grid-cols-2 gap-2 text-xs">
                        <div class="p-2 rounded-lg border {{ ($operations->roadStatus['status'] ?? 'open') === 'closed' ? 'bg-red-50 border-red-200 text-red-900' : 'bg-slate-50 border-slate-200 text-slate-800' }}">
                            <div class="text-[10px] font-bold opacity-75">🚧 道路規制</div>
                            <div class="font-bold mt-0.5">{{ ($operations->roadStatus['label'] ?? '-') !== '-' ? $operations->roadStatus['label'] : '通常通行' }}</div>
                        </div>
                        <div class="p-2 rounded-lg border {{ ($operations->festivalStatus['status'] ?? 'inactive') === 'active' ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-slate-50 border-slate-200 text-slate-800' }}">
                            <div class="text-[10px] font-bold opacity-75">🏮 まつり開催</div>
                            <div class="font-bold mt-0.5">{{ ($operations->festivalStatus['label'] ?? '-') !== '-' ? $operations->festivalStatus['label'] : '開催時間外' }}</div>
                        </div>
                    </div>
                </div>

                <!-- NOW: 現在進行中タスク -->
                <div class="bg-white rounded-xl border border-indigo-200 shadow-2xs p-3 space-y-2">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                        <h3 class="text-xs font-bold text-indigo-950 flex items-center space-x-1.5">
                            <span>⚡</span>
                            <span>NOW : 現在進行中のタスク</span>
                        </h3>
                        <span class="px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200 text-[10px] font-mono font-bold">
                            {{ $operations->nowTasks->count() }}件
                        </span>
                    </div>
                    <div class="space-y-1.5 max-h-60 overflow-y-auto pr-0.5">
                        @forelse($operations->nowTasks as $task)
                            <a href="{{ route('tasks.index', ['date' => $tt->target_date?->toDateString(), 'section' => $task->taskGroup?->section_id !== null ? (string) $task->taskGroup->section_id : 'unassigned']) . '#task-' . $task->id }}"
                                class="block p-2 rounded-lg border border-slate-200 hover:border-indigo-300 hover:bg-indigo-50/40 transition text-xs space-y-1">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-mono font-bold text-[11px] text-indigo-700">
                                        {{ $tt->target_date ? $task->presenter()->timeRangeForDate($tt->target_date) : $task->presenter()->timeRange() }}
                                    </span>
                                    <span class="px-1.5 py-0.2 rounded text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-200 truncate max-w-[130px]">
                                        {{ $task->presenter()->sectionNameLabel() }}
                                    </span>
                                </div>
                                <div class="font-bold text-slate-900 truncate">{{ $task->title }}</div>
                                <div class="flex items-center justify-between gap-2 text-[10px] text-slate-500">
                                    <span class="truncate">📍 {{ $task->location ?: '場所未設定' }}</span>
                                    <div class="flex items-center gap-1 shrink-0">
                                        @if($peopleLabel = $task->presenter()->requiredPeopleLabel())
                                            <span class="px-1.5 py-0.2 rounded bg-indigo-50 text-indigo-700 border border-indigo-200 font-bold">👥 {{ $peopleLabel }}</span>
                                        @endif
                                        <span class="font-medium text-slate-600">
                                            {{ $task->presenter()->groupIconLabel() }} {{ $task->presenter()->groupNameLabel() }}
                                        </span>
                                    </div>
                                </div>
                            </a>
                        @empty
                            <div class="py-5 text-center text-xs text-slate-400">現在時刻に該当する進行中タスクはありません</div>
                        @endforelse
                    </div>
                </div>

                <!-- NEXT: まもなく開始 -->
                <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs p-3 space-y-2">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                        <h3 class="text-xs font-bold text-slate-900 flex items-center space-x-1.5">
                            <span>⏳</span>
                            <span>NEXT : 60分以内に開始予定</span>
                        </h3>
                        <span class="text-[10px] font-mono text-slate-500">{{ $operations->nextTasks->count() }}件</span>
                    </div>
                    <div class="space-y-1.5 max-h-48 overflow-y-auto pr-0.5">
                        @forelse($operations->nextTasks as $task)
                            <a href="{{ route('tasks.index', ['date' => $tt->target_date?->toDateString(), 'section' => $task->taskGroup?->section_id !== null ? (string) $task->taskGroup->section_id : 'unassigned']) . '#task-' . $task->id }}"
                                class="flex items-center justify-between gap-2 p-2 rounded-lg border border-slate-200 hover:border-indigo-300 bg-slate-50/60 text-xs transition">
                                <div class="min-w-0">
                                    <div class="font-bold text-slate-800 truncate">{{ $task->title }}</div>
                                    <div class="text-[10px] text-slate-500 truncate">{{ $task->presenter()->groupNameLabel() }} / {{ $task->presenter()->sectionNameLabel() }}</div>
                                </div>
                                <div class="text-right shrink-0 font-mono">
                                    <div class="text-[11px] font-bold text-indigo-700">{{ $task->start_at?->format('H:i') }}〜</div>
                                    @if($peopleLabel = $task->presenter()->requiredPeopleLabel())
                                        <div class="text-[10px] font-sans font-bold text-slate-600">👥 {{ $peopleLabel }}</div>
                                    @endif
                                </div>
                            </a>
                        @empty
                            <div class="py-4 text-center text-xs text-slate-400">60分以内に開始予定のタスクはありません</div>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- 中央カラム (4): 未対応の現場要請 ＋ ござ市当日・インシデント速報 -->
            <div class="lg:col-span-4 space-y-3">
                <!-- 班長からの未対応要請 -->
                <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs p-3 space-y-2">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                        <h3 class="text-xs font-bold text-slate-900 flex items-center space-x-1.5">
                            <span>📣</span>
                            <span>班長現場要請（即時手配）</span>
                        </h3>
                        <span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold {{ $operations->pendingSectionRequestsCount > 0 ? 'bg-red-50 text-red-700 border border-red-200' : 'bg-slate-100 text-slate-600' }}">
                            <span data-section-request-count="timetable">{{ $operations->pendingSectionRequestsCount }}</span>件
                        </span>
                    </div>

                    <div data-section-request-list class="{{ $operations->pendingSectionRequests->isNotEmpty() ? '' : 'hidden ' }}space-y-2 max-h-64 overflow-y-auto pr-0.5">
                        @foreach($operations->pendingSectionRequests as $req)
                            <div data-section-request-card="{{ $req->id }}" class="p-2.5 rounded-xl border border-slate-200 bg-slate-50/70 space-y-1.5 text-xs">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <div class="font-bold text-slate-900 truncate">
                                            [{{ $req->section?->name ?? '班' }}] {{ $req->presenter()->typeLabel() }}
                                        </div>
                                        <div class="text-[11px] text-slate-700">
                                            @if($req->request_type === 'equipment')
                                                機材: <strong>{{ $req->equipment_name }}</strong> × {{ $req->requested_count }}
                                            @else
                                                応援要請: <strong>+{{ $req->requested_count }}名</strong>
                                            @endif
                                        </div>
                                    </div>
                                    <span data-section-request-status-badge
                                        data-approved-classes="shrink-0 px-1.5 py-0.5 rounded text-[10px] font-bold border bg-sky-50 text-sky-800 border-sky-200"
                                        class="shrink-0 px-1.5 py-0.5 rounded text-[10px] font-bold border {{ $req->status === 'pending' ? 'bg-amber-50 text-amber-800 border-amber-200' : 'bg-sky-50 text-sky-800 border-sky-200' }}">
                                        {{ $req->presenter()->statusLabel() }}
                                    </span>
                                </div>
                                @if($req->reason)
                                    <p class="text-[11px] text-slate-600 line-clamp-2">{{ $req->reason }}</p>
                                @endif
                                @can('update', $req)
                                    <div class="flex items-center justify-end space-x-1.5 pt-1 border-t border-slate-200/70">
                                        @if($req->status === 'pending')
                                            <button type="button"
                                                data-section-request-action="approved"
                                                data-update-url="{{ route('section-requests.update-status', $req) }}"
                                                class="px-2 py-0.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded text-[10px] font-bold cursor-pointer">
                                                手配中にする
                                            </button>
                                        @endif
                                        <button type="button"
                                            data-section-request-action="resolved"
                                            data-update-url="{{ route('section-requests.update-status', $req) }}"
                                            class="px-2 py-0.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded text-[10px] font-bold cursor-pointer">
                                            対応完了
                                        </button>
                                    </div>
                                @endcan
                            </div>
                        @endforeach
                    </div>
                    <div data-section-request-empty class="{{ $operations->pendingSectionRequests->isNotEmpty() ? 'hidden ' : '' }}py-5 text-center text-xs text-slate-400">
                        現在、未対応の班長現場要請はありません。
                    </div>
                </div>

                <!-- ござ市 当日速報＆インシデント -->
                <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs p-3 space-y-2">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                        <h3 class="text-xs font-bold text-slate-900 flex items-center space-x-1.5">
                            <span>🚨</span>
                            <span>ござ市 集金・インシデント速報</span>
                        </h3>
                        <div class="flex items-center gap-2 text-[11px] font-bold">
                            <a href="{{ route('goza.checkin.index', array_filter(['festival_edition_id' => $tt->festival_edition_id])) }}" class="text-emerald-700 hover:underline">
                                🧾 帳票・転記へ →
                            </a>
                            <a href="{{ route('goza.incidents.index', array_filter(['festival_edition_id' => $tt->festival_edition_id])) }}" class="text-indigo-600 hover:underline">
                                事案記録 →
                            </a>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2 text-xs">
                        <div class="p-2 rounded-lg bg-slate-50 border border-slate-200">
                            <div class="text-[10px] text-slate-500 font-bold">💴 本日集金合計</div>
                            <div class="text-sm font-mono font-bold text-indigo-700 mt-0.5">
                                ¥{{ number_format((int) ($goza['collected_today_amount'] ?? 0)) }}
                            </div>
                        </div>
                        <div class="p-2 rounded-lg bg-slate-50 border border-slate-200">
                            <div class="text-[10px] text-slate-500 font-bold">🛍️ 当日追加販売</div>
                            <div class="text-sm font-mono font-bold text-orange-700 mt-0.5">
                                ¥{{ number_format((int) ($goza['item_sales_today_amount'] ?? 0)) }}
                            </div>
                        </div>
                    </div>

                    <div class="space-y-1.5 max-h-48 overflow-y-auto">
                        @forelse($operations->recentGozaIncidents as $inc)
                            <div class="p-2 rounded-lg border border-red-200/80 bg-red-50/40 text-xs space-y-0.5">
                                <div class="flex items-center justify-between gap-1">
                                    <span class="font-bold text-red-900 truncate">{{ $inc->application?->vendor?->name ?? '出店者' }}</span>
                                    <span class="text-[10px] font-mono text-slate-500 shrink-0">{{ $inc->occurred_at?->format('H:i') }}</span>
                                </div>
                                <p class="text-[11px] text-slate-700 line-clamp-2">{{ $inc->description }}</p>
                            </div>
                        @empty
                            <div class="py-3 text-center text-[11px] text-slate-400">本日のインシデント記録はありません</div>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- 右カラム (3): 当日クイックコマンド ＋ ハートビート同期 -->
            <div class="lg:col-span-3 space-y-3">
                <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs p-3 space-y-2">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                        <h3 class="text-xs font-bold text-slate-900 flex items-center space-x-1">
                            <span>🚀</span>
                            <span>当日クイック操作</span>
                        </h3>
                        <button type="button" id="dashboard-manual-refresh"
                            class="px-2 py-0.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded text-[10px] font-bold flex items-center space-x-1 cursor-pointer">
                            <span id="dashboard-refresh-icon">🔄</span>
                            <span>同期</span>
                        </button>
                    </div>
                    <div class="text-[10px] font-mono text-slate-500 flex items-center justify-between px-1">
                        <span>同期状態:</span>
                        <span id="dashboard-realtime-status" class="font-bold text-emerald-700">オンライン</span>
                    </div>

                    <div class="space-y-1.5 text-xs pt-1">
                        <a href="{{ route('timetable.index', ['timetable_id' => $tt->id]) }}"
                            class="flex items-center justify-between p-2 rounded-lg bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 font-bold text-indigo-900 transition">
                            <span>⏱️ 当日進行表マトリクス</span>
                            <span>→</span>
                        </a>
                        <a href="{{ route('assignments.index', array_filter(['festival_edition_id' => $tt->festival_edition_id, 'date' => $tt->target_date?->toDateString(), 'tab' => 'dispatch'])) }}"
                            class="flex items-center justify-between p-2 rounded-lg bg-slate-50 hover:bg-indigo-50 border border-slate-200 font-bold text-slate-800 transition">
                            <span>🚐 班別配置・本部応援</span>
                            <span>→</span>
                        </a>
                        <a href="{{ route('goza.checkin.index', array_filter(['festival_edition_id' => $tt->festival_edition_id])) }}"
                            class="flex items-center justify-between p-2 rounded-lg bg-slate-50 hover:bg-emerald-50 border border-slate-200 font-bold text-slate-800 transition">
                            <span>🧾 当日受付・集金（帳票・転記）</span>
                            <span>→</span>
                        </a>
                        <a href="{{ route('site-maps.index', ['festival_edition_id' => $tt->festival_edition_id, 'map_type' => 'logistics_route']) }}"
                            class="flex items-center justify-between p-2 rounded-lg bg-slate-50 hover:bg-amber-50 border border-slate-200 font-bold text-slate-800 transition">
                            <span>🚚 搬入・搬出経路図（白地図）</span>
                            <span>→</span>
                        </a>
                        <a href="{{ route('timetables.show', $tt) }}"
                            class="flex items-center justify-between p-2 rounded-lg bg-slate-50 hover:bg-slate-100 border border-slate-200 font-bold text-slate-700 transition">
                            <span>🖨️ 運行別帳票PDF出力</span>
                            <span>→</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
