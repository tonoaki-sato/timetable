@props([
    'items' => [],
    'scorePercent' => 100,
    'timetable' => null,
    'edition' => null,
])

<div id="dashboard-readiness-checklist" class="bg-white rounded-xl border border-slate-200/90 shadow-2xs p-3.5 space-y-3">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-2.5 border-b border-slate-100">
        <div class="flex items-center space-x-2 min-w-0">
            <span class="text-base shrink-0">✅</span>
            <div class="min-w-0">
                <h2 class="text-xs sm:text-sm font-bold text-slate-900 flex items-center gap-2 flex-wrap">
                    <span>開催準備チェックリスト</span>
                    @if($edition || $timetable)
                        <span class="text-[10px] font-normal text-slate-500 font-mono">
                            {{ $edition?->year ? $edition->year . '年' : '' }}
                            {{ $timetable ? ' / ' . $timetable->name : '' }}
                        </span>
                    @endif
                </h2>
                <p class="text-[11px] text-slate-500">未完了・要確認の項目をクリックしてそのまま作業画面へ移動できます</p>
            </div>
        </div>

        <div class="flex items-center space-x-2.5 shrink-0">
            <div class="w-28 bg-slate-100 rounded-full h-2 overflow-hidden">
                <div class="progress-bar-fill h-full rounded-full transition-all duration-500 {{ $scorePercent >= 100 ? 'bg-emerald-500' : ($scorePercent >= 50 ? 'bg-indigo-600' : 'bg-amber-500') }}"
                     data-percent="{{ $scorePercent }}"></div>
            </div>
            <span class="text-xs font-mono font-black {{ $scorePercent >= 100 ? 'text-emerald-700' : 'text-indigo-700' }}">
                準備率 {{ $scorePercent }}%
            </span>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-2.5">
        @foreach($items as $item)
            <a href="{{ $item->actionUrl }}"
                class="group p-2.5 rounded-xl border transition flex flex-col justify-between gap-2 {{ $item->isOk() ? 'bg-slate-50/70 border-slate-200 hover:border-emerald-300' : ($item->status === 'warning' ? 'bg-amber-50/40 border-amber-200 hover:border-amber-400' : 'bg-red-50/30 border-red-200 hover:border-red-400') }}">
                <div class="flex items-start justify-between gap-2">
                    <div class="flex items-center space-x-1.5 min-w-0">
                        <span class="text-sm shrink-0">{{ $item->icon }}</span>
                        <div class="min-w-0">
                            <span class="block text-[10px] text-slate-500 font-bold">{{ $item->category }}</span>
                            <h3 class="text-xs font-bold text-slate-900 group-hover:text-indigo-700 truncate">{{ $item->title }}</h3>
                        </div>
                    </div>
                    <span class="shrink-0 px-1.5 py-0.5 rounded text-[10px] font-bold border {{ $item->badgeClasses() }}">
                        {{ $item->statusLabel() }}
                    </span>
                </div>

                <p class="text-[11px] text-slate-600 leading-snug line-clamp-2">{{ $item->summary }}</p>

                <div class="flex items-center justify-between text-[11px] font-bold pt-1 border-t border-slate-200/60 {{ $item->isOk() ? 'text-slate-600 group-hover:text-emerald-700' : 'text-indigo-700' }}">
                    <span>{{ $item->actionLabel }}</span>
                    <span>→</span>
                </div>
            </a>
        @endforeach
    </div>
</div>
