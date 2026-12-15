@php
$ctx = $workspaceContext ?? $nav->workspaceContext();
$selectedTimetable = $nav->selectedTimetable();
$selectedEdition = $nav->selectedEdition();
$editionQuery = $selectedEdition ? ['festival_edition_id' => $selectedEdition->id] : [];
$isOps = $nav->isOperationsMode();
$editions = $ctx?->editions ?? collect();
$activeTimetables = $ctx?->activeTimetables ?? collect();
$completedTimetables = $ctx?->completedTimetables ?? collect();
$currentUri = request()->getRequestUri();
@endphp
<!-- モバイル用下部固定ナビゲーションタブバー（フェーズ連動4枠） -->
<div class="md:hidden fixed bottom-0 inset-x-0 z-40 border-t border-slate-800 bg-slate-900/95 backdrop-blur px-2 py-1 flex items-center justify-around text-xs shadow-lg print:hidden">
    <a href="{{ route('dashboard') }}" class="flex flex-col items-center py-1 px-2 whitespace-nowrap {{ request()->routeIs('dashboard*') ? 'text-indigo-400 font-bold' : 'text-slate-400 hover:text-white' }}">
        <span class="text-base">{{ $isOps ? '📊' : '🏠' }}</span>
        <span class="text-[10px] mt-0.5">{{ $isOps ? '司令塔' : 'ホーム' }}</span>
    </a>

    @if($selectedTimetable)
    <a href="{{ route('timetable.index', ['timetable_id' => $selectedTimetable->id]) }}" class="flex flex-col items-center py-1 px-2 whitespace-nowrap {{ request()->routeIs('timetable.index') ? 'text-indigo-400 font-bold' : 'text-slate-400 hover:text-white' }}">
        <span class="text-base">⏱️</span>
        <span class="text-[10px] mt-0.5">進行表</span>
    </a>
    @if($isOps)
    <a href="{{ route('timetables.goza.checkin.index', $selectedTimetable) }}" class="flex flex-col items-center py-1 px-2 whitespace-nowrap {{ request()->routeIs('timetables.goza.*') ? 'text-emerald-400 font-bold' : 'text-slate-400 hover:text-white' }}">
        <span class="text-base">🧾</span>
        <span class="text-[10px] mt-0.5">受付・巡回</span>
    </a>
    @else
    <a href="{{ route('goza.applications.index', $editionQuery) }}" class="flex flex-col items-center py-1 px-2 whitespace-nowrap {{ request()->routeIs('goza.applications.*') ? 'text-indigo-400 font-bold' : 'text-slate-400 hover:text-white' }}">
        <span class="text-base">📝</span>
        <span class="text-[10px] mt-0.5">申込審査</span>
    </a>
    @endif
    @else
    <a href="{{ route('timetables.index') }}" class="flex flex-col items-center py-1 px-2 whitespace-nowrap {{ request()->routeIs('timetables.*') ? 'text-indigo-400 font-bold' : 'text-slate-400 hover:text-white' }}">
        <span class="text-base">📆</span>
        <span class="text-[10px] mt-0.5">運行日程</span>
    </a>
    <a href="{{ route('staff.index') }}" class="flex flex-col items-center py-1 px-2 whitespace-nowrap {{ request()->routeIs('staff.*') ? 'text-indigo-400 font-bold' : 'text-slate-400 hover:text-white' }}">
        <span class="text-base">👥</span>
        <span class="text-[10px] mt-0.5">スタッフ</span>
    </a>
    @endif

    <button type="button" data-toggle="mobile-menu" class="flex flex-col items-center py-1 px-2 whitespace-nowrap text-slate-400 hover:text-white cursor-pointer">
        <span class="text-base">☰</span>
        <span class="text-[10px] mt-0.5">メニュー</span>
    </button>
</div>

