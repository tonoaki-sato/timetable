<x-layouts.app title="総合カレンダー">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3.5 space-y-3.5">

        <!-- 1. ヘッダーエリア -->
        <x-page-header
            title="総合カレンダー"
            icon="📅"
            description="締切・準備タスク・会議・本番運行日をカレンダーで俯瞰します。">
            <x-slot:breadcrumbs>
                <span class="text-slate-700 font-bold truncate">📅 総合カレンダー</span>
            </x-slot:breadcrumbs>

            <x-slot:actions>
                @can('create', App\Models\Schedule::class)
                <x-ui.button variant="header-action" data-action="open-new-event-modal">
                    <span>➕</span>
                    <span>新規予定を登録</span>
                </x-ui.button>
                @endcan
            </x-slot:actions>
        </x-page-header>

        <x-section-tabs
            label="予定・カレンダーセクション"
            active="calendar"
            :tabs="[
            ['key' => 'calendar', 'label' => '総合カレンダー', 'icon' => '📅', 'url' => route('calendar.index')],
            ['key' => 'schedules', 'label' => 'スケジュール管理', 'icon' => '📋', 'url' => route('schedules.index')],
        ]" />

        <!-- 2. 検索・絞り込みフォーム -->
        <div class="bg-slate-50 p-3 rounded-xl border border-slate-200 shadow-2xs">
            <form method="GET" action="{{ route('calendar.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                <input type="hidden" name="year" value="{{ $selectedYear }}">
                <input type="hidden" name="month" value="{{ $currentMonth ?? 4 }}">

                <!-- キーワード -->
                <div>
                    <label for="search" class="block text-[11px] font-bold text-slate-600 mb-1">フリーワード</label>
                    <input type="text" id="search" name="search" value="{{ request('search') }}"
                        placeholder="予定名・場所・担当者等"
                        class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>

                <!-- カテゴリ -->
                <div>
                    <label for="category" class="block text-[11px] font-bold text-slate-600 mb-1">区分（カテゴリ）</label>
                    <select id="category" name="category" class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        <option value="">すべての区分</option>
                        @foreach($categories as $key => $label)
                        <option value="{{ $key }}" {{ request('category') === $key ? 'selected' : '' }}>
                            {{ $label }}
                        </option>
                        @endforeach
                    </select>
                </div>

                <!-- ステータス -->
                <div>
                    <label for="status" class="block text-[11px] font-bold text-slate-600 mb-1">ステータス</label>
                    <select id="status" name="status" class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        <option value="">すべてのステータス</option>
                        @foreach($statuses as $key => $label)
                        <option value="{{ $key }}" {{ request('status') === $key ? 'selected' : '' }}>
                            {{ $label }}
                        </option>
                        @endforeach
                    </select>
                </div>

                <!-- 担当者 -->
                <div>
                    <label for="staff_id" class="block text-[11px] font-bold text-slate-600 mb-1">担当者・主催者</label>
                    <select id="staff_id" name="staff_id" class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        <option value="">すべての担当者</option>
                        @foreach($staffs as $staff)
                        <option value="{{ $staff->id }}" {{ (string) request('staff_id') === (string) $staff->id ? 'selected' : '' }}>
                            {{ $staff->name }}
                        </option>
                        @endforeach
                    </select>
                </div>

                <!-- 検索 & リセットボタン -->
                <div class="flex items-end space-x-2">
                    <button type="submit" class="flex-1 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-xs font-bold transition cursor-pointer">
                        🔍 絞り込み
                    </button>
                    <a href="{{ route('calendar.index', ['year' => $selectedYear, 'month' => $currentMonth ?? 4]) }}"
                        class="px-3 py-2 bg-white border border-slate-300 hover:bg-slate-100 text-slate-600 rounded-lg text-xs font-medium transition text-center">
                        リセット
                    </a>
                </div>
            </form>
        </div>

        <!-- 3. 月ナビゲーション & カレンダーヘッダー -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="p-4 sm:p-5 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-slate-50/60">
                <!-- 月送りナビゲーション -->
                <div class="flex items-center space-x-2">
                    <a href="{{ route('calendar.index', array_merge(request()->except('month', 'year'), ['year' => $prevYear, 'month' => $prevMonth])) }}"
                        class="p-2 bg-white hover:bg-slate-100 border border-slate-200 rounded-lg text-slate-700 text-xs font-bold transition shadow-xs flex items-center space-x-1"
                        title="前月へ">
                        <span>◀</span>
                        <span class="hidden sm:inline">{{ $prevMonth }}月</span>
                    </a>

                    <div class="px-4 py-1.5 bg-white border border-slate-200 rounded-xl shadow-xs text-center min-w-[150px]">
                        <span class="text-sm sm:text-base font-black text-slate-900 font-mono">
                            {{ $currentYear }}年 {{ $currentMonth }}月
                        </span>
                    </div>

                    <a href="{{ route('calendar.index', array_merge(request()->except('month', 'year'), ['year' => $nextYear, 'month' => $nextMonth])) }}"
                        class="p-2 bg-white hover:bg-slate-100 border border-slate-200 rounded-lg text-slate-700 text-xs font-bold transition shadow-xs flex items-center space-x-1"
                        title="翌月へ">
                        <span class="hidden sm:inline">{{ $nextMonth }}月</span>
                        <span>▶</span>
                    </a>

                    <a href="{{ route('calendar.index', array_merge(request()->except('month', 'year'), ['year' => now()->year, 'month' => now()->month])) }}"
                        class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 rounded-lg text-xs font-bold transition">
                        今月
                    </a>
                </div>

                <!-- 年度セレクター -->
                <div class="flex items-center space-x-1.5 overflow-x-auto pb-1 sm:pb-0">
                    <span class="text-[11px] font-bold text-slate-500 mr-1 whitespace-nowrap">年度:</span>
                    @foreach($availableYears as $year)
                    <a href="{{ route('calendar.index', array_merge(request()->except('year'), ['year' => $year, 'month' => $currentMonth])) }}"
                        class="px-2.5 py-1 rounded-lg text-xs font-bold transition whitespace-nowrap {{ (int)$selectedYear === (int)$year ? 'bg-slate-900 text-white shadow-xs' : 'bg-white text-slate-600 hover:bg-slate-100 border border-slate-200' }}">
                        {{ $year }}
                    </a>
                    @endforeach
                </div>
            </div>

            <!-- 4. カレンダー曜日ヘッダー (日〜土) -->
            <div class="grid grid-cols-7 border-b border-slate-200 bg-slate-100/90 text-center text-xs font-bold text-slate-700 select-none">
                <div class="py-2.5 text-red-600 bg-red-50/40">日 (Sun)</div>
                <div class="py-2.5">月 (Mon)</div>
                <div class="py-2.5">火 (Tue)</div>
                <div class="py-2.5">水 (Wed)</div>
                <div class="py-2.5">木 (Thu)</div>
                <div class="py-2.5">金 (Fri)</div>
                <div class="py-2.5 text-blue-600 bg-blue-50/40">土 (Sat)</div>
            </div>

            <!-- 5. カレンダーマス目グリッド -->
            <div class="divide-y divide-slate-200 bg-white">
                @foreach($calendarWeeks as $week)
                <div class="calendar-week relative min-h-[120px] sm:min-h-[140px] flex flex-col">
                    <!-- 背面レイヤー（曜日縦罫線・当月外背景・本日ハイライト） -->
                    <div class="pointer-events-none absolute inset-0 grid grid-cols-7 divide-x divide-slate-200">
                        @foreach($week['days'] as $day)
                        <div class="{{ !$day['isCurrentMonth'] ? 'bg-slate-50/70' : 'bg-white' }} {{ $day['isToday'] ? 'ring-2 ring-indigo-500 ring-inset bg-indigo-50/20' : '' }}"></div>
                        @endforeach
                    </div>

                    <!-- 日付ヘッダー行 -->
                    <div class="relative z-10 grid grid-cols-7">
                        @foreach($week['days'] as $day)
                        <div data-date="{{ $day['date'] }}"
                            class="calendar-cell px-2 pt-1.5 pb-1 flex items-center justify-between group {{ !$day['isCurrentMonth'] ? 'opacity-60' : '' }}">
                            <span class="text-xs font-bold font-mono {{ $day['isToday'] ? 'w-6 h-6 rounded-full bg-indigo-600 text-white flex items-center justify-center font-bold shadow-xs' : ($day['dayOfWeek'] === 0 ? 'text-red-600' : ($day['dayOfWeek'] === 6 ? 'text-blue-600' : 'text-slate-800')) }}">
                                {{ $day['day'] }}
                            </span>

                            <button type="button"
                                data-date="{{ $day['date'] }}"
                                title="{{ $day['date'] }}に新しい予定を追加"
                                class="add-event-cell-btn opacity-40 group-hover:opacity-100 hover:opacity-100 p-1 text-slate-400 hover:text-indigo-600 hover:bg-slate-100 rounded text-[11px] transition cursor-pointer">
                                ➕
                            </button>
                        </div>
                        @endforeach
                    </div>

                    <!-- 複数日期間バー層（日付を貫く連結スパンバー・タイトルのみ表示） -->
                    @if(!empty($week['spanLanes']))
                    <div class="relative z-10 space-y-1 pb-1">
                        @foreach($week['spanLanes'] as $lane)
                        <div class="calendar-span-lane grid grid-cols-7 items-center">
                            @foreach($lane as $bar)
                            <div data-event-id="{{ $bar['id'] }}"
                                data-event-source="{{ $bar['source'] }}"
                                data-event-json="{{ json_encode($bar['event'], JSON_UNESCAPED_UNICODE) }}"
                                class="calendar-span-bar event-pill row-start-1 {{ $bar['col_start_class'] }} {{ $bar['col_span_class'] }} {{ $bar['rounding_class'] }} border-y cursor-pointer px-2 py-0.5 text-[11px] font-bold transition shadow-2xs hover:shadow-sm select-none leading-tight truncate {{ $bar['badge_class'] }}"
                                title="{{ $bar['title'] }}">
                                {{ $bar['title'] }}
                            </div>
                            @endforeach
                        </div>
                        @endforeach
                    </div>
                    @endif

                    <!-- 単日イベント層（タイトルのみ表示） -->
                    <div class="relative z-10 grid grid-cols-7 flex-1">
                        @foreach($week['days'] as $day)
                        <div data-date="{{ $day['date'] }}"
                            class="px-1.5 pb-2 pt-0.5 space-y-1 min-w-0 {{ !$day['isCurrentMonth'] ? 'opacity-60' : '' }}">
                            @foreach($day['events'] as $event)
                            <div data-event-id="{{ $event['id'] }}"
                                data-event-source="{{ $event['source'] }}"
                                data-event-json="{{ json_encode($event, JSON_UNESCAPED_UNICODE) }}"
                                class="event-pill cursor-pointer px-1.5 py-1 rounded-md border text-[11px] font-bold transition shadow-2xs hover:shadow-sm select-none leading-tight truncate {{ $event['badge_class'] }}"
                                title="{{ $event['title'] }}">
                                {{ $event['title'] }}
                            </div>
                            @endforeach
                        </div>
                        @endforeach
                    </div>
                </div>
                @endforeach
            </div>
        </div>

    </div>

    @include('schedules._form_modal', [
        'defaultDate' => sprintf('%04d-%02d-01', $currentYear, $currentMonth),
    ])

    <!-- ========================================== -->
    <!-- 7. 予定詳細 & クイック編集モーダル         -->
    <!-- ========================================== -->
    <div id="eventDetailModal" class="hidden fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="detailTitle">
        <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs transition-opacity" data-action="close-event-detail-modal"></div>

        <div class="flex min-h-full items-center justify-center p-4">
            <div class="relative w-full max-w-lg bg-white rounded-2xl shadow-xl border border-slate-200 overflow-hidden z-10">
                <!-- ヘッダー -->
                <div class="px-6 py-4 bg-slate-900 text-white flex items-center justify-between">
                    <div class="flex items-center space-x-2">
                        <span id="detailIcon" class="text-xl">📅</span>
                        <span id="detailCategoryLabel" class="px-2 py-0.5 rounded text-[11px] font-bold bg-indigo-600/80">予定</span>
                    </div>
                    <button type="button" data-action="close-event-detail-modal" class="text-slate-400 hover:text-white transition text-lg cursor-pointer">✕</button>
                </div>

                <!-- コンテンツ -->
                <div class="p-6 space-y-4">
                    <div>
                        <h2 id="detailTitle" class="text-xl font-bold text-slate-900">タイトル</h2>
                        <div class="flex items-center space-x-3 mt-1 text-xs text-slate-500 font-mono">
                            <span id="detailDatetime">2026/04/10</span>
                            <span id="detailLocation">📍 コミュニティルーム</span>
                        </div>
                    </div>

                    <!-- 主催者・担当者セクション（未設定時のクイック設定UI） -->
                    <div id="detailHostSection" class="p-3.5 bg-slate-50 rounded-xl border border-slate-200">
                        <div class="text-[11px] font-bold text-slate-500 mb-1">👤 主催者・担当スタッフ</div>
                        <div id="detailAssignedStaff" class="text-xs font-bold text-slate-800">未設定</div>

                        <!-- 主催者が未設定の場合に表示するクイック割り当てフォーム -->
                        <div id="quickAssignHostContainer" class="hidden mt-2 pt-2 border-t border-slate-200">
                            <div class="flex items-center space-x-2">
                                <select id="quickAssignStaffSelect" class="flex-1 px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                    <option value="">スタッフを選択して主催者に設定</option>
                                    @foreach($staffs as $staff)
                                    <option value="{{ $staff->id }}">{{ $staff->name }} ({{ $staff->affiliation }})</option>
                                    @endforeach
                                </select>
                                <button type="button" data-action="save-quick-assign-host" class="px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-xs font-bold shadow-xs cursor-pointer">
                                    決定
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- 詳細説明 -->
                    <div id="detailDescriptionContainer" class="space-y-1">
                        <span class="text-[11px] font-bold text-slate-500 block">📝 内容・議題</span>
                        <div id="detailDescription" class="p-3 bg-slate-50 rounded-xl text-xs text-slate-800 whitespace-pre-wrap leading-relaxed max-h-[120px] overflow-y-auto">
                            詳細なし
                        </div>
                    </div>

                    <!-- LINE招集テキスト（招集ありの場合のみ表示） -->
                    <div id="detailLineShareContainer" class="hidden p-3.5 bg-emerald-50 border border-emerald-200 rounded-xl space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-emerald-900 flex items-center space-x-1">
                                <span>💬</span>
                                <span>全体LINE招集用テキスト</span>
                            </span>
                            <button type="button" id="copyLineTextBtn" data-action="copy-detail-line-text"
                                class="px-2.5 py-1 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-[11px] font-bold transition flex items-center space-x-1 cursor-pointer">
                                <span>📋</span>
                                <span>文面をコピー</span>
                            </button>
                        </div>
                        <pre id="detailLineText" class="text-[11px] text-emerald-950 font-mono whitespace-pre-wrap bg-white/80 p-2.5 rounded-lg border border-emerald-100 max-h-[140px] overflow-y-auto"></pre>
                    </div>

                    <!-- アクションボタン群 -->
                    <div class="flex items-center justify-between pt-4 border-t border-slate-100">
                        <a id="detailShowLink" href="#" class="px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition">
                            スケジュール管理で見る
                        </a>

                        <div class="flex items-center space-x-2">
                            <a id="detailEditLink" href="#" class="hidden px-3.5 py-2 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 rounded-xl text-xs font-bold transition">
                                ✏️ 編集する
                            </a>
                            @can('create', App\Models\Schedule::class)
                            <button type="button" id="detailEditScheduleBtn" data-action="edit-calendar-schedule" class="hidden px-3.5 py-2 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 rounded-xl text-xs font-bold transition cursor-pointer">
                                ✏️ 編集する
                            </button>
                            @endcan
                            <button type="button" data-action="close-event-detail-modal" class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-white rounded-xl text-xs font-bold transition cursor-pointer">
                                閉じる
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- 8. フローティング トースト通知            -->
    <!-- ========================================== -->
    <div id="toastNotification" class="hidden fixed bottom-6 right-6 z-50 px-4 py-3 bg-slate-900 text-white text-xs font-bold rounded-xl shadow-2xl border border-slate-700 flex items-center space-x-2 transition transform translate-y-2">
        <span id="toastIcon">✔</span>
        <span id="toastMessage">完了しました</span>
    </div>

    @vite(['resources/js/calendar.js'])
</x-layouts.app>