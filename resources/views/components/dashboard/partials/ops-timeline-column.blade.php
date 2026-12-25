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
