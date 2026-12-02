<x-layouts.app :title="($edition?->name ?? '搬入出逆引き') . ' - 拠点・機材から逆引き'">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3.5 space-y-3.5">

        <x-page-header
            title="拠点・機材から逆引き"
            icon="🔍"
            :description="$edition ? '「' . $edition->name . '」の搬入出作業（便）を拠点別入出庫・機材別の動きとして自動集計して確認します。' : '開催回次ごとの拠点・機材逆引きを表示します。'">
            <x-slot:breadcrumbs>
                <span class="text-slate-500">⏱️ 運行・人員</span>
                <span class="text-slate-300">/</span>
                <a href="{{ route('logistics.index', $edition ? ['festival_edition_id' => $edition->id] : []) }}" class="hover:text-indigo-600 transition flex items-center space-x-1 shrink-0">
                    <span>🚚</span>
                    <span>搬入出計画</span>
                </a>
                <span class="text-slate-300">/</span>
                <span class="text-slate-700 font-bold truncate">🔍 拠点・機材から逆引き</span>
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
                active="lookup"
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
            <!-- モード切替バー -->
            <div class="bg-slate-50 border border-slate-200 rounded-xl p-3 shadow-2xs flex flex-wrap items-center justify-between gap-2.5">
                <div class="inline-flex items-center p-1 bg-slate-200/70 rounded-xl" id="lookup-mode-tabs">
                    <button type="button" data-lookup-mode="locations"
                        class="px-3 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer bg-indigo-600 text-white shadow-2xs">
                        📍 拠点別の入出庫でみる
                    </button>
                    <button type="button" data-lookup-mode="equipments"
                        class="px-3 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer bg-white text-slate-700 hover:text-slate-900 ml-1">
                        📦 機材ごとの動きでみる
                    </button>
                </div>

                <div class="relative">
                    <input type="text" id="logistics-lookup-search" placeholder="拠点名・機材名・作業名で検索..."
                        class="pl-7 pr-3 py-1.5 bg-white border border-slate-300 rounded-lg text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500 w-56 sm:w-64">
                    <span class="absolute left-2.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs">🔍</span>
                </div>
            </div>

            <!-- 1. 拠点別 入出庫パネル -->
            <div id="lookup-locations-panel" class="space-y-3">
                @foreach($locationEntries as $entry)
                    @php
                        $loc = $entry['location'];
                        $movements = $entry['movements'];
                    @endphp
                    <details data-lookup-card
                        data-lookup-search="{{ mb_strtolower($loc->name . ' ' . $movements->map(fn ($m) => $m['operation']->title)->implode(' ')) }}"
                        class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden group"
                        {{ $movements->isNotEmpty() ? 'open' : '' }}>
                        <summary class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between gap-2 cursor-pointer hover:bg-slate-100/70 transition select-none">
                            <div class="flex items-center space-x-2 min-w-0">
                                <span class="w-4 shrink-0 text-center text-slate-400 group-open:rotate-90 transition-transform duration-150 inline-block text-xs">▶</span>
                                <span class="font-bold text-sm text-slate-900">📍 {{ $loc->name }}</span>
                                <span class="text-[11px] px-2 py-0.5 rounded bg-white border border-slate-200 text-slate-600 font-medium">
                                    {{ $loc->presenter()->typeLabel() }}
                                </span>
                            </div>
                            <div class="flex items-center space-x-2 text-xs font-mono shrink-0">
                                <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 font-bold">
                                    📥 搬入 {{ $entry['in_count'] }}
                                </span>
                                <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 border border-amber-200 font-bold">
                                    📤 搬出 {{ $entry['out_count'] }}
                                </span>
                            </div>
                        </summary>

                        @if($movements->isEmpty())
                            <div class="p-4 text-center text-xs text-slate-400">
                                この拠点を発着する搬入出作業はまだ登録されていません。
                            </div>
                        @else
                            <div class="overflow-x-auto">
                                <table class="w-full text-left text-xs border-collapse">
                                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold">
                                        <tr>
                                            <th class="py-2 px-3.5 whitespace-nowrap">日時 / フェーズ</th>
                                            <th class="py-2 px-3.5 whitespace-nowrap">入/出</th>
                                            <th class="py-2 px-3.5">搬入出作業（便）</th>
                                            <th class="py-2 px-3.5 whitespace-nowrap">相手先</th>
                                            <th class="py-2 px-3.5">対象機材・荷物</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @foreach($movements as $mv)
                                            @php
                                                $op = $mv['operation'];
                                                $presenter = $op->presenter();
                                            @endphp
                                            <tr class="hover:bg-slate-50/70 transition">
                                                <td class="py-2.5 px-3.5 whitespace-nowrap font-mono">
                                                    <div class="font-bold text-slate-800">
                                                        {{ $op->target_date?->format('m/d') ?: '未定' }}
                                                        {{ $presenter->formattedTimeRange() ?: '' }}
                                                    </div>
                                                    <span class="text-[10px] text-slate-500">{{ $presenter->phaseShortLabel() }}</span>
                                                </td>
                                                <td class="py-2.5 px-3.5 whitespace-nowrap">
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold border {{ $mv['direction'] === 'in' ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-amber-50 text-amber-800 border-amber-200' }}">
                                                        {{ $mv['direction_icon'] }} {{ $mv['direction_label'] }}
                                                    </span>
                                                </td>
                                                <td class="py-2.5 px-3.5 font-bold text-slate-900">
                                                    <a href="{{ route('logistics.index', ['festival_edition_id' => $edition->id, 'phase' => $op->day_phase]) }}"
                                                        class="hover:text-indigo-600 hover:underline">
                                                        {{ $op->title }}
                                                    </a>
                                                </td>
                                                <td class="py-2.5 px-3.5 text-slate-600 whitespace-nowrap">
                                                    {{ $mv['counterpart'] }}
                                                </td>
                                                <td class="py-2.5 px-3.5 text-slate-700">
                                                    @if($op->items->isEmpty())
                                                        <span class="text-slate-400">明細なし</span>
                                                    @else
                                                        {{ $op->items->map(fn ($i) => $i->item_name . ($i->formattedQuantity() ? " ({$i->formattedQuantity()})" : ''))->implode(' / ') }}
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </details>
                @endforeach
            </div>

            <!-- 2. 機材別 動きパネル -->
            <div id="lookup-equipments-panel" class="hidden space-y-3">
                @foreach($equipmentEntries as $entry)
                    @php
                        $eq = $entry['equipment'];
                        $rows = $entry['rows'];
                    @endphp
                    <details data-lookup-card
                        data-lookup-search="{{ mb_strtolower($eq->name . ' ' . ($eq->specification ?? '') . ' ' . $rows->map(fn ($r) => $r['operation']->title)->implode(' ')) }}"
                        class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden group"
                        {{ $rows->isNotEmpty() ? 'open' : '' }}>
                        <summary class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between gap-2 cursor-pointer hover:bg-slate-100/70 transition select-none">
                            <div class="flex items-center space-x-2 min-w-0">
                                <span class="w-4 shrink-0 text-center text-slate-400 group-open:rotate-90 transition-transform duration-150 inline-block text-xs">▶</span>
                                <span class="font-bold text-sm text-slate-900">{{ $eq->type_enum->icon() }} {{ $eq->name }}</span>
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold border {{ $eq->type_enum->badgeClasses() }}">
                                    {{ $eq->type_enum->shortLabel() }}
                                </span>
                                @if($eq->presenter()->formattedQuantity())
                                    <span class="text-xs font-mono text-slate-600 font-bold">{{ $eq->presenter()->formattedQuantity() }}</span>
                                @endif
                            </div>
                            <span class="px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200 text-xs font-mono font-bold shrink-0">
                                {{ $rows->count() }} 便
                            </span>
                        </summary>

                        @if($rows->isEmpty())
                            <div class="p-4 text-center text-xs text-slate-400">
                                この資機材を含む搬入出作業はまだ登録されていません。
                            </div>
                        @else
                            <div class="overflow-x-auto">
                                <table class="w-full text-left text-xs border-collapse">
                                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold">
                                        <tr>
                                            <th class="py-2 px-3.5 whitespace-nowrap">フェーズ / 日時</th>
                                            <th class="py-2 px-3.5">搬入出作業（便）</th>
                                            <th class="py-2 px-3.5">出発 ➔ 到着</th>
                                            <th class="py-2 px-3.5 whitespace-nowrap">運搬数量</th>
                                            <th class="py-2 px-3.5 whitespace-nowrap">検品</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @foreach($rows as $row)
                                            @php
                                                $op = $row['operation'];
                                                $presenter = $op->presenter();
                                                $item = $row['items']->first();
                                            @endphp
                                            <tr class="hover:bg-slate-50/70 transition">
                                                <td class="py-2.5 px-3.5 whitespace-nowrap font-mono">
                                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-bold border {{ $presenter->phaseBadgeClass() }}">
                                                        {{ $presenter->phaseShortLabel() }}
                                                    </span>
                                                    <span class="ml-1 text-slate-700">{{ $op->target_date?->format('m/d') ?: '未定' }} {{ $presenter->formattedTimeRange() }}</span>
                                                </td>
                                                <td class="py-2.5 px-3.5 font-bold text-slate-900">
                                                    <a href="{{ route('logistics.index', ['festival_edition_id' => $edition->id, 'phase' => $op->day_phase]) }}"
                                                        class="hover:text-indigo-600 hover:underline">
                                                        {{ $op->operation_type_enum->icon() }} {{ $op->title }}
                                                    </a>
                                                </td>
                                                <td class="py-2.5 px-3.5 text-slate-700 whitespace-nowrap">
                                                    {{ $presenter->resolvedFromLocation() }} ➔ {{ $presenter->resolvedToLocation() }}
                                                </td>
                                                <td class="py-2.5 px-3.5 font-mono font-bold text-slate-800 whitespace-nowrap">
                                                    {{ $item?->formattedQuantity() ?: '—' }}
                                                </td>
                                                <td class="py-2.5 px-3.5 whitespace-nowrap">
                                                    @if($item?->is_checked)
                                                        <span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200 text-[11px] font-bold">☑ 済</span>
                                                    @else
                                                        <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 border border-slate-200 text-[11px] font-bold">☐ 未</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </details>
                @endforeach

                @if($freeTextRows->isNotEmpty())
                    <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
                        <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 font-bold text-xs text-slate-800">
                            📝 マスター外の自由入力荷物
                        </div>
                        <div class="p-4 space-y-2 text-xs">
                            @foreach($freeTextRows as $row)
                                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2 last:border-0 last:pb-0">
                                    <span class="font-bold text-slate-800">{{ $row['operation']->title }}</span>
                                    <span class="text-slate-600">
                                        {{ $row['items']->map(fn ($i) => $i->item_name . ($i->formattedQuantity() ? " ({$i->formattedQuantity()})" : ''))->implode(' / ') }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        @endif
    </div>

    @vite(['resources/js/logistics-lookup.js'])
</x-layouts.app>
