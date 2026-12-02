<x-layouts.app :title="($edition?->name ?? '搬入出タイムライン') . ' - 班別搬入出タイムライン'">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3.5 space-y-3.5">

        <x-page-header
            title="搬入出タイムライン（班別・作業主体別）"
            icon="📊"
            :description="$edition ? '「' . $edition->name . '」の搬入出作業を担当班・作業主体軸のガントチャートで俯瞰します。' : '開催回次ごとの搬入出タイムラインを表示します。'">
            <x-slot:breadcrumbs>
                <span class="text-slate-500">⏱️ 運行・人員</span>
                <span class="text-slate-300">/</span>
                <a href="{{ route('logistics.index', $edition ? ['festival_edition_id' => $edition->id] : []) }}" class="hover:text-indigo-600 transition flex items-center space-x-1 shrink-0">
                    <span>🚚</span>
                    <span>搬入出計画</span>
                </a>
                <span class="text-slate-300">/</span>
                <span class="text-slate-700 font-bold truncate">📊 班別タイムライン</span>
            </x-slot:breadcrumbs>

            @if($edition)
                <x-slot:badges>
                    <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-indigo-50 text-indigo-800 border border-indigo-200 whitespace-nowrap">
                        🗓️ {{ $edition->name }}
                    </span>
                </x-slot:badges>
                <x-slot:actions>
                    <x-ui.button variant="header-action" :href="route('logistics.print', ['festival_edition_id' => $edition->id])" target="_blank">
                        <span>📄</span>
                        <span>搬入出指示書PDF</span>
                    </x-ui.button>
                </x-slot:actions>
            @endif
        </x-page-header>

        @if($edition)
            <x-section-tabs
                label="搬入出ビュー切り替え"
                active="timeline"
                :tabs="[
                    ['key' => 'board', 'label' => '搬入出ボード', 'icon' => '📋', 'url' => route('logistics.index', ['festival_edition_id' => $edition->id])],
                    ['key' => 'timeline', 'label' => '班別タイムライン', 'icon' => '📊', 'url' => route('logistics.timeline', ['festival_edition_id' => $edition->id])],
                    ['key' => 'lookup', 'label' => '拠点・機材から逆引き', 'icon' => '🔍', 'url' => route('logistics.lookup', ['festival_edition_id' => $edition->id])],
                    ['key' => 'rentals', 'label' => 'レンタル数量・料金', 'icon' => '💴', 'url' => route('logistics.rentals.index', ['festival_edition_id' => $edition->id])],
                ]" />
        @endif

        @if(! $edition)
            <div class="bg-white border border-slate-200 rounded-xl p-8 text-center text-slate-500 text-sm">
                表示対象の開催回次がありません。
            </div>
        @else
            <!-- フィルターバー -->
            <div class="bg-white border border-slate-200 rounded-xl p-3 shadow-2xs flex flex-col lg:flex-row lg:items-center justify-between gap-3 print:hidden">
                <div class="flex flex-wrap items-center gap-2 flex-1">
                    <span class="text-xs font-bold text-slate-700">🔍 絞り込み:</span>

                    <input type="text" id="logistics-timeline-search" placeholder="担当班・作業名・機材名で検索..."
                        class="px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-800 focus:bg-white focus:outline-none focus:ring-1 focus:ring-indigo-500 w-56">

                    <div class="flex flex-wrap items-center gap-1.5" id="timeline-operator-filters">
                        <button type="button" data-filter-operator="all"
                            class="px-2.5 py-1 rounded-lg text-xs font-bold border transition cursor-pointer bg-indigo-600 text-white border-indigo-600">
                            すべて
                        </button>
                        <button type="button" data-filter-operator="committee"
                            class="px-2.5 py-1 rounded-lg text-xs font-bold border transition cursor-pointer bg-white text-slate-700 border-slate-200 hover:bg-slate-50">
                            👥 委員会・各班
                        </button>
                        <button type="button" data-filter-operator="event_company"
                            class="px-2.5 py-1 rounded-lg text-xs font-bold border transition cursor-pointer bg-white text-slate-700 border-slate-200 hover:bg-slate-50">
                            🏢 イベント会社
                        </button>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-1.5" id="timeline-status-filters">
                    <span class="text-xs font-bold text-slate-600 mr-1">進捗:</span>
                    <button type="button" data-filter-status="all"
                        class="px-2.5 py-1 rounded-lg text-xs font-bold border transition cursor-pointer bg-slate-800 text-white border-slate-800">
                        全て (<span data-status-count="total">{{ $totalCount }}</span>)
                    </button>
                    <button type="button" data-filter-status="planned"
                        class="px-2.5 py-1 rounded-lg text-xs font-bold border transition cursor-pointer bg-white text-slate-700 border-slate-200 hover:bg-slate-50">
                        計画中 (<span data-status-count="planned">{{ $plannedCount }}</span>)
                    </button>
                    <button type="button" data-filter-status="in_progress"
                        class="px-2.5 py-1 rounded-lg text-xs font-bold border transition cursor-pointer bg-white text-slate-700 border-slate-200 hover:bg-slate-50">
                        進行中 (<span data-status-count="in_progress">{{ $inProgressCount }}</span>)
                    </button>
                    <button type="button" data-filter-status="completed"
                        class="px-2.5 py-1 rounded-lg text-xs font-bold border transition cursor-pointer bg-white text-slate-700 border-slate-200 hover:bg-slate-50">
                        完了 (<span data-status-count="completed">{{ $completedCount }}</span>)
                    </button>
                </div>
            </div>

            <!-- 日付別タイムラインブロック -->
            @forelse($dateBlocks as $block)
                <section class="space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2 bg-slate-100 border border-slate-300 rounded-xl px-3.5 py-2 shadow-2xs">
                        <div class="flex items-center space-x-2">
                            <h2 class="text-sm font-bold text-slate-900 flex items-center space-x-1.5">
                                <span>📅</span>
                                <span>{{ $block['date_formatted'] }}</span>
                            </h2>
                            <span class="px-2 py-0.5 rounded text-[11px] font-bold border {{ $block['is_festival_day'] ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-slate-700 border-slate-300' }}">
                                {{ $block['label'] }}
                            </span>
                        </div>
                        <div class="text-xs font-mono font-bold text-slate-600">
                            作業(便): {{ $block['operations_count'] }}件
                        </div>
                    </div>

                    <div class="bg-white border border-slate-300 rounded-xl shadow-xs overflow-x-auto">
                        <table class="w-full border-collapse text-left text-xs">
                            <thead>
                                <tr class="bg-slate-800 text-white select-none">
                                    <th scope="col" class="sticky left-0 z-20 bg-slate-900 border-r border-slate-700 p-2.5 w-[220px] min-w-[220px]">
                                        担当班 / 作業主体
                                    </th>
                                    @foreach($block['time_slots'] as $slot)
                                        <th scope="col" class="border-r border-slate-700 p-2 text-center font-mono text-[11px] min-w-[75px] w-[75px]">
                                            {{ $slot['time'] }}
                                        </th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200">
                                @forelse($actorRows as $actorRow)
                                    @php
                                        $actorKey = $actorRow['key'];
                                    @endphp
                                    <tr class="actor-row hover:bg-slate-50/80 transition"
                                        data-actor-label="{{ mb_strtolower($actorRow['label']) }}"
                                        data-actor-operator="{{ $actorRow['operator_type'] }}">

                                        <td class="sticky left-0 z-10 bg-white border-r border-slate-300 px-3 py-2.5 align-middle shadow-xs">
                                            <div class="flex items-center space-x-2">
                                                <span class="px-2 py-0.5 rounded-md text-xs font-bold border {{ $actorRow['badge_class'] }}">
                                                    {{ $actorRow['icon'] }} {{ $actorRow['label'] }}
                                                </span>
                                            </div>
                                        </td>

                                        @foreach($block['time_slots'] as $sIdx => $slot)
                                            @php
                                                $cell = $block['grid'][$actorKey][$sIdx] ?? ['type' => 'empty'];
                                            @endphp

                                            @if($cell['type'] === 'operation')
                                                @php
                                                    $op = $cell['operation'];
                                                    $presenter = $op->presenter();
                                                    $itemsCount = $presenter->totalItemsCount();
                                                    $itemNames = $op->items->pluck('item_name')->implode(' ');
                                                @endphp
                                                <td colspan="{{ $cell['colspan'] }}" class="p-1 border-r border-slate-300 align-middle">
                                                    <div data-timeline-op-card
                                                        data-operation-id="{{ $op->id }}"
                                                        data-status="{{ $op->status }}"
                                                        data-status-url="{{ route('logistics.operations.update-status', $op) }}"
                                                        data-search-text="{{ mb_strtolower($op->title . ' ' . $itemNames . ' ' . $presenter->resolvedFromLocation() . ' ' . $presenter->resolvedToLocation()) }}"
                                                        class="p-2 rounded-lg border {{ $cell['badge_bg'] }} text-xs shadow-2xs hover:shadow-md transition space-y-1">
                                                        <div class="font-bold truncate leading-tight flex items-center justify-between gap-1.5">
                                                            <a href="{{ route('logistics.index', ['festival_edition_id' => $edition->id, 'phase' => $op->day_phase]) }}"
                                                                class="truncate hover:underline"
                                                                title="{{ $op->title }} ({{ $presenter->formattedTimeRange() }})">
                                                                {{ $op->operation_type_enum->icon() }} {{ $op->title }}
                                                                @if($op->witness_required)
                                                                    <span>👁️</span>
                                                                @endif
                                                            </a>
                                                            <span class="text-[10px] font-mono shrink-0 opacity-80">
                                                                {{ $presenter->formattedTimeRange() }}
                                                            </span>
                                                        </div>

                                                        <div class="text-[10px] flex items-center justify-between gap-1.5 opacity-90">
                                                            <span class="truncate">
                                                                {{ $presenter->resolvedFromLocation() }} ➔ {{ $presenter->resolvedToLocation() }}
                                                                @if($itemsCount > 0)
                                                                    <span class="font-mono font-bold ml-1">({{ $itemsCount }}品目)</span>
                                                                @endif
                                                            </span>

                                                            @can('update', $op)
                                                                <button type="button"
                                                                    data-action="timeline-cycle-status"
                                                                    title="クリックで進捗を切替（計画中 → 進行中 → 完了）"
                                                                    class="px-1.5 py-0.5 rounded text-[10px] font-bold border {{ $op->status_enum->badgeClasses() }} cursor-pointer hover:opacity-80 transition shrink-0">
                                                                    {{ $op->status_enum->icon() }} {{ $presenter->statusLabel() }}
                                                                </button>
                                                            @else
                                                                <span class="px-1.5 py-0.5 rounded text-[10px] font-bold border {{ $op->status_enum->badgeClasses() }} shrink-0">
                                                                    {{ $op->status_enum->icon() }} {{ $presenter->statusLabel() }}
                                                                </span>
                                                            @endcan
                                                        </div>
                                                    </div>
                                                </td>
                                            @elseif($cell['type'] === 'empty')
                                                <td class="p-1 border-r border-slate-200 text-center align-middle">
                                                    <span class="text-slate-300 font-mono text-[10px] select-none">-</span>
                                                </td>
                                            @endif
                                        @endforeach
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ count($block['time_slots']) + 1 }}" class="p-6 text-center text-slate-500">
                                            この日程に表示する担当班・作業主体はありません。
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if($block['unspecified_time_operations']->isNotEmpty())
                        <div class="bg-amber-50/70 border border-amber-200 rounded-xl px-3.5 py-2.5 text-xs space-y-1.5">
                            <div class="font-bold text-amber-900 flex items-center space-x-1.5">
                                <span>⏰</span>
                                <span>{{ $block['date_formatted'] }} の時間未指定作業（{{ $block['unspecified_time_operations']->count() }}件）</span>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                @foreach($block['unspecified_time_operations'] as $uOp)
                                    <a href="{{ route('logistics.index', ['festival_edition_id' => $edition->id, 'phase' => $uOp->day_phase]) }}"
                                        class="inline-flex items-center space-x-1.5 px-2.5 py-1 bg-white border border-amber-300 rounded-lg text-slate-800 hover:border-indigo-400 transition shadow-2xs">
                                        <span class="font-bold">{{ $uOp->operation_type_enum->icon() }} {{ $uOp->title }}</span>
                                        <span class="text-[10px] text-slate-500">({{ $uOp->presenter()->resolvedFromLocation() }} ➔ {{ $uOp->presenter()->resolvedToLocation() }})</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </section>
            @empty
                <div class="bg-white border border-slate-200 rounded-xl p-8 text-center text-slate-500 text-sm">
                    表示対象の運行日程または搬入出作業がありません。
                </div>
            @endforelse

            @if($unspecifiedDateOperations->isNotEmpty())
                <section class="bg-amber-50 border border-amber-300 rounded-xl p-3.5 space-y-2">
                    <h3 class="text-xs font-bold text-amber-900 flex items-center space-x-1.5">
                        <span>⚠️</span>
                        <span>実施日未指定の搬入出作業（{{ $unspecifiedDateOperations->count() }}件）</span>
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-2 text-xs">
                        @foreach($unspecifiedDateOperations as $uDateOp)
                            <a href="{{ route('logistics.index', ['festival_edition_id' => $edition->id, 'phase' => $uDateOp->day_phase]) }}"
                                class="p-2 bg-white border border-amber-200 rounded-lg hover:border-indigo-400 transition space-y-0.5">
                                <div class="font-bold text-slate-900 truncate">{{ $uDateOp->operation_type_enum->icon() }} {{ $uDateOp->title }}</div>
                                <div class="text-[11px] text-slate-600 truncate">
                                    {{ $uDateOp->presenter()->resolvedFromLocation() }} ➔ {{ $uDateOp->presenter()->resolvedToLocation() }}
                                </div>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif
        @endif
    </div>

    @vite(['resources/js/logistics-timeline.js'])
</x-layouts.app>
