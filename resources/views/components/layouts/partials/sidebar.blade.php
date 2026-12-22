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

    <!-- スクロール領域: 4ワークスペース（15大分類） -->
    <nav class="flex-1 overflow-y-auto px-2 py-3 space-y-4">

        <!-- 1. ホーム・司令塔 (2) -->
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
                <a href="{{ route('calendar.index') }}" title="総合カレンダー・予定"
                    class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs font-medium transition {{ request()->routeIs('calendar.*', 'schedules.*') ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <span class="text-base shrink-0">📅</span>
                    <span class="sidebar-label truncate">総合カレンダー・予定</span>
                </a>
            </div>
        </div>

        <!-- 2. 運行・人員 (4) -->
        <div class="space-y-1">
            <div class="sidebar-section-title px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-400 flex items-center justify-between">
                <span>⏱️ 運行・人員</span>
                <span class="text-[9px] text-indigo-300 font-mono">運行</span>
            </div>
            <div class="space-y-0.5">
                <a href="{{ route('tasks.index') }}" title="タスク管理（タスクグループ・日時ベース作業計画）"
                    class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs font-medium transition {{ $nav->isTasksGroupActive() ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <span class="text-base shrink-0">📝</span>
                    <span class="sidebar-label truncate">タスク管理</span>
                </a>
                @if($selectedTimetable)
                    <a href="{{ route('timetable.index', ['timetable_id' => $selectedTimetable->id]) }}" title="当日進行表・帳票"
                        class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs font-medium transition {{ $nav->isMatrixGroupActive() ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <span class="text-base shrink-0">⏱️</span>
                        <span class="sidebar-label truncate flex-1">当日進行表・帳票</span>
                        @if($isOps)
                            <span class="sidebar-label w-2 h-2 rounded-full bg-emerald-400 shrink-0"></span>
                        @endif
                    </a>
                    <a href="{{ route('timetables.lanes.index', $selectedTimetable) }}" title="運行日別 担当班編成"
                        class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs font-medium transition {{ $nav->isLanesGroupActive() ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <span class="text-base shrink-0">🏷️</span>
                        <span class="sidebar-label truncate">担当班編成</span>
                    </a>
                    <a href="{{ route('timetables.assignments', $selectedTimetable) }}" title="班別固定配置・本部応援管理"
                        class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs font-medium transition {{ $nav->isAssignmentsGroupActive() ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <span class="text-base shrink-0">🧑‍🤝‍🧑</span>
                        <span class="sidebar-label truncate">班別配置・応援</span>
                    </a>
                @else
                    <div class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs text-slate-500 opacity-50 cursor-not-allowed" title="選択中の開催回次に運行日程の登録が必要です">
                        <span class="text-base shrink-0 grayscale">⏱️</span>
                        <span class="sidebar-label truncate">当日進行表・帳票</span>
                    </div>
                    <div class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs text-slate-500 opacity-50 cursor-not-allowed" title="選択中の開催回次に運行日程の登録が必要です">
                        <span class="text-base shrink-0 grayscale">🏷️</span>
                        <span class="sidebar-label truncate">担当班編成</span>
                    </div>
                    <div class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs text-slate-500 opacity-50 cursor-not-allowed" title="選択中の開催回次に運行日程の登録が必要です">
                        <span class="text-base shrink-0 grayscale">🧑‍🤝‍🧑</span>
                        <span class="sidebar-label truncate">班別配置・応援</span>
                    </div>
                @endif
                <a href="{{ route('logistics.index', $editionQuery) }}" title="搬入出管理（ボード／タイムライン／機材・拠点別逆引き）"
                    class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs font-medium transition {{ $nav->isLogisticsGroupActive() ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <span class="text-base shrink-0">🚚</span>
                    <span class="sidebar-label truncate">搬入出管理</span>
                </a>
            </div>
        </div>

        <!-- 3. ござ市・会場 (5) -->
        <div class="space-y-1">
            <div class="sidebar-section-title px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-400 flex items-center justify-between">
                <span>🎪 ござ市・会場</span>
                <span class="text-[9px] text-orange-300 font-mono">出店/図面</span>
            </div>
            <div class="space-y-0.5">
                <a href="{{ route('goza.applications.index', $editionQuery) }}" title="申込・審査（申込一覧／Web申込CSVインポート）"
                    class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs font-medium transition {{ request()->routeIs('goza.applications.*') ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <span class="text-base shrink-0">📝</span>
                    <span class="sidebar-label truncate">申込・審査</span>
                </a>

                <a href="{{ route('goza.roster.index', $editionQuery) }}" title="出店・機材・料金一覧（名簿・貸出機材数量・料金サマリー・PDF出力）"
                    class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs font-medium transition {{ $nav->isGozaRosterGroupActive() ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <span class="text-base shrink-0">📋</span>
                    <span class="sidebar-label truncate">出店・機材・料金一覧</span>
                </a>

                <a href="{{ route('booth-facility-masters.index', $editionQuery) }}" title="ブース・設備マスター台帳"
                    class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs font-medium transition {{ $nav->isBoothFacilityMastersGroupActive() ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <span class="text-base shrink-0">🗂️</span>
                    <span class="sidebar-label truncate">ブース・設備マスター</span>
                </a>

                <a href="{{ route('site-maps.index', $editionQuery) }}" title="白地図（ブース配置・カラーコーン・搬入搬出経路）"
                    class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs font-medium transition {{ $nav->isMapsGroupActive() ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <span class="text-base shrink-0">🗺️</span>
                    <span class="sidebar-label truncate">白地図</span>
                </a>

                <a href="{{ route('visitor-maps.index', $editionQuery) }}" title="宿場まつり来場者向けマップ（PDF作成・編集・プレビュー）"
                    class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs font-medium transition {{ $nav->isVisitorMapsGroupActive() ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <span class="text-base shrink-0">🗾</span>
                    <span class="sidebar-label truncate">来場者マップ</span>
                </a>

                <a href="{{ route('goza.checkin.index', $editionQuery) }}" title="当日受付・事案"
                    class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs font-medium transition {{ $nav->isGozaOpsGroupActive() ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <span class="text-base shrink-0">🧾</span>
                    <span class="sidebar-label truncate flex-1">当日受付・事案</span>
                    @if($isOps)
                        <span class="sidebar-label w-2 h-2 rounded-full bg-emerald-400 shrink-0"></span>
                    @endif
                </a>

                <a href="{{ route('goza.settlement.index', $editionQuery) }}" title="事後精算・評価確定"
                    class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs font-medium transition {{ $nav->isGozaSummaryGroupActive() ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <span class="text-base shrink-0">📊</span>
                    <span class="sidebar-label truncate">事後精算・評価確定</span>
                </a>
            </div>
        </div>

        <!-- 4. マスター・設定 (4) -->
        <div class="space-y-1">
            <div class="sidebar-section-title px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-400 flex items-center justify-between">
                <span>🗂️ マスター・設定</span>
                <span class="text-[9px] text-amber-300 font-mono">基盤</span>
            </div>
            <div class="space-y-0.5">
                <a href="{{ route('staff.index') }}" title="スタッフ・組織・担当班マスター"
                    class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs font-medium transition {{ $nav->isStaffMasterGroupActive() ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <span class="text-base shrink-0">👷</span>
                    <span class="sidebar-label truncate">スタッフ・組織・班</span>
                </a>
                <a href="{{ route('vendors.index') }}" title="出展・出店者／料金・貸出単価設定"
                    class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs font-medium transition {{ $nav->isVendorMasterGroupActive() ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <span class="text-base shrink-0">🏪</span>
                    <span class="sidebar-label truncate">出店者・料金設定</span>
                </a>
                <a href="{{ route('equipments.index') }}" title="機材・拠点・エリア・白地図マスター"
                    class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs font-medium transition {{ $nav->isAssetMasterGroupActive() ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <span class="text-base shrink-0">📦</span>
                    <span class="sidebar-label truncate">機材・拠点・会場</span>
                </a>
                <a href="{{ route('festival-editions.index') }}" title="開催回次・運行日程・ユーザー管理"
                    class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs font-medium transition {{ $nav->isSystemMasterGroupActive() ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <span class="text-base shrink-0">🗓️</span>
                    <span class="sidebar-label truncate">開催回次・運行日程・権限</span>
                </a>
            </div>
        </div>
    </nav>
</aside>