<!-- モバイル用メニューモーダル -->
<div id="mobileMenuModal" class="hidden md:hidden fixed inset-0 z-50 print:hidden" role="dialog" aria-modal="true" aria-label="モバイルメニュー">
    <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs transition-opacity" data-toggle="mobile-menu"></div>
    <div class="fixed inset-x-0 bottom-0 bg-slate-900 border-t border-slate-800 rounded-t-3xl p-4 z-10 max-h-[85vh] overflow-y-auto space-y-4 shadow-2xl">
        <div class="flex items-center justify-between border-b border-slate-800 pb-2.5">
            <span class="text-sm font-bold text-white flex items-center space-x-2">
                <span>🏮</span>
                <span>すべてのメニュー</span>
            </span>
            <button type="button" data-toggle="mobile-menu" class="text-slate-400 hover:text-white text-lg p-1 cursor-pointer">✕</button>
        </div>

        <!-- モバイル用 グローバルコンテキスト切替 -->
        @auth
        <div class="p-3 bg-slate-950/70 border border-slate-800 rounded-2xl space-y-2">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-bold text-slate-300">現在のコンテキスト</span>
                <div class="inline-flex items-center p-0.5 rounded-lg bg-slate-800 border border-slate-700">
                    <form action="{{ route('workspace-context.update') }}" method="POST" class="inline">
                        @csrf
                        <input type="hidden" name="changed_field" value="mode">
                        <input type="hidden" name="mode" value="planning">
                        <input type="hidden" name="current_url" value="{{ $currentUri }}">
                        <button type="submit" class="px-2 py-0.5 rounded text-[11px] font-bold {{ ! $isOps ? 'bg-indigo-600 text-white' : 'text-slate-300' }}">📋 準備</button>
                    </form>
                    <form action="{{ route('workspace-context.update') }}" method="POST" class="inline">
                        @csrf
                        <input type="hidden" name="changed_field" value="mode">
                        <input type="hidden" name="mode" value="operations">
                        <input type="hidden" name="current_url" value="{{ $currentUri }}">
                        <button type="submit" class="px-2 py-0.5 rounded text-[11px] font-bold {{ $isOps ? 'bg-emerald-600 text-white' : 'text-slate-300' }}">🟢 当日</button>
                    </form>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                @if($editions->isNotEmpty())
                <form action="{{ route('workspace-context.update') }}" method="POST">
                    @csrf
                    <input type="hidden" name="changed_field" value="edition">
                    <input type="hidden" name="current_url" value="{{ $currentUri }}">
                    <select name="festival_edition_id" data-auto-submit aria-label="モバイル回次選択"
                        class="w-full bg-slate-800 border border-slate-700 rounded-lg text-xs font-bold text-slate-100 py-1.5 px-2">
                        @foreach($editions as $ed)
                        <option value="{{ $ed->id }}" {{ $selectedEdition?->id === $ed->id ? 'selected' : '' }}>
                            🗓️ {{ $ed->year }}年{{ $ed->edition_number ? " 第{$ed->edition_number}回" : '' }}
                        </option>
                        @endforeach
                    </select>
                </form>
                @endif

                @if($activeTimetables->isNotEmpty() || $completedTimetables->isNotEmpty())
                <form action="{{ route('workspace-context.update') }}" method="POST">
                    @csrf
                    <input type="hidden" name="changed_field" value="timetable">
                    <input type="hidden" name="current_url" value="{{ $currentUri }}">
                    <select name="timetable_id" data-auto-submit aria-label="モバイル運行日選択"
                        class="w-full bg-slate-800 border border-slate-700 rounded-lg text-xs font-bold text-slate-100 py-1.5 px-2">
                        @foreach($activeTimetables as $tt)
                        <option value="{{ $tt->id }}" {{ $selectedTimetable?->id === $tt->id ? 'selected' : '' }}>
                            ⏱️ {{ $tt->target_date ? $tt->target_date->format('m/d') . ' ' : '' }}{{ $tt->name }}
                        </option>
                        @endforeach
                        @foreach($completedTimetables as $tt)
                        <option value="{{ $tt->id }}" {{ $selectedTimetable?->id === $tt->id ? 'selected' : '' }}>
                            📦 {{ $tt->target_date ? $tt->target_date->format('Y/m/d') . ' ' : '' }}{{ $tt->name }} (運行完了)
                        </option>
                        @endforeach
                    </select>
                </form>
                @endif
            </div>
        </div>
        @endauth

        <div class="space-y-3.5">
            <!-- 1. ホーム・司令塔 (2) -->
            <div>
                <div class="text-[11px] font-bold text-indigo-300 mb-1.5">🏠 ホーム・司令塔</div>
                <div class="grid grid-cols-2 gap-1.5 text-xs">
                    <a href="{{ route('dashboard') }}" class="col-span-2 p-2 bg-indigo-950/70 border border-indigo-700/60 rounded-xl flex items-center justify-between text-white">
                        <span class="flex items-center space-x-2 min-w-0">
                            <span class="text-base shrink-0">📊</span>
                            <span class="font-bold truncate">本部ダッシュボード</span>
                        </span>
                        <span class="text-[9px] text-emerald-400 font-mono font-bold shrink-0">{{ $nav->workspaceMode()->shortLabel() }}</span>
                    </a>
                    <a href="{{ route('calendar.index') }}" class="col-span-2 p-2 bg-slate-800/80 rounded-xl flex items-center space-x-2 text-slate-200 min-w-0">
                        <span class="text-base shrink-0">📅</span>
                        <span class="font-bold truncate">総合カレンダー・予定</span>
                    </a>
                </div>
            </div>

            <!-- 2. 運行・人員 (4) -->
            <div>
                <div class="text-[11px] font-bold text-slate-300 mb-1.5">⏱️ 運行・人員</div>
                <div class="grid grid-cols-2 gap-1.5 text-xs">
                    @if($selectedTimetable)
                    <a href="{{ route('timetable.index', ['timetable_id' => $selectedTimetable->id]) }}" class="p-2 bg-slate-800/80 rounded-xl flex items-center space-x-2 text-slate-200 min-w-0">
                        <span class="text-base shrink-0">⏱️</span>
                        <span class="font-bold truncate">当日進行表・帳票</span>
                    </a>
                    <a href="{{ route('timetables.tasks.index', $selectedTimetable) }}" class="p-2 bg-slate-800/80 rounded-xl flex items-center space-x-2 text-slate-200 min-w-0">
                        <span class="text-base shrink-0">📝</span>
                        <span class="font-bold truncate">タスク・担当班</span>
                    </a>
                    <a href="{{ route('timetables.assignments', $selectedTimetable) }}" class="p-2 bg-slate-800/80 rounded-xl flex items-center space-x-2 text-slate-200 min-w-0">
                        <span class="text-base shrink-0">🧑‍🤝‍🧑</span>
                        <span class="font-bold truncate">班別配置・応援</span>
                    </a>
                    @else
                    <div class="col-span-2 p-2 bg-slate-800/40 rounded-xl text-slate-500 opacity-60 cursor-not-allowed">
                        運行日程の登録が必要です（下の「開催回次・運行日程・権限」から登録してください）
                    </div>
                    @endif
                    <a href="{{ route('logistics.index', $editionQuery) }}" class="p-2 bg-slate-800/80 rounded-xl flex items-center space-x-2 text-slate-200 min-w-0">
                        <span class="text-base shrink-0">🚚</span>
                        <span class="font-bold truncate">搬入出管理</span>
                    </a>
                </div>
            </div>

            <!-- 3. ござ市・会場 (5) -->
            <div>
                <div class="text-[11px] font-bold text-orange-300 mb-1.5">🎪 ござ市・会場</div>
                <div class="grid grid-cols-2 gap-1.5 text-xs">
                    <a href="{{ route('goza.applications.index', $editionQuery) }}" class="p-2 bg-slate-800/80 rounded-xl flex items-center space-x-2 text-slate-200 min-w-0">
                        <span class="text-base shrink-0">📝</span>
                        <span class="font-bold truncate">申込・審査</span>
                    </a>
                    @if($selectedTimetable)
                    <a href="{{ route('timetables.booth-facility-masters.index', $selectedTimetable) }}" class="p-2 bg-slate-800/80 rounded-xl flex items-center space-x-2 text-slate-200 min-w-0">
                        <span class="text-base shrink-0">🗂️</span>
                        <span class="font-bold truncate">ブース・設備マスター</span>
                    </a>
                    @endif
                    <a href="{{ route('site-maps.index', $editionQuery) }}" class="p-2 bg-slate-800/80 rounded-xl flex items-center space-x-2 text-slate-200 min-w-0">
                        <span class="text-base shrink-0">🗺️</span>
                        <span class="font-bold truncate">白地図</span>
                    </a>
                    @if($selectedTimetable)
                    <a href="{{ route('timetables.goza.checkin.index', $selectedTimetable) }}" class="p-2 bg-slate-800/80 rounded-xl flex items-center space-x-2 text-slate-200 min-w-0">
                        <span class="text-base shrink-0">🧾</span>
                        <span class="font-bold truncate">当日受付・巡回・事案</span>
                    </a>
                    @endif
                    <a href="{{ route('goza.equipments.summary', $editionQuery) }}" class="p-2 bg-slate-800/80 rounded-xl flex items-center space-x-2 text-slate-200 min-w-0 {{ $selectedTimetable ? 'col-span-2' : '' }}">
                        <span class="text-base shrink-0">🧮</span>
                        <span class="font-bold truncate">備品集計・事後精算</span>
                    </a>
                </div>
            </div>

            <!-- 4. マスター・設定 (4) + ヘルプ -->
            <div class="space-y-2 pt-2 border-t border-slate-800">
                <div class="text-[11px] font-bold text-slate-400 mb-1.5">🗂️ マスター・設定</div>
                <div class="grid grid-cols-2 gap-1.5 text-xs">
                    <a href="{{ route('staff.index') }}" class="p-2 bg-slate-800/80 rounded-xl flex items-center space-x-2 text-slate-200 min-w-0">
                        <span class="text-base shrink-0">👷</span>
                        <span class="font-bold truncate">スタッフ・組織・班</span>
                    </a>
                    <a href="{{ route('vendors.index') }}" class="p-2 bg-slate-800/80 rounded-xl flex items-center space-x-2 text-slate-200 min-w-0">
                        <span class="text-base shrink-0">🏪</span>
                        <span class="font-bold truncate">出店者・料金設定</span>
                    </a>
                    <a href="{{ route('equipments.index') }}" class="p-2 bg-slate-800/80 rounded-xl flex items-center space-x-2 text-slate-200 min-w-0">
                        <span class="text-base shrink-0">📦</span>
                        <span class="font-bold truncate">機材・拠点・会場</span>
                    </a>
                    <a href="{{ route('festival-editions.index') }}" class="p-2 bg-slate-800/80 rounded-xl flex items-center space-x-2 text-slate-200 min-w-0">
                        <span class="text-base shrink-0">🗓️</span>
                        <span class="font-bold truncate">開催回次・運行日程・権限</span>
                    </a>
                    <a href="{{ route('manual.index') }}" class="p-2 bg-indigo-950/40 border border-indigo-700/50 rounded-xl flex items-center space-x-2 text-indigo-200 min-w-0">
                        <span class="text-base shrink-0">📖</span>
                        <span class="font-bold truncate">操作マニュアル</span>
                    </a>
                    <a href="{{ route('presentation.index') }}" class="p-2 bg-indigo-950/40 border border-indigo-700/50 rounded-xl flex items-center space-x-2 text-indigo-200 min-w-0">
                        <span class="text-base shrink-0">📽️</span>
                        <span class="font-bold truncate">幹事会プレゼン</span>
                    </a>
                    <a href="{{ route('staff.join') }}" target="_blank" class="col-span-2 p-2 bg-slate-800/80 rounded-xl flex items-center space-x-2 text-slate-200 min-w-0">
                        <span class="text-base shrink-0">🌐</span>
                        <span class="font-bold truncate">セルフ登録フォーム ↗</span>
                    </a>
                </div>

                <div class="pt-2">
                    <form action="{{ route('logout') }}" method="POST" class="w-full">
                        @csrf
                        <button type="submit" data-confirm="ログアウトしますか？" class="w-full p-2 bg-red-950/40 hover:bg-red-900/60 border border-red-800/50 rounded-xl flex items-center justify-center space-x-2 text-red-200 cursor-pointer text-xs font-bold">
                            <span>🚪</span>
                            <span>ログアウト</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>