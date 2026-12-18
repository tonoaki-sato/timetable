@if($timetable)
@php
    $tabs = $subTabs();
    $days = $switcherTimetables();
@endphp
<div class="space-y-2 print:hidden">
    @if($tabs !== [] || $days->isNotEmpty())
        <!-- フラット水平サブタブバー ＋ 同一回次内の運行日切替スイッチャー -->
        <nav aria-label="同グループ内サブナビゲーション"
            class="bg-white border border-slate-200 rounded-xl px-2.5 py-1.5 shadow-2xs flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-1">
                @foreach($tabs as $tab)
                    <a href="{{ $tab['url'] }}"
                        @if($active === $tab['key']) aria-current="page" @endif
                        class="px-2.5 py-1 rounded-lg text-xs font-bold whitespace-nowrap transition flex items-center space-x-1 {{ $active === $tab['key'] ? 'bg-indigo-600 text-white shadow-2xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
                        <span>{{ $tab['icon'] }}</span>
                        <span>{{ $tab['label'] }}</span>
                    </a>
                @endforeach
            </div>

            @if($days->isNotEmpty())
                <div id="timetable-day-switcher" class="flex flex-wrap items-center gap-1.5 text-xs">
                    <span class="text-[11px] font-bold text-slate-500 shrink-0">📅 運行日:</span>

                    @if($days->count() >= 5)
                        <label for="timetable-day-switcher-select" class="sr-only">運行日を切り替え</label>
                        <select id="timetable-day-switcher-select"
                            data-action="navigate-on-change"
                            aria-label="運行日を切り替え"
                            class="bg-slate-50 hover:bg-slate-100 border border-slate-300 rounded-lg text-xs font-bold text-slate-800 py-1 pl-2.5 pr-6 focus:outline-none focus:ring-1 focus:ring-indigo-500 cursor-pointer max-w-[240px]">
                            @foreach($days as $day)
                                <option value="{{ $urlForTimetable($day) }}" @selected($day->id === $timetable->id)>
                                    {{ $day->isCompleted() ? '📦 ' : ($day->is_active ? '🟢 ' : '⏱️ ') }}{{ $day->target_date ? $day->target_date->format('m/d') . ' ' : '' }}{{ $day->name }}{{ $day->isCompleted() ? ' (完了)' : ($day->is_active ? ' (運行中)' : '') }}
                                </option>
                            @endforeach
                        </select>
                    @elseif($days->count() >= 2)
                        <div class="inline-flex flex-wrap items-center gap-1" role="group" aria-label="開催回次内の運行日切り替え">
                            @foreach($days as $day)
                                @php $isCurrentDay = $day->id === $timetable->id; @endphp
                                <a href="{{ $urlForTimetable($day) }}"
                                    @if($isCurrentDay) aria-current="true" @endif
                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-bold border transition whitespace-nowrap {{ $isCurrentDay ? 'bg-indigo-600 text-white border-indigo-600 shadow-2xs' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-indigo-50 hover:text-indigo-700 hover:border-indigo-300' }}">
                                    @if($day->isCompleted())
                                        <span>📦</span>
                                    @elseif($day->is_active)
                                        <span class="w-1.5 h-1.5 rounded-full {{ $isCurrentDay ? 'bg-emerald-300' : 'bg-emerald-500' }}"></span>
                                    @endif
                                    <span>{{ $day->target_date ? $day->target_date->format('m/d') . ' ' : '' }}{{ $day->name }}</span>
                                </a>
                            @endforeach
                        </div>
                    @else
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-bold bg-slate-100 text-slate-700 border border-slate-200 whitespace-nowrap">
                            <span>{{ $timetable->isCompleted() ? '📦' : ($timetable->is_active ? '🟢' : '⏱️') }}</span>
                            <span>{{ $timetable->target_date ? $timetable->target_date->format('m/d') . ' ' : '' }}{{ $timetable->name }}</span>
                        </span>
                    @endif
                </div>
            @endif
        </nav>
    @endif

    @if($timetable->isCompleted())
        <div class="bg-slate-100 border border-slate-300 rounded-xl px-3.5 py-2 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs text-slate-700 shadow-2xs">
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center space-x-1 px-2 py-0.5 rounded-md bg-slate-700 text-white font-bold text-[11px] shrink-0">
                    <span>📦</span>
                    <span>運行完了済みの記録（アーカイブ）を表示中</span>
                </span>
                @if($timetable->target_date)
                    <span class="font-mono font-bold text-slate-800">{{ $timetable->target_date->format('Y年m月d日') }}</span>
                @endif
                <span class="text-[11px] text-slate-600">過去の運行記録です。変更・操作を行う際は対象日程をご確認ください。</span>
            </div>
            <div class="flex items-center space-x-2 shrink-0">
                @if($active !== 'show')
                    <a href="{{ route('timetables.show', $timetable) }}"
                        class="px-2.5 py-1 bg-white hover:bg-indigo-50 text-indigo-700 border border-slate-300 hover:border-indigo-300 rounded-lg font-bold text-[11px] transition whitespace-nowrap">
                        運行情報ポータルへ →
                    </a>
                @endif
                <a href="{{ route('timetables.index', ['status' => 'completed']) }}"
                    class="px-2.5 py-1 bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 rounded-lg font-bold text-[11px] transition whitespace-nowrap">
                    運行情報一覧へ
                </a>
            </div>
        </div>
    @endif
</div>
@endif