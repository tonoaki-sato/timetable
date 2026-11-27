@if($timetable)
@php
    $hasActiveTimetables = $timetablesList->isNotEmpty();
    $hasCompletedTimetables = $completedTimetablesList->isNotEmpty();
    $isCurrentInLists = $timetablesList->contains('id', $timetable->id)
        || $completedTimetablesList->contains('id', $timetable->id);
@endphp
<div class="space-y-2 print:hidden">
    <div class="bg-white border border-slate-200 rounded-xl px-3 py-1.5 shadow-2xs flex flex-col lg:flex-row lg:items-center justify-between gap-2">
        <!-- 左側: 運行日切り替えセレクト（開催予定・運行中 + 運行完了アーカイブ） -->
        <div class="flex items-center space-x-2 shrink-0">
            <span class="text-xs font-bold text-slate-700 whitespace-nowrap flex items-center space-x-1">
                <span>📅</span>
                <span>対象運行日:</span>
            </span>
            <select data-action="navigate-on-change"
                class="bg-slate-50 border border-slate-300 rounded-lg text-xs font-bold py-1 pl-2 pr-7 text-slate-800 focus:bg-white focus:outline-none focus:ring-1 focus:ring-indigo-500 cursor-pointer whitespace-nowrap max-w-xs sm:max-w-sm">
                @if(! $isCurrentInLists)
                    <option value="{{ $targetRouteFor($timetable) }}" selected>
                        {{ $timetable->target_date ? $timetable->target_date->format('Y/m/d') . ' ' : '' }}{{ $timetable->name }}
                        {{ $timetable->isCompleted() ? '(運行完了)' : '' }}
                    </option>
                @endif

                @if($hasActiveTimetables)
                    <optgroup label="開催予定・運行中">
                        @foreach($timetablesList as $tt)
                            <option value="{{ $targetRouteFor($tt) }}" {{ $tt->id === $timetable->id ? 'selected' : '' }}>
                                {{ $tt->target_date ? $tt->target_date->format('m/d') . ' ' : '' }}{{ $tt->name }}
                                {{ $tt->status === 'active' ? '(運行中)' : '' }}
                            </option>
                        @endforeach
                    </optgroup>
                @endif

                @if($hasCompletedTimetables)
                    <optgroup label="運行完了（アーカイブ）">
                        @foreach($completedTimetablesList as $tt)
                            <option value="{{ $targetRouteFor($tt) }}" {{ $tt->id === $timetable->id ? 'selected' : '' }}>
                                {{ $tt->target_date ? $tt->target_date->format('Y/m/d') . ' ' : '' }}{{ $tt->name }} (運行完了)
                            </option>
                        @endforeach
                    </optgroup>
                @endif

                @if(! $hasActiveTimetables && ! $hasCompletedTimetables && $isCurrentInLists === false)
                    <option value="" disabled>選択可能な運行情報がありません</option>
                @endif
            </select>
        </div>

        <!-- 右側: 5枠カテゴリナビ（全16画面へ横断可能） -->
        <div class="flex flex-wrap items-center gap-1 py-0.5">
            <!-- 1. 運行情報ポータル -->
            <a href="{{ route('timetables.show', $timetable) }}"
                class="px-2.5 py-1 rounded-lg text-xs font-bold whitespace-nowrap transition flex items-center space-x-1 {{ $active === 'show' ? 'bg-indigo-600 text-white shadow-2xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
                <span>ℹ️</span>
                <span>運行情報</span>
            </a>

            <!-- 2. 進行・タイムライン ▾ -->
            <div class="relative nav-dropdown">
                <button type="button"
                    class="dropdown-trigger px-2.5 py-1 rounded-lg text-xs font-bold whitespace-nowrap transition flex items-center space-x-1 cursor-pointer {{ $isGroupActive('operations') ? 'bg-indigo-600 text-white shadow-2xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
                    <span>⏱️</span>
                    <span>進行・タイムライン</span>
                    <span class="text-[9px] opacity-75">▾</span>
                </button>
                <div class="dropdown-menu hidden absolute left-0 mt-1.5 w-56 max-h-[calc(100vh-4.5rem)] overflow-y-auto bg-white border border-slate-200 rounded-xl shadow-xl p-1.5 z-40 space-y-0.5">
                    <a href="{{ route('timetable.index', ['timetable_id' => $timetable->id]) }}"
                        class="flex items-center space-x-2 px-2.5 py-1.5 rounded-lg text-xs transition {{ $active === 'matrix' ? 'bg-indigo-50 text-indigo-700 font-bold' : 'text-slate-700 hover:bg-slate-50 hover:text-indigo-600 font-medium' }}">
                        <span>⏱️</span>
                        <span>当日進行表</span>
                    </a>
                    <a href="{{ route('timetables.lane-timeline', $timetable) }}"
                        class="flex items-center space-x-2 px-2.5 py-1.5 rounded-lg text-xs transition {{ $active === 'lane-timeline' ? 'bg-indigo-50 text-indigo-700 font-bold' : 'text-slate-700 hover:bg-slate-50 hover:text-indigo-600 font-medium' }}">
                        <span>📊</span>
                        <span>班別タイムライン</span>
                    </a>
                    <a href="{{ route('timetables.staff-timeline', $timetable) }}"
                        class="flex items-center space-x-2 px-2.5 py-1.5 rounded-lg text-xs transition {{ $active === 'timeline' ? 'bg-indigo-50 text-indigo-700 font-bold' : 'text-slate-700 hover:bg-slate-50 hover:text-indigo-600 font-medium' }}">
                        <span>👥</span>
                        <span>スタッフタイムライン</span>
                    </a>
                    <a href="{{ route('timetables.logistics-timeline', $timetable) }}"
                        class="flex items-center space-x-2 px-2.5 py-1.5 rounded-lg text-xs transition {{ $active === 'logistics-timeline' ? 'bg-indigo-50 text-indigo-700 font-bold' : 'text-slate-700 hover:bg-slate-50 hover:text-indigo-600 font-medium' }}">
                        <span>🚚</span>
                        <span>搬出入タイムライン</span>
                    </a>
                </div>
            </div>

            <!-- 3. 編成・計画 ▾ -->
            <div class="relative nav-dropdown">
                <button type="button"
                    class="dropdown-trigger px-2.5 py-1 rounded-lg text-xs font-bold whitespace-nowrap transition flex items-center space-x-1 cursor-pointer {{ $isGroupActive('planning') ? 'bg-indigo-600 text-white shadow-2xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
                    <span>📋</span>
                    <span>編成・計画</span>
                    <span class="text-[9px] opacity-75">▾</span>
                </button>
                <div class="dropdown-menu hidden absolute left-0 mt-1.5 w-52 max-h-[calc(100vh-4.5rem)] overflow-y-auto bg-white border border-slate-200 rounded-xl shadow-xl p-1.5 z-40 space-y-0.5">
                    <a href="{{ route('timetables.lanes.index', $timetable) }}"
                        class="flex items-center space-x-2 px-2.5 py-1.5 rounded-lg text-xs transition {{ $active === 'lanes' ? 'bg-indigo-50 text-indigo-700 font-bold' : 'text-slate-700 hover:bg-slate-50 hover:text-indigo-600 font-medium' }}">
                        <span>🏷️</span>
                        <span>担当班編成</span>
                    </a>
                    <a href="{{ route('timetables.tasks.index', $timetable) }}"
                        class="flex items-center space-x-2 px-2.5 py-1.5 rounded-lg text-xs transition {{ $active === 'tasks' ? 'bg-indigo-50 text-indigo-700 font-bold' : 'text-slate-700 hover:bg-slate-50 hover:text-indigo-600 font-medium' }}">
                        <span>📋</span>
                        <span>タスク計画</span>
                    </a>
                    <a href="{{ route('timetables.assignments', $timetable) }}"
                        class="flex items-center space-x-2 px-2.5 py-1.5 rounded-lg text-xs transition {{ $active === 'assignments' ? 'bg-indigo-50 text-indigo-700 font-bold' : 'text-slate-700 hover:bg-slate-50 hover:text-indigo-600 font-medium' }}">
                        <span>👥</span>
                        <span>人員事前配置</span>
                    </a>
                    <a href="{{ route('timetables.logistics.index', $timetable) }}"
                        class="flex items-center space-x-2 px-2.5 py-1.5 rounded-lg text-xs transition {{ $active === 'logistics' ? 'bg-indigo-50 text-indigo-700 font-bold' : 'text-slate-700 hover:bg-slate-50 hover:text-indigo-600 font-medium' }}">
                        <span>🚚</span>
                        <span>搬出入計画</span>
                    </a>
                </div>
            </div>

            <!-- 4. 配置・図面 ▾ -->
            <div class="relative nav-dropdown">
                <button type="button"
                    class="dropdown-trigger px-2.5 py-1 rounded-lg text-xs font-bold whitespace-nowrap transition flex items-center space-x-1 cursor-pointer {{ $isGroupActive('layouts') ? 'bg-indigo-600 text-white shadow-2xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
                    <span>🗺️</span>
                    <span>配置・図面</span>
                    <span class="text-[9px] opacity-75">▾</span>
                </button>
                <div class="dropdown-menu hidden absolute right-0 mt-1.5 w-60 max-h-[calc(100vh-4.5rem)] overflow-y-auto bg-white border border-slate-200 rounded-xl shadow-xl p-1.5 z-40 space-y-0.5">
                    <a href="{{ route('timetables.layouts.index', $timetable) }}"
                        class="flex items-center space-x-2 px-2.5 py-1.5 rounded-lg text-xs transition {{ $active === 'layouts' ? 'bg-indigo-50 text-indigo-700 font-bold' : 'text-slate-700 hover:bg-slate-50 hover:text-indigo-600 font-medium' }}">
                        <span>🗺️</span>
                        <span>配置計画サマリー</span>
                    </a>
                    <a href="{{ route('timetables.layouts.booths', $timetable) }}"
                        class="flex items-center space-x-2 px-2.5 py-1.5 rounded-lg text-xs transition {{ $active === 'layouts-booths' ? 'bg-indigo-50 text-indigo-700 font-bold' : 'text-slate-700 hover:bg-slate-50 hover:text-indigo-600 font-medium' }}">
                        <span>📋</span>
                        <span>配置一覧（ブース・設備）</span>
                    </a>
                    <a href="{{ route('timetables.site-maps.editor', $timetable) }}"
                        class="flex items-center space-x-2 px-2.5 py-1.5 rounded-lg text-xs transition {{ $active === 'site-maps' ? 'bg-indigo-50 text-indigo-700 font-bold' : 'text-slate-700 hover:bg-slate-50 hover:text-indigo-600 font-medium' }}">
                        <span>🎨</span>
                        <span>白地図エディタ</span>
                    </a>
                    <a href="{{ route('timetables.cone-maps.editor', $timetable) }}"
                        class="flex items-center space-x-2 px-2.5 py-1.5 rounded-lg text-xs transition {{ $active === 'cone-maps' ? 'bg-indigo-50 text-indigo-700 font-bold' : 'text-slate-700 hover:bg-slate-50 hover:text-indigo-600 font-medium' }}">
                        <span>🔺</span>
                        <span>カラーコーン配置エディタ</span>
                    </a>
                </div>
            </div>

            <!-- 5. ござ市 ▾ -->
            <div class="relative nav-dropdown">
                <button type="button"
                    class="dropdown-trigger px-2.5 py-1 rounded-lg text-xs font-bold whitespace-nowrap transition flex items-center space-x-1 cursor-pointer {{ $isGroupActive('goza') ? 'bg-indigo-600 text-white shadow-2xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
                    <span>🎪</span>
                    <span>ござ市</span>
                    <span class="text-[9px] opacity-75">▾</span>
                </button>
                <div class="dropdown-menu hidden absolute right-0 mt-1.5 w-60 max-h-[calc(100vh-4.5rem)] overflow-y-auto bg-white border border-slate-200 rounded-xl shadow-xl p-1.5 z-40 space-y-0.5">
                    <a href="{{ route('timetables.goza.extinguishers.index', $timetable) }}"
                        class="flex items-center space-x-2 px-2.5 py-1.5 rounded-lg text-xs transition {{ $active === 'goza-extinguishers' ? 'bg-indigo-50 text-indigo-700 font-bold' : 'text-slate-700 hover:bg-slate-50 hover:text-indigo-600 font-medium' }}">
                        <span>🧯</span>
                        <span>区画配置＆消火器算定</span>
                    </a>
                    <a href="{{ route('timetables.goza.checkin.index', $timetable) }}"
                        class="flex items-center space-x-2 px-2.5 py-1.5 rounded-lg text-xs transition {{ $active === 'goza-checkin' ? 'bg-indigo-50 text-indigo-700 font-bold' : 'text-slate-700 hover:bg-slate-50 hover:text-indigo-600 font-medium' }}">
                        <span>📋</span>
                        <span>本陣受付・集金・貸出返却</span>
                    </a>
                    <a href="{{ route('timetables.goza.setup-patrol.index', $timetable) }}"
                        class="flex items-center space-x-2 px-2.5 py-1.5 rounded-lg text-xs transition {{ $active === 'goza-setup-patrol' ? 'bg-indigo-50 text-indigo-700 font-bold' : 'text-slate-700 hover:bg-slate-50 hover:text-indigo-600 font-medium' }}">
                        <span>🦺</span>
                        <span>設営巡回＆消火器持参配布</span>
                    </a>
                    <a href="{{ route('timetables.goza.incidents.index', $timetable) }}"
                        class="flex items-center space-x-2 px-2.5 py-1.5 rounded-lg text-xs transition {{ $active === 'goza-incidents' ? 'bg-indigo-50 text-indigo-700 font-bold' : 'text-slate-700 hover:bg-slate-50 hover:text-indigo-600 font-medium' }}">
                        <span>🚨</span>
                        <span>現場インシデント記録</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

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
