@php
    $user = Auth::user();
    $roleLabel = $user?->role_enum?->label() ?? 'オペレーター';
    $ctx = $workspaceContext ?? null;
    $isOperations = $overview->mode === \App\Enums\WorkspaceMode::Operations;
@endphp
<x-layouts.app title="本部総合統括ポータル">
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3 space-y-3">

    <!-- 1. 最上部: 本部統括ポータルヘッダー (1行コンパクトヘッダー) -->
    <div class="bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 rounded-xl px-4 py-2.5 text-white shadow-md border border-slate-800 flex flex-col md:flex-row md:items-center justify-between gap-2.5">
        <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
            <h1 class="text-base sm:text-lg font-bold tracking-tight flex items-center space-x-2">
                <span>🏮</span>
                <span>本部運行総合ダッシュボード</span>
            </h1>
            <span class="inline-flex items-center space-x-1.5 text-[11px] font-mono px-2 py-0.5 rounded-full border {{ $isOperations ? 'text-emerald-300 bg-emerald-950/60 border-emerald-500/40' : 'text-indigo-200 bg-indigo-950/60 border-indigo-400/40' }}">
                <span class="w-1.5 h-1.5 rounded-full {{ $isOperations ? 'bg-emerald-400 animate-pulse' : 'bg-indigo-400' }}"></span>
                <span>{{ $isOperations ? '当日モード稼働中' : 'システム正常稼働中' }}</span>
            </span>
            <span class="text-[11px] text-slate-300">
                ログイン: <strong class="text-white">{{ $user->name ?? '本部スタッフ' }}</strong>
                ({{ $roleLabel }})
            </span>
        </div>

        <div class="flex items-center space-x-2 shrink-0">
            <div class="bg-slate-800/80 backdrop-blur px-2.5 py-1 rounded-lg border border-slate-700/80 flex items-center space-x-2 text-xs">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                <span class="text-[10px] text-slate-400 font-mono">現在日時:</span>
                <span id="realtime-clock"
                      data-server-time="{{ now('Asia/Tokyo')->valueOf() }}"
                      class="font-bold font-mono text-white tracking-wide text-xs">
                    {{ $nowDatetime ?? now('Asia/Tokyo')->translatedFormat('n月j日 (D) H:i:s') }}
                </span>
            </div>
        </div>
    </div>

    <!-- 2. 年間フェーズ & まつり本番カウントダウン バナー -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-3 items-stretch">
        <div class="md:col-span-2">
            <x-dashboard.phase-card :phase-context="$overview->phaseContext" />
        </div>

        <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs p-3 flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-[11px] text-amber-800 font-bold block leading-tight">
                    🏮 {{ $overview->nextEventName ?? '本祭' }}まで
                </span>
                <span class="text-[10px] font-mono px-1.5 py-0.2 rounded bg-amber-100 text-amber-800 font-bold">
                    カウントダウン
                </span>
            </div>
            <div class="my-1">
                @if($overview->daysUntilMainEvent !== null)
                <span class="text-2xl font-black text-amber-900 font-mono">
                    あと {{ $overview->daysUntilMainEvent }}日
                </span>
                @else
                <span class="text-xs text-slate-500 font-bold">日程未定</span>
                @endif
            </div>
            <a href="{{ route('schedules.index') }}" class="text-[11px] text-indigo-600 hover:text-indigo-800 font-bold flex items-center justify-between pt-1 border-t border-slate-100">
                <span>年間行事進捗: {{ $overview->scheduleCompletedCount }}/{{ $overview->scheduleTotalCount }}件</span>
                <span>→</span>
            </a>
        </div>
    </div>

    @if($isOperations && $overview->operations)
        <!-- 3A. 当日モード: 司令塔コックピット -->
        <x-dashboard.operations-cockpit :operations="$overview->operations" :overview="$overview" :workspace-context="$ctx" />
    @else
        <!-- 3B. 準備モード: 開催準備チェックリスト + 4大KPI + 3カラムゲートウェイ -->
        <x-dashboard.readiness-checklist-card
            :items="$overview->readinessItems"
            :score-percent="$overview->readinessScorePercent"
            :timetable="$ctx?->timetable"
            :edition="$ctx?->edition" />

        <x-dashboard.global-kpi-strip :overview="$overview" />

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-3 items-start">
            <div class="lg:col-span-4 space-y-3">
                <x-dashboard.upcoming-meetings-card :meetings="$overview->upcomingMeetings" :limit="3" />
                <x-dashboard.upcoming-permits-card :permits="$overview->upcomingPermits" />
            </div>

            <div class="lg:col-span-4 space-y-3">
                <x-dashboard.timetables-gateway-card :timetables="$overview->timetables" :edition="$ctx?->edition" />
                <x-dashboard.goza-operations-card />
            </div>

            <div class="lg:col-span-4 space-y-3">
                <x-dashboard.resources-summary-card :overview="$overview" />
            </div>
        </div>
    @endif

</div>

@vite(['resources/js/dashboard.js'])
</x-layouts.app>
