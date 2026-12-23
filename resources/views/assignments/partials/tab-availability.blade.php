<div id="tab-panel-availability" class="js-tab-panel space-y-4">
    @php
        $timelineRows = $availabilityReport['filteredTimelineRows'] ?? [];
        $timeMarkers = $availabilityReport['timeMarkers'] ?? [];
        $windowStartHi = $availabilityReport['windowStartHi'] ?? '08:00';
        $windowEndHi = $availabilityReport['windowEndHi'] ?? '20:00';
        $refTimeHi = $availabilityReport['referenceTimeHi'] ?? $windowStartHi;
    @endphp

    {{-- 空き時間帯フィルタ --}}
    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-xs">
        <div class="space-y-0.5">
            <div class="font-bold text-slate-900">⏱️ スタッフ稼働・空き時間タイムライン（{{ $targetDate->format('Y年n月j日') }} {{ $windowStartHi }}〜{{ $windowEndHi }}）</div>
            <p class="text-[11px] text-slate-500">
                タスクグループ担当から自動算出した拘束時間帯と空き時間帯を表示します（基準時刻: <span class="font-mono font-bold">{{ $refTimeHi }}</span>）。
            </p>
        </div>

        <form method="GET" action="{{ route('assignments.index') }}" class="flex flex-wrap items-center gap-2">
            <input type="hidden" name="festival_edition_id" value="{{ $edition->id }}">
            <input type="hidden" name="date" value="{{ $targetDateStr }}">
            <input type="hidden" name="tab" value="availability">
            <label class="text-[11px] font-bold text-slate-600">空き時間検索:</label>
            <input type="time" name="free_from" value="{{ $filterFrom }}" class="rounded-lg border border-slate-300 bg-white px-2 py-1 text-xs">
            <span class="text-slate-400">〜</span>
            <input type="time" name="free_to" value="{{ $filterTo }}" class="rounded-lg border border-slate-300 bg-white px-2 py-1 text-xs">
            <button type="submit" class="rounded-lg bg-indigo-600 px-3 py-1 text-xs font-bold text-white hover:bg-indigo-700 cursor-pointer">
                抽出
            </button>
            @if($filterFrom || $filterTo)
                <a href="{{ route('assignments.index', ['festival_edition_id' => $edition->id, 'date' => $targetDateStr, 'tab' => 'availability']) }}"
                   class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs font-bold text-slate-600 hover:bg-slate-100">
                    解除
                </a>
            @endif
        </form>
    </div>

    {{-- 凡例 --}}
    <div class="flex flex-wrap items-center gap-3 text-[11px] text-slate-600 px-1">
        <span class="inline-flex items-center gap-1"><span class="inline-block w-3 h-3 rounded bg-teal-500"></span>定常タスク</span>
        <span class="inline-flex items-center gap-1"><span class="inline-block w-3 h-3 rounded bg-amber-500"></span>スポットタスク</span>
        <span class="inline-flex items-center gap-1"><span class="inline-block w-3 h-3 rounded bg-emerald-100 border border-emerald-300"></span>空き時間</span>
        <span class="inline-flex items-center gap-1"><span class="inline-block w-3 h-3 rounded bg-rose-500"></span>兼務重複</span>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <div class="min-w-[820px]">
                {{-- 時間軸ヘッダー --}}
                <div class="grid grid-cols-12 border-b border-slate-200 bg-slate-50 px-4 py-2 text-[11px] font-bold text-slate-600">
                    <div class="col-span-3">スタッフ / 所属・状態</div>
                    <div class="col-span-8 relative h-4">
                        @foreach($timeMarkers as $marker)
                            <span class="js-timeline-marker absolute top-0 -translate-x-1/2 font-mono text-[10px] text-slate-500"
                                  data-left-pct="{{ $marker['pct'] }}">{{ $marker['label'] }}</span>
                        @endforeach
                    </div>
                    <div class="col-span-1 text-right">空き</div>
                </div>

                {{-- スタッフ別タイムライン行 --}}
                <div class="divide-y divide-slate-100">
                    @forelse($timelineRows as $row)
                        @php
                            $freeHours = intdiv($row->totalFreeMinutes, 60);
                            $freeMins = $row->totalFreeMinutes % 60;
                        @endphp
                        <div class="grid grid-cols-12 items-center gap-2 px-4 py-2.5 text-xs hover:bg-slate-50/60">
                            <div class="col-span-3 min-w-0 space-y-1">
                                <div class="flex items-center gap-1.5 min-w-0">
                                    <span class="font-bold text-slate-900 truncate">{{ $row->staff->name }}</span>
                                    <span class="shrink-0 rounded border px-1.5 py-0.2 text-[9px] font-bold {{ $row->currentStatus->badgeClasses() }}">
                                        {{ $row->currentStatus->shortLabel() }}
                                    </span>
                                </div>
                                <div class="flex flex-wrap gap-1">
                                    @foreach($row->affiliations as $aff)
                                        <span class="rounded bg-slate-100 px-1.5 py-0.2 text-[9px] text-slate-600">
                                            {{ $aff['section_icon'] }} {{ $aff['section_name'] }}({{ $aff['mobility_label'] }})
                                        </span>
                                    @endforeach
                                </div>
                                @if($row->conflicts !== [])
                                    <div class="text-[10px] font-bold text-rose-600">
                                        ⚠️ 重複 {{ count($row->conflicts) }}件（{{ $row->conflicts[0]->overlapStartHi }}〜{{ $row->conflicts[0]->overlapEndHi }}）
                                    </div>
                                @endif
                            </div>

                            <div class="col-span-8 relative h-7 rounded-lg bg-emerald-50/70 border border-emerald-200/70 overflow-hidden">
                                @foreach($row->busyIntervals as $busy)
                                    <div class="js-timeline-bar absolute top-0.5 bottom-0.5 rounded flex items-center px-1.5 text-[9px] font-bold text-white truncate shadow-2xs {{ $busy->isRoutine ? 'bg-teal-600/90' : 'bg-amber-500/95' }}"
                                         data-start-pct="{{ $busy->startPct }}"
                                         data-width-pct="{{ $busy->widthPct }}"
                                         title="{{ $busy->taskGroupName }} / {{ $busy->taskTitle }} ({{ $busy->startHi }}〜{{ $busy->endHi }})">
                                        <span class="truncate">{{ $busy->taskGroupIcon }} {{ $busy->taskTitle }}</span>
                                    </div>
                                @endforeach
                            </div>

                            <div class="col-span-1 text-right font-mono text-[11px] font-bold text-slate-700">
                                {{ $freeHours }}h{{ $freeMins > 0 ? sprintf('%02d', $freeMins).'m' : '' }}
                            </div>
                        </div>
                    @empty
                        <div class="px-4 py-8 text-center text-xs text-slate-400">
                            条件に一致するスタッフがいません。
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
