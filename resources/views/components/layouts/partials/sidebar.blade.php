@php
    $selectedTimetable = $nav->selectedTimetable();
    $selectedEdition = $nav->selectedEdition();
    $editionQuery = $selectedEdition ? ['festival_edition_id' => $selectedEdition->id] : [];
    $isOps = $nav->isOperationsMode();
    $defaultCollapsed = $nav->shouldDefaultCollapseSidebar();
@endphp
<aside id="app-sidebar"
    aria-label="メインワークスペースナビゲーション"
    data-default-collapsed="{{ $defaultCollapsed ? '1' : '0' }}"
    class="hidden md:flex flex-col shrink-0 bg-slate-900 border-r border-slate-800 text-slate-200 sticky top-14 h-[calc(100vh-3.5rem)] transition-all duration-200 select-none print:hidden {{ $defaultCollapsed ? 'is-collapsed w-16' : 'w-60' }}">

    <!-- コンテキスト要約バー（展開時のみ表示） -->
    <div class="sidebar-expanded-only px-3 py-2.5 border-b border-slate-800/90 bg-slate-950/50 space-y-1">
        <div class="flex items-center justify-between text-[10px]">
            <span class="font-bold text-slate-400 uppercase tracking-wider">現在の作業対象</span>
            <span class="px-1.5 py-0.2 rounded font-bold border {{ $isOps ? 'bg-emerald-500/20 text-emerald-300 border-emerald-500/30' : 'bg-indigo-500/20 text-indigo-300 border-indigo-500/30' }}">
                {{ $nav->workspaceMode()->icon() }} {{ $nav->workspaceMode()->label() }}
            </span>
        </div>
        <div class="text-xs font-bold text-white truncate" title="{{ $selectedTimetable?->name ?? '運行日未登録' }}">
            {{ $selectedTimetable ? (($selectedTimetable->target_date ? $selectedTimetable->target_date->format('n/j ') : '') . $selectedTimetable->name) : '運行日程未登録' }}
        </div>
    </div>

    <!-- スクロール領域: 4ワークスペース -->
    <nav class="flex-1 overflow-y-auto px-2 py-3 space-y-4">

        <!-- 1. ホーム・司令塔 -->
        <div class="space-y-1">
            <div class="sidebar-section-title px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-400 flex items-center justify-between">
                <span>🏠 ホーム・司令塔</span>
                @if($isOps)
                    <span class="text-[9px] text-emerald-400 font-mono">当日</span>
                @endif
            </div>
            <div class="space-y-0.5">
                <a href="{{ route('dashboard') }}" title="本部ダッシュボード"
                    class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs font-bold transition {{ request()->routeIs('dashboard*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <span class="text-base shrink-0">📊</span>
                    <span class="sidebar-label truncate flex-1">本部ダッシュボード</span>
                    @if($isOps)
                        <span class="sidebar-label w-2 h-2 rounded-full bg-emerald-400 shrink-0" title="当日司令塔"></span>
                    @endif
                </a>
                <a href="{{ route('calendar.index') }}" title="総合カレンダー"
                    class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs font-medium transition {{ request()->routeIs('calendar.*') ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <span class="text-base shrink-0">📅</span>
                    <span class="sidebar-label truncate">総合カレンダー</span>
                </a>
                <a href="{{ route('schedules.index') }}" title="スケジュール管理"
                    class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs font-medium transition {{ request()->routeIs('schedules.*') ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <span class="text-base shrink-0">📋</span>
                    <span class="sidebar-label truncate">スケジュール管理</span>
                </a>
            </div>
        </div>

        <!-- 2. 運行・人員 -->
        <div class="space-y-1">
            <div class="sidebar-section-title px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-400 flex items-center justify-between">
                <span>⏱️ 運行・人員</span>
                <span class="text-[9px] text-indigo-300 font-mono">運行</span>
            </div>
            <div class="space-y-0.5">
                @if($selectedTimetable)
                    <a href="{{ route('timetables.show', $selectedTimetable) }}" title="運行詳細コックピット"
                        class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs font-medium transition {{ request()->routeIs('timetables.show') ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <span class="text-base shrink-0">🎛️</span>
                        <span class="sidebar-label truncate">運行詳細・帳票ハブ</span>
                    </a>
                    <a href="{{ route('timetable.index', ['timetable_id' => $selectedTimetable->id]) }}" title="当日進行表マトリクス"
                        class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs font-medium transition {{ request()->routeIs('timetable.index') ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <span class="text-base shrink-0">⏱️</span>
                        <span class="sidebar-label truncate flex-1">当日進行表</span>
                        @if($isOps)
                            <span class="sidebar-label w-2 h-2 rounded-full bg-emerald-400 shrink-0"></span>
                        @endif
                    </a>
                    <a href="{{ route('timetables.staff-timeline', $selectedTimetable) }}" title="スタッフタイムライン"
                        class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs font-medium transition {{ request()->routeIs('timetables.staff-timeline') ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <span class="text-base shrink-0">👥</span>
                        <span class="sidebar-label truncate">スタッフタイムライン</span>
                    </a>
                    <a href="{{ route('timetables.lane-timeline', $selectedTimetable) }}" title="班別タイムライン"
                        class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs font-medium transition {{ request()->routeIs('timetables.lane-timeline') ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <span class="text-base shrink-0">📊</span>
                        <span class="sidebar-label truncate">班別タイムライン</span>
                    </a>
                    <a href="{{ route('timetables.lanes.index', $selectedTimetable) }}" title="担当班編成"
                        class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs font-medium transition {{ request()->routeIs('timetables.lanes.*') ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <span class="text-base shrink-0">🏷️</span>
                        <span class="sidebar-label truncate">担当班編成</span>
                    </a>
                    <a href="{{ route('timetables.tasks.index', $selectedTimetable) }}" title="タスク計画"
                        class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs font-medium transition {{ request()->routeIs('timetables.tasks.*') || request()->routeIs('timetable-tasks.*') ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <span class="text-base shrink-0">📝</span>
                        <span class="sidebar-label truncate">タスク計画</span>
                    </a>
                    <a href="{{ route('timetables.assignments', $selectedTimetable) }}" title="人員事前配置"
                        class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs font-medium transition {{ request()->routeIs('timetables.assignments') || request()->routeIs('assignments.*') ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <span class="text-base shrink-0">🧑‍🤝‍🧑</span>
                        <span class="sidebar-label truncate">人員事前配置</span>
                    </a>
                    <a href="{{ route('timetables.logistics.index', $selectedTimetable) }}" title="搬出入計画"
                        class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs font-medium transition {{ $nav->isLogisticsPlansActive() ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <span class="text-base shrink-0">🚚</span>
                        <span class="sidebar-label truncate">搬出入計画</span>
                    </a>
                    <a href="{{ route('timetables.logistics-timeline', $selectedTimetable) }}" title="搬出入タイムライン"
                        class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs font-medium transition {{ $nav->isLogisticsTimelineActive() ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <span class="text-base shrink-0">📦</span>
                        <span class="sidebar-label truncate">搬出入タイムライン</span>
                    </a>
                @else
                    <div class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs text-slate-500 opacity-50 cursor-not-allowed" title="運行日程の登録が必要です">
                        <span class="text-base shrink-0 grayscale">🏷️</span>
                        <span class="sidebar-label truncate">担当班編成</span>
                    </div>
                    <div class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs text-slate-500 opacity-50 cursor-not-allowed" title="運行日程の登録が必要です">
                        <span class="text-base shrink-0 grayscale">📝</span>
                        <span class="sidebar-label truncate">タスク計画</span>
                    </div>
                    <div class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs text-slate-500 opacity-50 cursor-not-allowed" title="運行日程の登録が必要です">
                        <span class="text-base shrink-0 grayscale">👥</span>
                        <span class="sidebar-label truncate">人員事前配置</span>
                    </div>
                    <div class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs text-slate-500 opacity-50 cursor-not-allowed" title="運行日程の登録が必要です">
                        <span class="text-base shrink-0 grayscale">🚚</span>
                        <span class="sidebar-label truncate">搬出入計画</span>
                    </div>
                    <div class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs text-slate-500 opacity-50 cursor-not-allowed" title="運行日程の登録が必要です">
                        <span class="text-base shrink-0 grayscale">📦</span>
                        <span class="sidebar-label truncate">搬出入タイムライン</span>
                    </div>
                @endif
            </div>
        </div>

        <!-- 3. ござ市・会場 -->
        <div class="space-y-1">
            <div class="sidebar-section-title px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-400 flex items-center justify-between">
                <span>🎪 ござ市・会場</span>
                <span class="text-[9px] text-orange-300 font-mono">出店/図面</span>
            </div>
            <div class="space-y-0.5">
                <a href="{{ route('goza.applications.index', $editionQuery) }}" title="申込一覧・審査・抽選"
                    class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs font-medium transition {{ request()->routeIs('goza.applications.index') ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <span class="text-base shrink-0">📝</span>
                    <span class="sidebar-label truncate">申込一覧・審査</span>
                </a>
                @can('import', App\Models\GozaApplication::class)
                <a href="{{ route('goza.applications.import') }}" title="Web申込28項目CSVインポート"
                    class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs font-medium transition {{ request()->routeIs('goza.applications.import*') ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <span class="text-base shrink-0">📤</span>
                    <span class="sidebar-label truncate">Web申込CSVインポート</span>
                </a>
                @endcan

                @if($selectedTimetable)
                    <a href="{{ route('timetables.layouts.index', $selectedTimetable) }}" title="配置計画・コマ割り"
                        class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs font-medium transition {{ request()->routeIs('timetables.layouts.*') ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <span class="text-base shrink-0">🗺️</span>
                        <span class="sidebar-label truncate">配置計画・一覧</span>
                    </a>
                    <a href="{{ route('timetables.site-maps.editor', $selectedTimetable) }}" title="白地図エディタ (A3 1/400)"
                        class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs font-medium transition {{ request()->routeIs('timetables.site-maps.*') ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <span class="text-base shrink-0">🎨</span>
                        <span class="sidebar-label truncate">白地図エディタ</span>
                    </a>
                    <a href="{{ route('timetables.cone-maps.editor', $selectedTimetable) }}" title="カラーコーン配置エディタ"
                        class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs font-medium transition {{ request()->routeIs('timetables.cone-maps.*') ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <span class="text-base shrink-0">🔺</span>
                        <span class="sidebar-label truncate">カラーコーン配置</span>
                    </a>
                    <a href="{{ route('timetables.goza.extinguishers.index', $selectedTimetable) }}" title="区画配置＆消火器算定"
                        class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs font-medium transition {{ request()->routeIs('timetables.goza.extinguishers.*') ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <span class="text-base shrink-0">🧯</span>
                        <span class="sidebar-label truncate">消火器算定・制約</span>
                    </a>
                    <a href="{{ route('timetables.goza.checkin.index', $selectedTimetable) }}" title="当日受付・集金・貸出返却"
                        class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs font-medium transition {{ request()->routeIs('timetables.goza.checkin.*') ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <span class="text-base shrink-0">🧾</span>
                        <span class="sidebar-label truncate flex-1">当日受付・集金</span>
                        @if($isOps)
                            <span class="sidebar-label w-2 h-2 rounded-full bg-emerald-400 shrink-0"></span>
                        @endif
                    </a>
                    <a href="{{ route('timetables.goza.setup-patrol.index', $selectedTimetable) }}" title="設営巡回＆消火器持参配布"
                        class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs font-medium transition {{ request()->routeIs('timetables.goza.setup-patrol.*') ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <span class="text-base shrink-0">🦺</span>
                        <span class="sidebar-label truncate flex-1">設営巡回・消火器</span>
                        @if($isOps)
                            <span class="sidebar-label w-2 h-2 rounded-full bg-emerald-400 shrink-0"></span>
                        @endif
                    </a>
                    <a href="{{ route('timetables.goza.incidents.index', $selectedTimetable) }}" title="現場インシデント記録"
                        class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs font-medium transition {{ request()->routeIs('timetables.goza.incidents.*') ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <span class="text-base shrink-0">🚨</span>
                        <span class="sidebar-label truncate">インシデント記録</span>
                    </a>
                @endif

                <a href="{{ route('goza.equipments.summary', $editionQuery) }}" title="貸出備品集計・発注・搬出"
                    class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs font-medium transition {{ request()->routeIs('goza.equipments.*') ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <span class="text-base shrink-0">🧮</span>
                    <span class="sidebar-label truncate">貸出備品集計・発注</span>
                </a>
                <a href="{{ route('goza.settlement.index', $editionQuery) }}" title="事後精算＆年度評価確定"
                    class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs font-medium transition {{ request()->routeIs('goza.settlement.*') ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <span class="text-base shrink-0">💹</span>
                    <span class="sidebar-label truncate">事後精算・評価</span>
                </a>
            </div>
        </div>

        <!-- 4. リソース・設定 -->
        <div class="space-y-1">
            <div class="sidebar-section-title px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-400 flex items-center justify-between">
                <span>🗂️ リソース・設定</span>
                <span class="text-[9px] text-amber-300 font-mono">基盤</span>
            </div>
            <div class="space-y-0.5">
                <a href="{{ route('staff.index') }}" title="スタッフ名簿・QR名札"
                    class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs font-medium transition {{ request()->routeIs('staff.*') ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <span class="text-base shrink-0">👷</span>
                    <span class="sidebar-label truncate">スタッフ名簿</span>
                </a>
                <a href="{{ route('organizations.index') }}" title="組織管理・組織図"
                    class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs font-medium transition {{ request()->routeIs('organizations.*') ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <span class="text-base shrink-0">🏛️</span>
                    <span class="sidebar-label truncate">組織管理</span>
                </a>
                <a href="{{ route('lanes.index') }}" title="担当班マスター"
                    class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs font-medium transition {{ request()->routeIs('lanes.*') ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <span class="text-base shrink-0">🏷️</span>
                    <span class="sidebar-label truncate">担当班マスター</span>
                </a>
                <a href="{{ route('vendors.index') }}" title="出展・出店者マスター"
                    class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs font-medium transition {{ request()->routeIs('vendors.*') ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <span class="text-base shrink-0">🏪</span>
                    <span class="sidebar-label truncate">出展・出店者マスター</span>
                </a>
                <a href="{{ route('equipments.index') }}" title="機材・備品一覧"
                    class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs font-medium transition {{ request()->routeIs('equipments.*') ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <span class="text-base shrink-0">📦</span>
                    <span class="sidebar-label truncate">機材・備品一覧</span>
                </a>
                <a href="{{ route('equipment-patterns.index') }}" title="搬出入パターン"
                    class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs font-medium transition {{ request()->routeIs('equipment-patterns.*') ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <span class="text-base shrink-0">🧩</span>
                    <span class="sidebar-label truncate">搬出入パターン</span>
                </a>
                <a href="{{ route('locations.index') }}" title="拠点マスター"
                    class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs font-medium transition {{ request()->routeIs('locations.*') ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <span class="text-base shrink-0">📍</span>
                    <span class="sidebar-label truncate">拠点マスター</span>
                </a>
                <a href="{{ route('location-types.index') }}" title="拠点タイプ管理"
                    class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs font-medium transition {{ request()->routeIs('location-types.*') ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <span class="text-base shrink-0">🏢</span>
                    <span class="sidebar-label truncate">拠点タイプ管理</span>
                </a>
                <a href="{{ route('layout-areas.index') }}" title="会場エリアマスター"
                    class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs font-medium transition {{ request()->routeIs('layout-areas.*') ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <span class="text-base shrink-0">📐</span>
                    <span class="sidebar-label truncate">会場エリアマスター</span>
                </a>
                <a href="{{ route('site-base-maps.index') }}" title="白地図マスター"
                    class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs font-medium transition {{ request()->routeIs('site-base-maps.*') ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <span class="text-base shrink-0">🗾</span>
                    <span class="sidebar-label truncate">白地図マスター</span>
                </a>

                <div class="border-t border-slate-800/90 my-1.5"></div>

                <a href="{{ route('festival-editions.index') }}" title="開催回次管理"
                    class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs font-medium transition {{ request()->routeIs('festival-editions.*') ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <span class="text-base shrink-0">🗓️</span>
                    <span class="sidebar-label truncate">開催回次管理</span>
                </a>
                <a href="{{ route('timetables.index') }}" title="運行日程管理"
                    class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs font-medium transition {{ request()->routeIs('timetables.index') ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <span class="text-base shrink-0">📆</span>
                    <span class="sidebar-label truncate">運行日程管理</span>
                </a>
                @can('viewAny', App\Models\GozaFeeMaster::class)
                <a href="{{ route('goza.pricing.index') }}" title="料金・貸出単価設定"
                    class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs font-medium transition {{ request()->routeIs('goza.pricing.*') ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <span class="text-base shrink-0">💴</span>
                    <span class="sidebar-label truncate">料金・貸出単価設定</span>
                </a>
                @endcan
                @can('viewAny', App\Models\User::class)
                <a href="{{ route('users.index') }}" title="ユーザー管理"
                    class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs font-medium transition {{ request()->routeIs('users.*') ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <span class="text-base shrink-0">🔐</span>
                    <span class="sidebar-label truncate">ユーザー管理</span>
                </a>
                @endcan
                <a href="{{ route('manual.index') }}" title="操作マニュアル"
                    class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs font-medium transition {{ request()->routeIs('manual.*') ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <span class="text-base shrink-0">📖</span>
                    <span class="sidebar-label truncate">操作マニュアル</span>
                </a>
                <a href="{{ route('presentation.index') }}" title="幹事会プレゼン"
                    class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs font-medium transition {{ request()->routeIs('presentation.*') ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <span class="text-base shrink-0">📽️</span>
                    <span class="sidebar-label truncate">幹事会プレゼン</span>
                </a>
                <a href="{{ route('staff.join') }}" target="_blank" title="セルフ登録フォーム（公開ページ）"
                    class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs font-medium transition text-slate-300 hover:bg-slate-800 hover:text-white">
                    <span class="text-base shrink-0">🌐</span>
                    <span class="sidebar-label truncate flex-1">セルフ登録フォーム</span>
                    <span class="sidebar-label text-[10px] text-slate-400">↗</span>
                </a>
            </div>
        </div>
    </nav>

    <!-- 下部: Webセルフ登録受付カード（展開時のみ表示） -->
    <div class="sidebar-expanded-only p-2 border-t border-slate-800/90">
        @include('components.layouts.partials.self-registration-card', [
            'cardTitle' => 'Webセルフ登録受付',
            'wrapperClass' => '',
        ])
    </div>
</aside>
