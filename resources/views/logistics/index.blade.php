<x-layouts.app :title="($edition?->name ?? '搬入出計画') . ' - 搬入出計画'">
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3.5 space-y-3.5">

    <!-- 1. ヘッダーセクション -->
    <x-page-header
        title="搬入出計画"
        icon="🚚"
        :description="$edition ? '「' . $edition->name . '」の搬入出・保管作業を便単位で管理します。' : '開催回次ごとの搬入出・保管作業を管理します。'">
        <x-slot:breadcrumbs>
            <span class="text-slate-500">⏱️ 運行・人員</span>
            <span class="text-slate-300">/</span>
            <span class="text-slate-700 font-bold truncate">🚚 搬入出計画</span>
        </x-slot:breadcrumbs>

        @if($edition)
            <x-slot:badges>
                <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-indigo-50 text-indigo-800 border border-indigo-200 whitespace-nowrap">
                    🗓️ {{ $edition->name }}
                </span>
            </x-slot:badges>
        @endif

        @if($edition)
            <x-slot:actions>
                @can('create', \App\Models\LogisticsOperation::class)
                    @if($sourceEditions->isNotEmpty())
                        <x-ui.button variant="header-action" data-action="open-clone-modal">
                            <span>🔁</span>
                            <span>過去回次から複製</span>
                        </x-ui.button>
                    @endif
                @endcan

                <x-ui.button variant="header-action"
                    id="btn-download-logistics-pdf"
                    :href="route('logistics.print', ['festival_edition_id' => $edition->id])"
                    data-base-print-url="{{ route('logistics.print', ['festival_edition_id' => $edition->id]) }}"
                    target="_blank"
                    title="絞り込み条件を反映した搬入出指示書兼チェックリストPDFをダウンロード">
                    <span>📄</span>
                    <span>搬入出指示書PDF</span>
                </x-ui.button>

                @can('create', \App\Models\LogisticsOperation::class)
                    <x-ui.button variant="header-action" data-action="open-operation-create">
                        <span>➕</span>
                        <span>作業(便)を登録</span>
                    </x-ui.button>
                @endcan
            </x-slot:actions>
        @endif
    </x-page-header>

        @if($edition)
            <x-section-tabs
                label="搬入出ビュー切り替え"
                active="board"
                :tabs="[
                    ['key' => 'board', 'label' => '搬入出ボード', 'icon' => '📋', 'url' => route('logistics.index', ['festival_edition_id' => $edition->id])],
                    ['key' => 'timeline', 'label' => '班別タイムライン', 'icon' => '📊', 'url' => route('logistics.timeline', ['festival_edition_id' => $edition->id])],
                    ['key' => 'lookup', 'label' => '拠点・機材から逆引き', 'icon' => '🔍', 'url' => route('logistics.lookup', ['festival_edition_id' => $edition->id])],
                    ['key' => 'rentals', 'label' => 'レンタル数量・料金', 'icon' => '💴', 'url' => route('logistics.rentals.index', ['festival_edition_id' => $edition->id])],
                ]" />
        @endif

    <x-ui.validation-errors title="入力内容に不備があります" />

    @if(! $edition)
        <div class="bg-white rounded-xl border border-slate-200 p-8 text-center text-slate-500 space-y-2">
            <span class="text-3xl block">🗓️</span>
            <p class="font-bold text-slate-700">開催回次がまだ登録されていません</p>
            <p class="text-xs text-slate-400">開催回次管理画面から開催回次を登録してください。</p>
            <div class="pt-2">
                <x-ui.button variant="primary" size="sm" :href="route('festival-editions.index')">
                    開催回次管理を開く
                </x-ui.button>
            </div>
        </div>
    @else
        <!-- 2. 4列 KPI サマリーカード -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <div class="text-[11px] font-bold text-slate-500 flex items-center justify-between">
                    <span>作業(便)進捗</span>
                    <span class="text-base">🚚</span>
                </div>
                <div class="mt-1 flex items-baseline space-x-1.5">
                    <span id="kpi-ops-completed" class="text-2xl font-bold font-mono text-indigo-700">{{ $stats['completed'] }}</span>
                    <span class="text-xs text-slate-500 font-mono">/ <span id="kpi-ops-active-total">{{ $stats['active_total'] }}</span> 完了</span>
                    <span class="text-xs font-bold font-mono text-emerald-700">(<span id="kpi-ops-percent">{{ $stats['progress_percent'] }}</span>%)</span>
                </div>
                <div class="mt-1 text-[10px] text-slate-500">進行中 <span id="kpi-ops-in-progress" class="font-mono font-bold text-amber-700">{{ $stats['in_progress'] }}</span>件</div>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <div class="text-[11px] font-bold text-slate-500 flex items-center justify-between">
                    <span>検品チェック</span>
                    <span class="text-base">📦</span>
                </div>
                <div class="mt-1 flex items-baseline space-x-1.5">
                    <span id="kpi-items-checked" class="text-2xl font-bold font-mono text-emerald-700">{{ $stats['items_checked'] }}</span>
                    <span class="text-xs text-slate-500 font-mono">/ <span id="kpi-items-total">{{ $stats['items_total'] }}</span> 品目済</span>
                </div>
                <div class="mt-1 text-[10px] text-slate-500">チップ1タップで当日検品を記録</div>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <div class="text-[11px] font-bold text-slate-500 flex items-center justify-between">
                    <span>業者立会必須</span>
                    <span class="text-base">👁️</span>
                </div>
                <div class="mt-1 flex items-baseline space-x-1.5">
                    <span id="kpi-witness-total" class="text-2xl font-bold font-mono text-slate-900">{{ $stats['witness_total'] }}</span>
                    <span class="text-xs text-slate-500">件</span>
                    <span class="text-xs font-bold {{ $stats['witness_pending'] > 0 ? 'text-red-700' : 'text-emerald-700' }}">
                        (未完了 <span id="kpi-witness-pending" class="font-mono">{{ $stats['witness_pending'] }}</span>)
                    </span>
                </div>
                <div class="mt-1 text-[10px] text-slate-500">納品受取・返却引渡の立会確認</div>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <div class="text-[11px] font-bold text-slate-500 flex items-center justify-between">
                    <span>時刻未定</span>
                    <span class="text-base">⚠️</span>
                </div>
                <div class="mt-1 flex items-baseline space-x-1.5">
                    <span id="kpi-time-unspecified" class="text-2xl font-bold font-mono {{ $stats['time_unspecified'] > 0 ? 'text-amber-700' : 'text-emerald-700' }}">{{ $stats['time_unspecified'] }}</span>
                    <span class="text-xs text-slate-500">件</span>
                </div>
                <div class="mt-1 text-[10px] text-slate-500">
                    {{ $stats['time_unspecified'] > 0 ? '開始時刻を設定してください' : 'すべて確定済み' }}
                </div>
            </div>
        </div>

        <!-- 3. フェーズ切替タブ & 絞り込みフィルターバー -->
        <div class="space-y-2 print:hidden">
            <div class="flex flex-wrap items-center gap-1.5" id="logistics-phase-tabs">
                <button type="button"
                    data-phase-tab="all"
                    class="px-3 py-1.5 rounded-xl text-xs font-bold border transition cursor-pointer {{ $filters['phase'] === 'all' ? 'bg-indigo-600 text-white border-indigo-600 shadow-2xs' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50' }}">
                    <span>すべて</span>
                    <span class="ml-1 font-mono text-[11px] opacity-85">{{ $operations->count() }}</span>
                </button>
                @foreach($phaseGroups as $group)
                    @if($group['key'] !== 'other' || $group['count'] > 0)
                        <button type="button"
                            data-phase-tab="{{ $group['key'] }}"
                            class="px-3 py-1.5 rounded-xl text-xs font-bold border transition cursor-pointer {{ $filters['phase'] === $group['key'] ? 'bg-indigo-600 text-white border-indigo-600 shadow-2xs' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50' }}">
                            <span>{{ $group['short_label'] }}</span>
                            <span class="ml-1 font-mono text-[11px] opacity-85">{{ $group['count'] }}</span>
                        </button>
                    @endif
                @endforeach
            </div>

            <div class="bg-slate-50 border border-slate-200 rounded-xl p-3 shadow-2xs flex flex-col lg:flex-row lg:items-center justify-between gap-2.5">
                <div class="flex flex-wrap items-center gap-2 flex-1">
                    <div class="relative">
                        <input type="text"
                            id="logistics-search-input"
                            value="{{ $filters['q'] }}"
                            placeholder="タイトル・機材名・場所で検索..."
                            class="pl-7 pr-3 py-1.5 bg-white border border-slate-300 rounded-lg text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500 w-56 sm:w-64">
                        <span class="absolute left-2.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs">🔍</span>
                    </div>

                    @php
                        $fullDayFilterSections = $sections->filter(fn ($l): bool => $l->isFullDay());
                        $timeSlotFilterSections = $sections->filter(fn ($l): bool => $l->isTimeSlot());
                    @endphp
                    <select id="logistics-filter-section"
                        aria-label="担当班で絞り込み"
                        class="px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs font-bold text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 cursor-pointer">
                        <option value="">担当班: すべて</option>
                        @if($fullDayFilterSections->isNotEmpty())
                            <optgroup label="🗓️ 終日担当">
                                @foreach($fullDayFilterSections as $section)
                                    <option value="{{ $section->id }}" {{ (int) $filters['section_id'] === (int) $section->id ? 'selected' : '' }}>
                                        {{ $section->icon }} {{ $section->name }}
                                    </option>
                                @endforeach
                            </optgroup>
                        @endif
                        @if($timeSlotFilterSections->isNotEmpty())
                            <optgroup label="⏱️ 個別時間帯担当">
                                @foreach($timeSlotFilterSections as $section)
                                    <option value="{{ $section->id }}" {{ (int) $filters['section_id'] === (int) $section->id ? 'selected' : '' }}>
                                        {{ $section->icon }} {{ $section->name }}
                                    </option>
                                @endforeach
                            </optgroup>
                        @endif
                    </select>

                    <div class="inline-flex items-center rounded-lg border border-slate-300 bg-white p-0.5" id="logistics-operator-filter">
                        <button type="button" data-operator-filter="all"
                            class="px-2 py-1 rounded-md text-[11px] font-bold transition cursor-pointer {{ $filters['operator_type'] === 'all' ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
                            すべて
                        </button>
                        @foreach(\App\Enums\LogisticsOperatorType::cases() as $opType)
                            <button type="button" data-operator-filter="{{ $opType->value }}"
                                class="px-2 py-1 rounded-md text-[11px] font-bold transition cursor-pointer {{ $filters['operator_type'] === $opType->value ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
                                {{ $opType->icon() }} {{ $opType->shortLabel() }}
                            </button>
                        @endforeach
                    </div>

                    <label class="inline-flex items-center space-x-1.5 px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs font-bold text-slate-700 cursor-pointer select-none">
                        <input type="checkbox" id="logistics-filter-witness" value="1"
                            {{ $filters['witness_only'] ? 'checked' : '' }}
                            class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                        <span>👁️ 立会必須のみ</span>
                    </label>
                </div>

                <div class="text-xs text-slate-500 font-mono shrink-0" id="logistics-visible-count">
                    表示中: {{ $operations->count() }} / {{ $operations->count() }} 便
                </div>
            </div>
        </div>

        <!-- 4. フェーズ別 作業(便)ボード -->
        @if($operations->isEmpty())
            <div class="bg-white rounded-xl border border-slate-200 p-8 text-center space-y-3">
                <span class="text-3xl block">🚚</span>
                <p class="font-bold text-sm text-slate-800">「{{ $edition->name }}」の搬入出作業（便）がまだ登録されていません</p>
                <p class="text-xs text-slate-500">標準の13便プランを一括生成するか、新しい作業（便）を登録してください。</p>
                @can('create', \App\Models\LogisticsOperation::class)
                    <div class="flex flex-wrap items-center justify-center gap-2 pt-2">
                        <form method="POST" action="{{ route('logistics.generate-standard') }}"
                            data-confirm="「{{ $edition->name }}」に標準搬入出プラン（13便＋対象機材明細）を一括作成しますか？">
                            @csrf
                            <input type="hidden" name="festival_edition_id" value="{{ $edition->id }}">
                            <button type="submit"
                                class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold shadow-xs transition cursor-pointer">
                                ⚡ 標準プラン（13便）を一括作成
                            </button>
                        </form>
                        @if($sourceEditions->isNotEmpty())
                            <button type="button" data-action="open-clone-modal"
                                class="px-4 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 rounded-xl text-xs font-bold transition cursor-pointer">
                                🔁 過去回次から複製
                            </button>
                        @endif
                        <button type="button" data-action="open-operation-create"
                            class="px-4 py-2 bg-white hover:bg-indigo-50 text-indigo-700 border border-indigo-300 rounded-xl text-xs font-bold transition cursor-pointer">
                            ➕ 空の作業(便)を登録
                        </button>
                    </div>
                @endcan
            </div>
        @else
            <div id="logistics-board-sections" class="space-y-4">
                @foreach($phaseGroups as $group)
                    @if($group['count'] > 0)
                        <section data-phase-section="{{ $group['key'] }}" class="space-y-2.5">
                            <!-- フェーズ見出しバー -->
                            <div class="flex flex-wrap items-center justify-between gap-2 px-3.5 py-2 bg-slate-100 border border-slate-200 rounded-xl">
                                <div class="flex items-center space-x-2">
                                    <span class="px-2 py-0.5 rounded-md text-xs font-bold border {{ $group['phase']->badgeClasses() }}">
                                        {{ $group['label'] }}
                                    </span>
                                    <span class="text-xs font-mono font-bold text-slate-700">{{ $group['date_label'] }}</span>
                                </div>
                                <div class="text-xs font-mono font-bold text-slate-600">
                                    完了 {{ $group['completed_count'] }} / {{ $group['active_count'] }}件
                                </div>
                            </div>

                            <!-- 便カード一覧 -->
                            <div class="space-y-2.5">
                                @foreach($group['operations'] as $operation)
                                    @php
                                        $presenter = $operation->presenter();
                                        $itemNamesJoined = $operation->items->pluck('item_name')->implode(' ');
                                        $searchIndex = mb_strtolower(implode(' ', array_filter([
                                            $operation->title,
                                            $presenter->resolvedFromLocation(),
                                            $presenter->resolvedToLocation(),
                                            $operation->section?->name,
                                            $operation->notes,
                                            $itemNamesJoined,
                                        ])));
                                        $totalItems = $presenter->totalItemsCount();
                                        $checkedItems = $presenter->checkedItemsCount();
                                        $isCompactByDefault = $totalItems >= 6;
                                    @endphp

                                    <article data-operation-card
                                        data-operation-id="{{ $operation->id }}"
                                        data-operation='@json($presenter->toModalPayload())'
                                        data-phase="{{ $operation->day_phase }}"
                                        data-section-id="{{ $operation->section_id ?? '' }}"
                                        data-operator-type="{{ $operation->operator_type }}"
                                        data-witness-required="{{ $operation->witness_required ? '1' : '0' }}"
                                        data-search-text="{{ $searchIndex }}"
                                        class="rounded-xl border shadow-2xs p-3.5 sm:p-4 space-y-2.5 transition {{ $presenter->cardHighlightClass() }}">

                                        <!-- 上段: バッジ群・進捗トグル・操作ボタン -->
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <div class="flex flex-wrap items-center gap-1.5 min-w-0">
                                                <!-- 時間帯 -->
                                                @if($presenter->formattedTimeRange())
                                                    <span class="px-2 py-0.5 rounded-md bg-slate-900 text-white font-mono text-xs font-bold shrink-0">
                                                        {{ $presenter->formattedTimeRange() }}
                                                    </span>
                                                @else
                                                    <span class="px-2 py-0.5 rounded-md bg-amber-100 text-amber-800 border border-amber-300 text-[11px] font-bold shrink-0">
                                                        ⚠️ 時刻未定
                                                    </span>
                                                @endif

                                                <!-- 作業種別 -->
                                                <span class="inline-flex items-center space-x-1 px-2 py-0.5 rounded-md text-[11px] font-bold border {{ $operation->operation_type_enum->ganttBadgeClass() }}">
                                                    <span>{{ $operation->operation_type_enum->icon() }}</span>
                                                    <span>{{ $presenter->operationTypeShortLabel() }}</span>
                                                </span>

                                                <!-- 立会必須 -->
                                                @if($operation->witness_required)
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-red-50 text-red-700 border border-red-200 text-[11px] font-bold">
                                                        👁️ 立会必須{{ $operation->witnessStaff ? " ({$operation->witnessStaff->name})" : '' }}
                                                    </span>
                                                @endif

                                                <!-- 主担当班 -->
                                                @if($operation->section)
                                                    <span class="inline-flex items-center space-x-1 px-2 py-0.5 rounded-md bg-indigo-50 text-indigo-800 border border-indigo-200 text-[11px] font-bold">
                                                        <span>{{ $operation->section->icon }}</span>
                                                        <span>{{ $operation->section->name }}</span>
                                                    </span>
                                                @endif

                                                <!-- 作業主体 -->
                                                <span class="inline-flex items-center space-x-1 px-2 py-0.5 rounded-md border text-[11px] font-bold {{ $operation->operator_type_enum->badgeClasses() }}">
                                                    <span>{{ $operation->operator_type_enum->icon() }}</span>
                                                    <span>{{ $presenter->operatorShortLabel() }}</span>
                                                </span>
                                            </div>

                                            <!-- 右側: 進捗1タップ切替 + 編集/削除 -->
                                            <div class="flex items-center space-x-1.5 shrink-0">
                                                @can('update', $operation)
                                                    <button type="button"
                                                        data-action="cycle-operation-status"
                                                        data-status-url="{{ route('logistics.operations.update-status', $operation) }}"
                                                        data-current-status="{{ $operation->status }}"
                                                        title="クリックで進捗を切替（計画中 → 進行中 → 完了）"
                                                        class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-lg text-xs font-bold border transition cursor-pointer hover:opacity-80 {{ $operation->status_enum->badgeClasses() }}">
                                                        <span>{{ $operation->status_enum->icon() }}</span>
                                                        <span>{{ $presenter->statusLabel() }}</span>
                                                    </button>

                                                    <button type="button"
                                                        data-action="open-operation-edit"
                                                        class="inline-flex items-center space-x-1 px-2.5 py-1 bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200 rounded-lg text-xs font-bold transition cursor-pointer"
                                                        title="作業(便)を編集">
                                                        <span>✏️</span>
                                                        <span>編集</span>
                                                    </button>
                                                @else
                                                    <span class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-lg text-xs font-bold border {{ $operation->status_enum->badgeClasses() }}">
                                                        <span>{{ $operation->status_enum->icon() }}</span>
                                                        <span>{{ $presenter->statusLabel() }}</span>
                                                    </span>
                                                @endcan

                                                @can('delete', $operation)
                                                    <form action="{{ route('logistics.operations.destroy', $operation) }}" method="POST" class="inline"
                                                        data-confirm="搬入出作業「{{ $operation->title }}」を削除しますか？">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit"
                                                            class="inline-flex items-center space-x-1 px-2.5 py-1 bg-red-50 hover:bg-red-100 text-red-600 border border-red-200 rounded-lg text-xs font-bold transition cursor-pointer"
                                                            title="作業(便)を削除">
                                                            <span>🗑️</span>
                                                            <span>削除</span>
                                                        </button>
                                                    </form>
                                                @endcan
                                            </div>
                                        </div>

                                        <!-- 中段: 作業タイトル（閲覧専用詳細モーダル起動） & 移動ルート -->
                                        <div class="space-y-1">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <button type="button"
                                                    data-action="open-operation-detail"
                                                    class="text-sm sm:text-base font-bold text-slate-900 hover:text-indigo-600 hover:underline transition text-left cursor-pointer"
                                                    title="詳細を表示">
                                                    {{ $operation->title }}
                                                </button>
                                                @if($operation->target_date)
                                                    <span class="text-[11px] font-mono text-slate-400">
                                                        {{ $operation->target_date->format('Y-m-d') }}
                                                    </span>
                                                @endif
                                            </div>

                                            <div class="flex flex-wrap items-center gap-1.5 text-xs">
                                                <span class="text-slate-600 font-medium">📍 {{ $presenter->resolvedFromLocation() }}</span>
                                                <span class="text-indigo-600 font-bold">➔</span>
                                                <span class="text-slate-900 font-bold">🏁 {{ $presenter->resolvedToLocation() }}</span>
                                            </div>
                                        </div>

                                        <!-- 対象機材・荷物チェックリスト -->
                                        @if($totalItems > 0)
                                            <div class="pt-2 border-t border-slate-200/80 space-y-2">
                                                <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                                                    <span class="font-bold text-slate-700" data-items-progress-label>
                                                        対象機材・荷物 ({{ $presenter->itemsProgressLabel() }})
                                                    </span>

                                                    <div class="flex items-center gap-2">
                                                        @if($isCompactByDefault)
                                                            <button type="button"
                                                                data-action="toggle-items-expand"
                                                                data-expanded="0"
                                                                class="px-2 py-0.5 bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 rounded-md text-[11px] font-bold transition cursor-pointer">
                                                                ▸ {{ $totalItems }}品目を展開表示
                                                            </button>
                                                        @endif

                                                        @can('update', $operation)
                                                            <button type="button"
                                                                data-action="check-all-items"
                                                                data-check-all-url="{{ route('logistics.operations.check-all', $operation) }}"
                                                                data-next-checked="{{ $checkedItems < $totalItems ? '1' : '0' }}"
                                                                class="px-2 py-0.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 rounded-md text-[11px] font-bold transition cursor-pointer">
                                                                {{ $checkedItems < $totalItems ? '☑ すべて確認済にする' : '☐ 確認をすべて解除' }}
                                                            </button>
                                                        @endcan
                                                    </div>
                                                </div>

                                                @if($isCompactByDefault)
                                                    <div data-items-summary-line class="text-xs text-slate-600">
                                                        {{ $operation->items->take(5)->pluck('item_name')->implode(' / ') }} 他 {{ $totalItems - 5 }}品目
                                                    </div>
                                                @endif

                                                <div data-items-grid class="{{ $isCompactByDefault ? 'hidden ' : '' }}flex flex-wrap gap-1.5">
                                                    @foreach($operation->items as $item)
                                                        @php
                                                            $qtyLabel = $item->formattedQuantity();
                                                            $chipClass = $item->is_checked
                                                                ? 'bg-emerald-50 text-emerald-800 border-emerald-300'
                                                                : 'bg-white text-slate-800 border-slate-300 hover:border-indigo-400';
                                                        @endphp
                                                        @can('update', $operation)
                                                            <button type="button"
                                                                data-action="toggle-item-check"
                                                                data-item-id="{{ $item->id }}"
                                                                data-toggle-url="{{ route('logistics.operations.items.toggle', [$operation, $item]) }}"
                                                                data-checked="{{ $item->is_checked ? '1' : '0' }}"
                                                                class="inline-flex items-center space-x-1.5 px-2.5 py-1 rounded-lg border text-xs font-bold transition cursor-pointer {{ $chipClass }}">
                                                                <span data-check-icon class="font-mono">{{ $item->is_checked ? '☑' : '☐' }}</span>
                                                                <span>{{ $item->item_name }}</span>
                                                                @if($qtyLabel !== '')
                                                                    <span class="font-mono text-[11px] opacity-80">{{ $qtyLabel }}</span>
                                                                @endif
                                                            </button>
                                                        @else
                                                            <span class="inline-flex items-center space-x-1.5 px-2.5 py-1 rounded-lg border text-xs font-bold {{ $chipClass }}">
                                                                <span class="font-mono">{{ $item->is_checked ? '☑' : '☐' }}</span>
                                                                <span>{{ $item->item_name }}</span>
                                                                @if($qtyLabel !== '')
                                                                    <span class="font-mono text-[11px] opacity-80">{{ $qtyLabel }}</span>
                                                                @endif
                                                            </span>
                                                        @endcan
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endif

                                        <!-- 申し送りメモ -->
                                        @if(filled($operation->notes))
                                            <div class="text-[11px] text-slate-600 bg-slate-50/80 border border-slate-200/70 rounded-lg px-2.5 py-1.5">
                                                💬 {{ $operation->notes }}
                                            </div>
                                        @endif
                                    </article>
                                @endforeach
                            </div>
                        </section>
                    @endif
                @endforeach
            </div>

            <div id="logistics-filter-empty-state" class="hidden bg-white rounded-xl border border-slate-200 p-8 text-center text-slate-500 space-y-2">
                <span class="text-3xl block">🔍</span>
                <p class="font-bold text-slate-700">絞り込み条件に一致する搬入出作業はありません</p>
                <p class="text-xs text-slate-400">検索キーワードや担当班・作業主体の条件を変更してください。</p>
            </div>
        @endif
    @endif
</div>

@if($edition)
    <x-logistics.operation-detail-modal />

    @can('create', \App\Models\LogisticsOperation::class)
        <x-logistics.operation-form-modal
            :edition="$edition"
            :equipments="$equipments"
            :quick-groups="$quickGroups"
            :locations="$locations"
            :sections="$sections"
            :staffs="$staffs"
            :edition-dates="$editionDates" />

        <x-logistics.clone-edition-modal
            :edition="$edition"
            :source-editions="$sourceEditions" />
    @endcan
@endif

@vite(['resources/js/logistics.js'])
</x-layouts.app>
