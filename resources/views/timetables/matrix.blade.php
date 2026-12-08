<x-layouts.app title="タイムテーブル">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3.5 space-y-3.5">

        <!-- ナビゲーション & ヘッダー (共通 x-page-header) -->
        <x-page-header
            :title="$selectedTimetable ? $selectedTimetable->name . ' 進行表' : '進行表'"
            icon="⏱️"
            :description="$selectedTimetable ? '「' . $selectedTimetable->name . '」の進行表および担当班タスク配置です。' : '進行表および担当班タスク配置です。'">
            <x-slot:breadcrumbs>
                <a href="{{ route('timetables.index') }}" class="hover:text-indigo-600 transition flex items-center space-x-1 shrink-0">
                    <span>⏱️</span>
                    <span>運行情報一覧</span>
                </a>
                <span class="text-slate-300">/</span>
                <span class="text-slate-700 font-bold truncate">⏱️ {{ $selectedTimetable ? $selectedTimetable->name . ' 進行表' : '進行表' }}</span>
            </x-slot:breadcrumbs>

            @if($selectedTimetable && $selectedTimetable->target_date)
            <x-slot:badges>
                <span class="px-2 py-0.5 rounded text-xs font-mono font-bold bg-slate-100 text-slate-700 border border-slate-200 whitespace-nowrap">
                    📅 {{ $selectedTimetable->target_date->format('Y年m月d日') }}
                </span>
            </x-slot:badges>
            @endif

            @if($selectedTimetable)
            <x-slot:actions>
                <!-- A4横 人員配置表PDFダウンロードボタン -->
                <x-ui.button variant="header-action" :href="route('timetables.print-assignments', $selectedTimetable)" title="選択中運行日の人員配置一覧表をA4横PDFでダウンロード">
                    <span>📄</span>
                    <span>A4横 人員配置表PDF</span>
                </x-ui.button>

                <!-- 進行表PDFダウンロードボタン -->
                <x-ui.button variant="header-action" id="btn-download-matrix-pdf" data-timetable-id="{{ $selectedTimetable->id }}" title="画面で選択中の担当班を反映した進行表PDFをダウンロード">
                    <span>📄</span>
                    <span>進行表PDF</span>
                </x-ui.button>
            </x-slot:actions>
            @endif
        </x-page-header>

        @if($selectedTimetable)
        <!-- 運行日コンテキストバー (日程切替・サブナビ) -->
        <div class="print:hidden">
            <x-timetable-context-bar :timetable="$selectedTimetable" active="matrix" />
            <span id="matrix-live-clock" class="hidden">{{ $nowTime }}</span>
        </div>
        @endif

        <!-- 印刷用ヘッダー（印刷時のみ表示） -->
        <div class="hidden print:block text-center pb-2 border-b-2 border-black mb-2">
            <h1 class="text-xl font-bold tracking-tight text-black">
                {{ $selectedTimetable ? $selectedTimetable->name . ' 進行表' : '進行表' }}
                @if($selectedTimetable?->target_date)
                <span class="text-base font-normal ml-2">({{ $selectedTimetable->target_date->format('Y年m月d日') }})</span>
                @endif
            </h1>
            <div class="flex justify-between text-xs text-slate-700 mt-1">
                <span>運行時間: {{ substr($selectedTimetable?->start_time ?? '07:00', 0, 5) }} 〜 {{ substr($selectedTimetable?->end_time ?? '19:30', 0, 5) }}</span>
                <span>出力日時: {{ now()->format('Y/m/d H:i') }}</span>
            </div>
        </div>

        @if(!$selectedTimetable)
        <div class="bg-white rounded-2xl border border-slate-200 p-12 text-center text-slate-500 shadow-sm">
            <span class="text-4xl block mb-3">📅</span>
            <h3 class="text-base font-bold text-slate-800">表示できるタイムテーブルがありません</h3>
            <p class="text-xs text-slate-500 mt-1">「運行情報一覧」から新規タイムテーブルを登録してください。</p>
            <div class="mt-4">
                <a href="{{ route('timetables.index', ['action' => 'create']) }}" class="px-4 py-2 bg-indigo-600 text-white rounded-xl text-xs font-bold shadow transition">
                    新規タイムテーブルを登録
                </a>
            </div>
        </div>
        @else

        <!-- 3. 担当班随時追加対応: 表示モード切替・絞り込みフィルターバー & 横スクロールナビゲーション -->
        <div class="print:hidden bg-slate-50 border border-slate-200 rounded-xl p-3 flex flex-col gap-2.5 shadow-2xs">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-slate-200/80">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs font-bold text-slate-700">🔍 表示モード:</span>
                    <div class="inline-flex rounded-lg border border-slate-300 bg-white p-0.5">
                        <a href="{{ route('timetable.index', ['timetable_id' => $selectedTimetable->id, 'time_slot_mode' => 'grouped']) }}"
                            class="px-2.5 py-1 rounded-md text-xs font-bold transition {{ $timeSlotMode === 'grouped' ? 'bg-indigo-600 text-white shadow-2xs' : 'text-slate-600 hover:text-indigo-600 hover:bg-slate-50' }}">
                            📦 個別時間帯集約
                        </a>
                        <a href="{{ route('timetable.index', ['timetable_id' => $selectedTimetable->id, 'time_slot_mode' => 'expanded']) }}"
                            class="px-2.5 py-1 rounded-md text-xs font-bold transition {{ $timeSlotMode === 'expanded' ? 'bg-indigo-600 text-white shadow-2xs' : 'text-slate-600 hover:text-indigo-600 hover:bg-slate-50' }}">
                            ↔️ 個別列展開
                        </a>
                    </div>
                </div>

                <!-- 横スクロール補助ナビ -->
                <div class="flex items-center space-x-2 shrink-0">
                    <span class="text-xs text-slate-500 font-mono" id="lane-count-indicator">
                        全 {{ count($groupHeaders) }} グループ表示中
                    </span>
                    <div class="inline-flex rounded-lg border border-slate-300 bg-white p-0.5">
                        <button type="button" data-scroll-grid="-250"
                            title="左へスクロール"
                            class="px-2 py-1 text-slate-600 hover:text-indigo-600 hover:bg-slate-100 rounded text-xs font-bold transition cursor-pointer">
                            ◀ 前の班
                        </button>
                        <button type="button" data-scroll-grid="250"
                            title="右へスクロール"
                            class="px-2 py-1 text-slate-600 hover:text-indigo-600 hover:bg-slate-100 rounded text-xs font-bold transition cursor-pointer">
                            次の班 ▶
                        </button>
                    </div>
                </div>
            </div>

            <!-- グループ切り替え & 班チップ -->
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-xs font-bold text-slate-700 flex items-center mr-1">
                    <span>グループ切替:</span>
                </span>

                <!-- 全選択 / 全解除 ボタン -->
                <div class="inline-flex rounded border border-slate-300 bg-white p-0.5 mr-1 shrink-0">
                    <button type="button" data-action="select-all-lanes"
                        title="全班を表示"
                        class="px-1.5 py-0.5 text-slate-600 hover:text-indigo-600 hover:bg-slate-100 rounded text-[10px] font-bold transition cursor-pointer">
                        全選択
                    </button>
                    <button type="button" data-action="deselect-all-lanes"
                        title="全班を非表示"
                        class="px-1.5 py-0.5 text-slate-600 hover:text-indigo-600 hover:bg-slate-100 rounded text-[10px] font-bold transition cursor-pointer">
                        全解除
                    </button>
                </div>

                <!-- 各グループのチップ（ON/OFF トグル） -->
                <div class="flex flex-wrap items-center gap-1.5" id="lane-filter-chips">
                    @foreach($groupHeaders as $group)
                    <button type="button"
                        data-group-key="{{ $group['key'] }}"
                        data-lane-ids="{{ implode(',', $group['lane_ids']) }}"
                        data-col-count="{{ $group['colspan'] }}"
                        class="lane-chip inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold border transition bg-white text-slate-800 border-slate-300 hover:border-indigo-400 whitespace-nowrap shrink-0 cursor-pointer">
                        <span class="mr-1 text-[10px] text-emerald-600 font-bold">✔</span>
                        <span class="mr-1">{{ $group['icon'] }}</span>
                        <span>{{ $group['title'] }}</span>
                        @if($group['colspan'] > 1)
                        <span class="text-indigo-600 text-[10px] ml-0.5">({{ $group['colspan'] }}列)</span>
                        @elseif($group['lead_short_name'] !== '')
                        <span class="text-slate-400 text-[10px] ml-0.5">({{ $group['lead_short_name'] }})</span>
                        @endif
                    </button>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- 4. タイムテーブル帳票グリッド（PDFレイアウト完全再現） -->
        <div id="timetable-grid-container"
            data-target-date="{{ $selectedTimetable?->target_date?->format('Y-m-d') }}"
            data-time-slot-mode="{{ $timeSlotMode }}"
            class="relative bg-white rounded-xl border-2 border-slate-800 shadow-sm overflow-x-auto print:overflow-visible print:border print:border-black">

            <!-- リアルタイム現在時刻 赤ボーダーライン -->
            <div id="matrix-current-time-line"
                class="hidden absolute left-0 right-0 pointer-events-none z-25 print:hidden transition-[top] duration-1000 ease-linear top-0">
                <!-- 左端の現在時刻ピルバッジ -->
                <div class="absolute left-1 sm:left-2 -top-3 flex items-center space-x-1 px-1.5 py-0.5 rounded-full bg-red-600 text-white font-mono text-[10px] font-bold shadow-md ring-1 ring-white">
                    <span class="w-1.5 h-1.5 rounded-full bg-white animate-ping"></span>
                    <span id="matrix-line-time-label">{{ $nowTime }}</span>
                </div>
                <!-- テーブル全幅の赤線 -->
                <div class="w-full border-t-2 border-red-500 shadow-[0_0_8px_rgba(239,68,68,0.6)]"></div>
            </div>

            <table class="w-full border-collapse text-left border-spacing-0 select-text font-sans">
                <!-- テーブルヘッダー（Sticky Top ＆ 左4列 Sticky Left） -->
                <thead class="sticky top-0 z-30 bg-slate-100 print:static">
                    @if($hasTwoTierHeader)
                    <!-- 1段目: 固定列(rowspan=2) + 親班グループ見出し(colspan) + 単独列(rowspan=2) -->
                    <tr class="border-b border-slate-400 text-slate-900 text-xs">
                        <th scope="col" rowspan="2"
                            class="sticky left-0 z-40 bg-slate-200 border-r border-b-2 border-slate-800 p-2 text-center font-bold w-[65px] min-w-[65px] print:static print:w-[50px] print:border-black">
                            日付
                        </th>
                        <th scope="col" rowspan="2"
                            class="sticky left-[65px] z-40 bg-slate-200 {{ !$hasRoad && !$hasFestival ? 'border-r-2 border-b-2 border-slate-800 shadow-xs print:border-r-2 print:border-black' : 'border-r border-b-2 border-slate-800 print:border-black' }} p-2 text-center font-bold w-[65px] min-w-[65px] print:static print:w-[55px]">
                            時間
                        </th>
                        @if($hasRoad)
                        <th scope="col" rowspan="2"
                            class="sticky left-[130px] z-40 bg-slate-200 {{ !$hasFestival ? 'border-r-2 border-b-2 border-slate-800 shadow-xs print:border-r-2 print:border-black' : 'border-r border-b-2 border-slate-800 print:border-black' }} p-2 text-center font-bold w-[75px] min-w-[75px] print:static print:w-[65px]">
                            道路
                        </th>
                        @endif
                        @if($hasFestival)
                        <th scope="col" rowspan="2"
                            class="sticky {{ $hasRoad ? 'left-[205px]' : 'left-[130px]' }} z-40 bg-slate-200 border-r-2 border-b-2 border-slate-800 p-2 text-center font-bold w-[75px] min-w-[75px] print:static print:w-[65px] print:border-r-2 print:border-black shadow-xs">
                            まつり
                        </th>
                        @endif

                        @foreach($groupHeaders as $group)
                            @if($group['has_group_span'])
                            <th scope="colgroup"
                                colspan="{{ $group['colspan'] }}"
                                data-group-key="{{ $group['key'] }}"
                                class="border-r border-b border-slate-400 bg-indigo-50/90 px-2 py-1.5 text-center font-bold text-slate-900 print:bg-slate-100 print:border-black">
                                <span>{{ $group['icon'] }}</span>
                                <span>{{ $group['title'] }}</span>
                                @if($group['lead_short_name'] !== '')
                                <span class="text-indigo-800 font-semibold">（班長: {{ $group['lead_short_name'] }}さん）</span>
                                @endif
                            </th>
                            @else
                            @php $singleCol = $group['columns'][0]; @endphp
                            <th scope="col"
                                rowspan="2"
                                data-group-key="{{ $group['key'] }}"
                                class="border-r border-b-2 border-slate-800 {{ $singleCol->isAggregateColumn() ? 'bg-amber-50/70' : 'bg-slate-100' }} p-2 font-bold min-w-[190px] w-[210px] print:min-w-[140px] print:w-auto print:border-black">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center space-x-1 truncate">
                                        <span>{{ $singleCol->icon }}</span>
                                        <span class="text-xs text-slate-900 font-bold truncate">
                                            {{ $singleCol->title }}
                                            @if($singleCol->leadShortName !== '')
                                            <span class="text-indigo-800 font-semibold font-sans">（{{ $singleCol->leadShortName }}さん）</span>
                                            @endif
                                        </span>
                                    </div>
                                    @if(! $singleCol->isAggregateColumn())
                                        @can('update', $singleCol->primaryLane)
                                        <a href="{{ route('timetables.lanes.index', $selectedTimetable) }}"
                                            title="レーン設定"
                                            class="print:hidden text-[11px] text-slate-400 hover:text-indigo-600 transition">
                                            ⚙️
                                        </a>
                                        @endcan
                                    @endif
                                </div>
                            </th>
                            @endif
                        @endforeach

                        <th scope="col" rowspan="2" class="print:hidden border-b-2 border-slate-800 bg-slate-50 p-2 text-center w-[60px] min-w-[60px]">
                            @can('create', App\Models\TimetableLane::class)
                            <button type="button" data-action="open-lane-modal"
                                title="編成する担当班を追加"
                                class="px-2 py-1 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 rounded text-xs font-bold transition cursor-pointer">
                                ➕
                            </button>
                            @endcan
                        </th>
                    </tr>

                    <!-- 2段目: 親班配下の子列ヘッダー -->
                    <tr class="border-b-2 border-slate-800 text-slate-900 text-xs">
                        @foreach($columns as $column)
                            @if($column->hasGroupSpan)
                            <th scope="col"
                                data-group-key="{{ $column->groupKey }}"
                                data-col-key="{{ $column->key }}"
                                class="border-r border-b-2 border-slate-800 {{ $column->isAggregateColumn() ? 'bg-amber-50/70' : 'bg-slate-100' }} p-2 font-bold min-w-[190px] w-[210px] print:min-w-[140px] print:w-auto print:border-black">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center space-x-1 truncate">
                                        <span>{{ $column->icon }}</span>
                                        <span class="text-xs text-slate-900 font-bold truncate">
                                            {{ $column->title }}
                                            @if($column->leadShortName !== '')
                                            <span class="text-indigo-800 font-semibold font-sans">（{{ $column->leadShortName }}さん）</span>
                                            @endif
                                        </span>
                                    </div>
                                    @if(! $column->isAggregateColumn())
                                        @can('update', $column->primaryLane)
                                        <a href="{{ route('timetables.lanes.index', $selectedTimetable) }}"
                                            title="レーン設定"
                                            class="print:hidden text-[11px] text-slate-400 hover:text-indigo-600 transition">
                                            ⚙️
                                        </a>
                                        @endcan
                                    @endif
                                </div>
                            </th>
                            @endif
                        @endforeach
                    </tr>
                    @else
                    <!-- 1段ヘッダー（親子階層がない運行日用） -->
                    <tr class="border-b-2 border-slate-800 text-slate-900 text-xs">
                        <th scope="col"
                            class="sticky left-0 z-40 bg-slate-200 border-r border-b-2 border-slate-800 p-2 text-center font-bold w-[65px] min-w-[65px] print:static print:w-[50px] print:border-black">
                            日付
                        </th>
                        <th scope="col"
                            class="sticky left-[65px] z-40 bg-slate-200 {{ !$hasRoad && !$hasFestival ? 'border-r-2 border-b-2 border-slate-800 shadow-xs print:border-r-2 print:border-black' : 'border-r border-b-2 border-slate-800 print:border-black' }} p-2 text-center font-bold w-[65px] min-w-[65px] print:static print:w-[55px]">
                            時間
                        </th>
                        @if($hasRoad)
                        <th scope="col"
                            class="sticky left-[130px] z-40 bg-slate-200 {{ !$hasFestival ? 'border-r-2 border-b-2 border-slate-800 shadow-xs print:border-r-2 print:border-black' : 'border-r border-b-2 border-slate-800 print:border-black' }} p-2 text-center font-bold w-[75px] min-w-[75px] print:static print:w-[65px]">
                            道路
                        </th>
                        @endif
                        @if($hasFestival)
                        <th scope="col"
                            class="sticky {{ $hasRoad ? 'left-[205px]' : 'left-[130px]' }} z-40 bg-slate-200 border-r-2 border-b-2 border-slate-800 p-2 text-center font-bold w-[75px] min-w-[75px] print:static print:w-[65px] print:border-r-2 print:border-black shadow-xs">
                            まつり
                        </th>
                        @endif

                        @foreach($columns as $column)
                        <th scope="col"
                            data-group-key="{{ $column->groupKey }}"
                            data-col-key="{{ $column->key }}"
                            class="border-r border-b-2 border-slate-800 {{ $column->isAggregateColumn() ? 'bg-amber-50/70' : 'bg-slate-100' }} p-2 font-bold min-w-[190px] w-[210px] print:min-w-[140px] print:w-auto print:border-black">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center space-x-1 truncate">
                                    <span>{{ $column->icon }}</span>
                                    <span class="text-xs text-slate-900 font-bold truncate">
                                        {{ $column->title }}
                                        @if($column->leadShortName !== '')
                                        <span class="text-indigo-800 font-semibold font-sans">（{{ $column->leadShortName }}さん）</span>
                                        @endif
                                    </span>
                                </div>
                                @if(! $column->isAggregateColumn())
                                    @can('update', $column->primaryLane)
                                    <a href="{{ route('timetables.lanes.index', $selectedTimetable) }}"
                                        title="レーン設定"
                                        class="print:hidden text-[11px] text-slate-400 hover:text-indigo-600 transition">
                                        ⚙️
                                    </a>
                                    @endcan
                                @endif
                            </div>
                        </th>
                        @endforeach

                        <th scope="col" class="print:hidden border-b-2 border-slate-800 bg-slate-50 p-2 text-center w-[60px] min-w-[60px]">
                            @can('create', App\Models\TimetableLane::class)
                            <button type="button" data-action="open-lane-modal"
                                title="編成する担当班を追加"
                                class="px-2 py-1 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 rounded text-xs font-bold transition cursor-pointer">
                                ➕
                            </button>
                            @endcan
                        </th>
                    </tr>
                    @endif
                </thead>

                <!-- テーブル本体（30分刻みスロット行） -->
                <tbody class="divide-y divide-slate-300 print:divide-black">
                    @foreach($timeSlots as $sIdx => $slot)
                    <tr data-slot-time="{{ $slot['time'] }}" class="border-b border-slate-400 hover:bg-slate-50/60 transition-colors print:border-black">
                        <!-- 1. 日付セル（全スロット数分、初回のみ縦結合） -->
                        @if($loop->first)
                        <td rowspan="{{ count($timeSlots) }}"
                            class="sticky left-0 z-20 bg-slate-100 border-r border-slate-800 p-2 text-center font-bold text-xs text-slate-800 align-middle print:static print:border-black">
                            <div class="[writing-mode:vertical-rl] tracking-widest mx-auto font-bold text-sm">
                                {{ $selectedTimetable->target_date?->format('m/d') }} {{ $selectedTimetable->name }}
                            </div>
                        </td>
                        @endif

                        <!-- 2. 時間セル（30分刻み） -->
                        <td class="sticky left-[65px] z-20 bg-slate-50 {{ !$hasRoad && !$hasFestival ? 'border-r-2 border-slate-800 print:border-r-2 print:border-black' : 'border-r border-slate-700 print:border-black' }} p-2 text-center font-mono font-bold text-xs text-slate-900 print:static">
                            {{ $slot['time'] }}
                        </td>

                        @if($hasRoad)
                        <!-- 3. 道路列（車両通行止め） -->
                        <td class="sticky left-[130px] z-20 {{ !$hasFestival ? 'border-r-2 border-slate-800 print:border-r-2 print:border-black' : 'border-r border-slate-700 print:border-black' }} p-1 text-center text-xs print:static {{ $slot['road']['status'] === 'closed' ? 'bg-red-100 text-red-800 font-bold print:bg-red-50' : 'bg-white text-slate-400 font-mono' }}">
                            {{ $slot['road']['label'] }}
                        </td>
                        @endif

                        @if($hasFestival)
                        <!-- 4. まつり列（開催中・右側に太線） -->
                        <td class="sticky {{ $hasRoad ? 'left-[205px]' : 'left-[130px]' }} z-20 border-r-2 border-slate-800 p-1 text-center text-xs print:static print:border-r-2 print:border-black {{ $slot['festival']['status'] === 'active' ? 'bg-emerald-100 text-emerald-800 font-bold print:bg-emerald-50' : 'bg-white text-slate-400 font-mono' }}">
                            {{ $slot['festival']['label'] }}
                        </td>
                        @endif

                        <!-- 5. 各列（担当班 / 集約列）のセル -->
                        @foreach($columns as $column)
                        @foreach([$grid[$sIdx][$column->key] ?? ['type' => 'empty', 'rowspan' => 1]] as $cell)
                        @if($cell['type'] === 'task')
                        @php
                        $cellTasks = $cell['tasks'] ?? collect([$cell['task']]);
                        $isParallel = $cellTasks->count() > 1;
                        @endphp
                        <td rowspan="{{ $cell['rowspan'] }}"
                            data-group-key="{{ $column->groupKey }}"
                            data-col-key="{{ $column->key }}"
                            class="border-r border-slate-700 p-2 align-top bg-white hover:bg-indigo-50/50 transition border-b border-b-slate-700 print:border-black print:p-1.5">
                            <div class="{{ $isParallel ? 'flex flex-row gap-2 divide-x divide-dashed divide-slate-300 h-full' : 'h-full' }}">
                                @foreach($cellTasks as $task)
                                <div class="{{ $isParallel ? 'flex-1 min-w-[145px] first:pl-0 pl-2' : '' }} space-y-1.5 h-full flex flex-col justify-between">
                                    <div>
                                        @if($column->showsLaneBadgeOnTask($task))
                                        @php $sourceLane = $task->timetableLane; @endphp
                                        <div class="mb-0.5">
                                            <span class="inline-flex items-center space-x-1 px-1.5 py-0.2 rounded text-[10px] font-bold border {{ $sourceLane->presenter()->colorClasses()['badge'] }}">
                                                <span>{{ $sourceLane->presenter()->iconLabel() }}</span>
                                                <span>{{ $sourceLane->name }}</span>
                                            </span>
                                        </div>
                                        @endif

                                        @if($isParallel)
                                        <div class="text-[10px] font-mono font-bold text-indigo-700 bg-indigo-50 border border-indigo-200 px-1.5 py-0.2 rounded inline-block mb-0.5">
                                            {{ substr($task->start_time, 0, 5) }}〜{{ substr($task->end_time, 0, 5) }}
                                        </div>
                                        @endif

                                        <!-- 作業タイトル ＋ 種別 ＋ 人員規模 -->
                                        <div class="font-bold text-xs text-slate-900 leading-snug">
                                            <span class="inline-block px-1 py-0.2 rounded text-[9px] font-bold border mr-0.5 {{ $task->presenter()->taskTypeBadgeClass() }}">{{ $task->presenter()->taskTypeIcon() }}{{ $task->presenter()->taskTypeShortLabel() }}</span>
                                            <a href="{{ route('timetables.tasks.index', $selectedTimetable) }}"
                                                class="hover:text-indigo-600 transition hover:underline">
                                                {{ $task->title }}
                                            </a>
                                            @if($task->presenter()->matrixPeopleLabel())
                                            <span class="font-bold text-indigo-700 ml-1">{{ $task->presenter()->matrixPeopleLabel() }}</span>
                                            @endif
                                        </div>

                                        <!-- 作業指示概要・サブ作業箇条書き -->
                                        @if($task->content)
                                        <div class="text-[11px] text-slate-700 leading-tight mt-1 whitespace-pre-line border-l-2 border-slate-300 pl-1.5 py-0.5 print:text-[10px]">
                                            {{ $task->content }}
                                        </div>
                                        @endif

                                        <!-- 場所情報 -->
                                        @if($task->location)
                                        <div class="text-[10px] text-slate-500 mt-1 flex items-center space-x-1">
                                            <span>📍</span>
                                            <span>{{ $task->location }}</span>
                                        </div>
                                        @endif
                                    </div>

                                    <!-- 下部: 人員充足インジケーター & アサインスタッフ（画面表示用） -->
                                    <div class="pt-1 border-t border-slate-100 flex flex-wrap items-center justify-between gap-1 print:hidden">
                                        @if($task->is_satisfied)
                                        <span class="px-1.5 py-0.2 rounded text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            ✔ 充足 ({{ $task->assigned_count }})
                                        </span>
                                        @else
                                        <span class="px-1.5 py-0.2 rounded text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-300">
                                            ⚠️ 不足 {{ $task->shortage_count }}名
                                        </span>
                                        @endif

                                        <div class="flex items-center space-x-1.5">
                                            @can('update', $task)
                                            <button type="button" data-action="open-quick-assign" data-task-id="{{ $task->id }}"
                                                title="スタッフをクイック配置"
                                                class="px-1.5 py-0.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 rounded text-[10px] font-bold transition cursor-pointer">
                                                👥 配置
                                            </button>
                                            @endcan
                                            <a href="{{ route('timetables.tasks.index', $selectedTimetable) }}"
                                                class="text-[10px] text-slate-500 hover:text-indigo-600 font-bold hover:underline">
                                                詳細 →
                                            </a>
                                        </div>
                                    </div>

                                    <!-- 画面表示用アサインスタッフチップ -->
                                    @if($task->assignments->isNotEmpty())
                                    <div class="flex flex-wrap gap-1 mt-1 print:hidden">
                                        @foreach($task->assignments->take(3) as $assignment)
                                        <span class="inline-flex items-center px-1.5 py-0.2 rounded text-[9px] bg-slate-100 text-slate-700 border border-slate-200 truncate max-w-[80px]" title="{{ $assignment->staff?->name }} ({{ $assignment->role_description ?: '担当' }})">
                                            {{ $assignment->staff?->name }}
                                        </span>
                                        @endforeach
                                        @if($task->assignments->count() > 3)
                                        <span class="text-[9px] text-slate-400 font-mono self-center">+{{ $task->assignments->count() - 3 }}</span>
                                        @endif
                                    </div>
                                    @endif

                                    <!-- 印刷時のアサインスタッフ簡潔表示 -->
                                    @if($task->assignments->isNotEmpty())
                                    <div class="hidden print:block text-[9px] text-slate-600 border-t border-dotted border-slate-300 pt-0.5">
                                        スタッフ: {{ $task->assignments->map(fn($a) => $a->staff?->name)->filter()->implode(', ') }}
                                    </div>
                                    @endif
                                </div>
                                @endforeach
                            </div>
                        </td>

                        @elseif($cell['type'] === 'empty')
                        <!-- 空きスロット（PDF準拠: ハイフン表示 & ホバーでタスク作成リンク） -->
                        <td data-group-key="{{ $column->groupKey }}"
                            data-col-key="{{ $column->key }}"
                            class="border-r border-slate-700 p-2 text-center align-middle bg-white hover:bg-slate-50 transition border-b border-b-slate-400 group print:border-black">
                            <div class="relative flex items-center justify-center">
                                <span class="text-slate-400 font-mono text-xs group-hover:opacity-30 transition">
                                    -
                                </span>
                                @can('create', App\Models\TimetableTask::class)
                                <a href="{{ route('timetables.tasks.index', ['timetable' => $selectedTimetable, 'lane_id' => $column->primaryLane->id]) }}"
                                    title="{{ $column->title }}のタスク計画"
                                    class="print:hidden absolute inset-0 opacity-0 group-hover:opacity-100 flex items-center justify-center text-xs font-bold text-indigo-600 bg-indigo-50/80 rounded transition">
                                    ➕
                                </a>
                                @endcan
                            </div>
                        </td>

                        @elseif($cell['type'] === 'skip')
                        <!-- rowspanで上位セルに結合されているためセルを描画しない -->
                        @endif
                        @endforeach
                        @endforeach

                        <!-- 6. ➕ 末尾列の空枠 -->
                        <td class="print:hidden border-b border-slate-400 p-1 text-center text-slate-300">
                            &nbsp;
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @include('timetables.partials.matrix-quick-lane-modal', [
        'selectedTimetable' => $selectedTimetable,
        'availableMasterLanes' => $availableMasterLanes,
        'parentCandidates' => $parentCandidates,
        'activeStaff' => $activeStaff,
        ])

        @endif

        <!-- 7. クイックアサイン スライドオーバーモーダル (CSP完全準拠・バニラJS駆動) -->
        <div id="quickAssignModal"
            class="hidden fixed inset-0 z-50 overflow-hidden bg-slate-900/40 backdrop-blur-xs flex justify-end"
            role="dialog" aria-modal="true" aria-labelledby="quickAssignTaskTitle">
            <div class="bg-white w-full max-w-2xl h-full shadow-xl flex flex-col border-l border-slate-200">

                <!-- モーダルヘッダー（時間帯・担当班・場所・充足状況・自動配置を集約） -->
                <div class="px-4 py-3 bg-gradient-to-r from-slate-900 to-indigo-950 text-white shrink-0 space-y-1.5">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-1.5 text-xs">
                            <span id="quickAssignTaskTime" class="font-mono font-bold text-indigo-200 bg-slate-800/90 px-2 py-0.5 rounded border border-slate-700"></span>
                            <span id="quickAssignTaskLane" class="px-2 py-0.5 rounded bg-indigo-500/20 border border-indigo-400/30 text-[10px] font-bold text-indigo-200"></span>
                            <span id="quickAssignTaskLocation" class="hidden px-2 py-0.5 rounded bg-slate-800/80 border border-slate-700 text-[10px] text-slate-300"></span>
                            <span id="quickAssignHeaderStatus"></span>
                        </div>

                        <div class="flex items-center space-x-2 shrink-0">
                            <span id="quickAssignHeaderPoolBtn"></span>
                            <button type="button" data-action="close-quick-assign"
                                class="text-slate-400 hover:text-white text-2xl font-bold leading-none cursor-pointer px-1">
                                &times;
                            </button>
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-2">
                        <h3 id="quickAssignTaskTitle" class="text-sm sm:text-base font-bold truncate text-white">作業タスク詳細</h3>
                    </div>
                </div>

                <!-- モーダル本体（内部で候補リストのみ独立スクロールし、配置ボタンは常時表示） -->
                <div id="quickAssignModalBody" class="flex-1 min-h-0 flex flex-col overflow-hidden">
                </div>

                <!-- モーダルフッター（ナビゲーション） -->
                <div class="px-4 py-2.5 bg-slate-50 border-t border-slate-200 flex items-center justify-between text-xs shrink-0">
                    <a id="quickAssignDetailLink" href="#" target="_blank"
                        class="text-indigo-600 hover:underline font-bold flex items-center space-x-1">
                        <span>タスク詳細ページを開く</span>
                        <span>↗</span>
                    </a>
                    <button type="button" data-action="reload-matrix"
                        class="px-3.5 py-1.5 bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 rounded-lg font-bold transition cursor-pointer">
                        閉じて画面を更新
                    </button>
                </div>
            </div>
        </div>

    </div>

    @vite(['resources/js/timetable-matrix.js'])
</x-layouts.app>