<x-layouts.app :title="($edition?->name ?? 'レンタル料内訳表') . ' - レンタル資機材 数量・レンタル料内訳表'">
<div class="max-w-full mx-auto px-4 sm:px-6 lg:px-8 py-3.5 space-y-3.5">

    <!-- 1. ページヘッダー -->
    <x-page-header
        title="レンタル資機材 数量・レンタル料内訳表"
        icon="📊"
        :description="$edition ? '「' . $edition->name . '」の設定済みグループ・ブース／設備別レンタル資機材内訳を確認し、A4横PDFを出力します。' : '開催回次ごとの資機材レンタル料内訳表を表示します。'">
        <x-slot:breadcrumbs>
            <span class="text-slate-500">⏱️ 運行・人員・資機材</span>
            <span class="text-slate-300">/</span>
            <a href="{{ route('equipments.rentals.index', $edition ? ['festival_edition_id' => $edition->id] : []) }}" class="text-slate-500 hover:text-indigo-600 transition">💴 レンタル数量・料金</a>
            <span class="text-slate-300">/</span>
            <span class="text-slate-700 font-bold truncate">📊 内訳表</span>
        </x-slot:breadcrumbs>

        @if($edition)
            <x-slot:badges>
                <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-indigo-50 text-indigo-800 border border-indigo-200 whitespace-nowrap">
                    🗓️ {{ $edition->name }}
                </span>
            </x-slot:badges>

            <x-slot:actions>
                <x-ui.button variant="header-action" :href="route('equipments.rentals.index', ['festival_edition_id' => $edition->id])">
                    <span>💴</span>
                    <span>数量・料金管理</span>
                </x-ui.button>
                <x-ui.button variant="header-action" id="btn-download-rental-order-pdf" :href="route('equipments.rentals.pdf', ['festival_edition_id' => $edition->id])" data-pdf-download="1" data-download-label="内訳書PDF" data-loading-label="ダウンロード中..." data-default-filename="rental_order_{{ $edition->year }}.pdf">
                    <span>📄</span>
                    <span>内訳書PDF</span>
                </x-ui.button>
                <x-ui.button variant="header-action" id="btn-download-breakdown-pdf" :href="route('equipments.rentals.breakdown.pdf', ['festival_edition_id' => $edition->id, 'include_zero_columns' => $matrix->includeZeroColumns ? 1 : 0])" data-pdf-download="1" data-download-label="内訳表PDF" data-loading-label="ダウンロード中..." data-default-filename="rental_breakdown_{{ $edition->year }}.pdf">
                    <span>📑</span>
                    <span>内訳表PDF</span>
                </x-ui.button>
                @can('update', \App\Models\RentalOrder::class)
                    <x-ui.button variant="header-action" id="btn-open-group-manager">
                        <span>⚙️</span>
                        <span>グループ設定</span>
                    </x-ui.button>
                @endcan
            </x-slot:actions>
        @endif
    </x-page-header>

    <x-section-tabs label="資機材手配・レンタルセクション" active="rental-breakdown" :tabs="\App\Presenters\NavigationPresenter::equipmentOpsTabs($edition?->id)" />

    <x-ui.validation-errors title="設定の保存内容に不備があります" />

    @if(! $edition || ! $matrix)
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
        @php
            $totals = $matrix->totals;
            $detailCount = count($matrix->detailColumns());
            $groupCount = count($matrix->groups);
            $eqSubtotalDiff = $totals->equipmentSubtotal - $matrix->breakdownEquipmentSubtotal;
        @endphp

        <!-- 2. 4列 KPI サマリーカード -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <div class="text-[11px] font-bold text-slate-500 flex items-center justify-between">
                    <span>全体 税込合計（発注基準）</span>
                    <span class="text-base">💴</span>
                </div>
                <div class="mt-1 flex items-baseline space-x-1">
                    <span class="text-2xl font-bold font-mono text-indigo-700">¥{{ number_format($totals->totalInclTax) }}</span>
                </div>
                <div class="mt-1 text-[10px] text-slate-500 font-mono">
                    税抜 ¥{{ number_format($totals->subtotalExclTax) }} ／ 税{{ number_format($totals->taxRate, 1) }}% ¥{{ number_format($totals->taxAmount) }}
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <div class="text-[11px] font-bold text-slate-500 flex items-center justify-between">
                    <span>資機材費 計（発注 vs 内訳合計）</span>
                    <span class="text-base">⛺</span>
                </div>
                <div class="mt-1 flex items-baseline space-x-2">
                    <span class="text-2xl font-bold font-mono text-slate-900">¥{{ number_format($totals->equipmentSubtotal) }}</span>
                    @if($eqSubtotalDiff !== 0)
                        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-300 whitespace-nowrap font-mono">
                            差 {{ $eqSubtotalDiff > 0 ? '+¥' . number_format($eqSubtotalDiff) : '-¥' . number_format(abs($eqSubtotalDiff)) }}
                        </span>
                    @endif
                </div>
                <div class="mt-1 text-[10px] text-slate-500 font-mono">
                    内訳列合計: ¥{{ number_format($matrix->breakdownEquipmentSubtotal) }}（差分品目 {{ count($matrix->discrepancyRows) }} 件）
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <div class="text-[11px] font-bold text-slate-500 flex items-center justify-between">
                    <span>労務費等・営業経費・値引き</span>
                    <span class="text-base">🚚</span>
                </div>
                <div class="mt-1 flex items-baseline space-x-1.5">
                    <span class="text-2xl font-bold font-mono text-amber-700">¥{{ number_format($totals->laborExpenseSubtotal + $totals->overheadSubtotal + $totals->discountSubtotal) }}</span>
                </div>
                <div class="mt-1 text-[10px] text-slate-500 font-mono">
                    労務費等 ¥{{ number_format($totals->laborExpenseSubtotal) }} ／ 経費 ¥{{ number_format($totals->overheadSubtotal) }}
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <div class="text-[11px] font-bold text-slate-500 flex items-center justify-between">
                    <span>表示グループ・列構成</span>
                    <span class="text-base">🗂️</span>
                </div>
                <div class="mt-1 flex items-baseline space-x-1.5">
                    <span class="text-2xl font-bold font-mono text-slate-900">{{ $groupCount }}</span>
                    <span class="text-xs font-bold text-slate-500">グループ /</span>
                    <span class="text-2xl font-bold font-mono text-indigo-700">{{ $detailCount }}</span>
                    <span class="text-xs font-bold text-slate-500">列</span>
                </div>
                <div class="mt-1 text-[10px] text-slate-500">
                    手配先: {{ $matrix->vendorName }}
                </div>
            </div>
        </div>

        <!-- 3. 未所属ブース・設備検知バー -->
        @if($matrix->unassignedMasters !== [])
            <div class="bg-amber-50 border border-amber-200 rounded-xl px-4 py-3 text-xs text-amber-900 flex flex-col lg:flex-row lg:items-center justify-between gap-2">
                <div class="space-y-1">
                    <div class="font-bold flex items-center space-x-1.5">
                        <span>⚠️</span>
                        <span>どのグループにも未所属のブース・設備（レンタル資機材あり）が {{ count($matrix->unassignedMasters) }} 件あります</span>
                    </div>
                    <div class="flex flex-wrap gap-1.5 text-[11px]">
                        @foreach($matrix->unassignedMasters as $um)
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-white border border-amber-300 text-amber-900">
                                {{ $um['name'] }}（{{ $um['area_name'] }}・{{ $um['rental_qty_sum'] }}点）
                            </span>
                        @endforeach
                    </div>
                </div>
                @can('update', \App\Models\RentalOrder::class)
                    <button type="button" class="btn-trigger-group-manager shrink-0 px-3 py-1.5 bg-white hover:bg-amber-100 text-amber-800 border border-amber-300 rounded-lg font-bold transition cursor-pointer">
                        ⚙️ グループ設定を開く
                    </button>
                @endcan
            </div>
        @endif

        <!-- 4. 発注数量と内訳合計の差分検知バー -->
        @if($matrix->discrepancyRows !== [])
            <div class="bg-sky-50 border border-sky-200 rounded-xl px-4 py-3 text-xs text-sky-950 flex flex-col lg:flex-row lg:items-center justify-between gap-2">
                <div class="space-y-1">
                    <div class="font-bold flex items-center space-x-1.5">
                        <span>ℹ️</span>
                        <span>発注明細（全体列）と内訳列合計に数量差がある品目が {{ count($matrix->discrepancyRows) }} 件あります（予備・未割当・発注調整など）</span>
                    </div>
                    <div class="flex flex-wrap gap-1.5 text-[11px] font-mono">
                        @foreach($matrix->discrepancyRows as $dRow)
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-white border border-sky-300 text-sky-900">
                                {{ $dRow->name }}: 発注{{ $dRow->orderQuantity }} / 内訳{{ $dRow->breakdownTotalQuantity }}
                                （{{ $dRow->quantityDiff > 0 ? '+' . $dRow->quantityDiff : $dRow->quantityDiff }}{{ $dRow->unit }}）
                            </span>
                        @endforeach
                    </div>
                </div>
                <a href="{{ route('equipments.rentals.index', ['festival_edition_id' => $edition->id]) }}"
                    class="shrink-0 px-3 py-1.5 bg-white hover:bg-sky-100 text-sky-800 border border-sky-300 rounded-lg font-bold transition">
                    💴 数量・料金管理を確認
                </a>
            </div>
        @endif

        @if(! $matrix->hasConfiguredGroups)
            <!-- 未設定時の初期案内（手動作成のみ） -->
            <div class="bg-white border border-slate-200 rounded-xl p-8 text-center space-y-3 shadow-xs">
                <span class="text-4xl block">📊</span>
                <h2 class="text-base font-bold text-slate-800">内訳表のグループがまだ設定されていません</h2>
                <p class="text-xs text-slate-500 max-w-xl mx-auto leading-relaxed">
                    グループを作成し、各ブース・設備マスターを「個別展開」または「1列合算」で所属させると、この画面とA4横PDFに内訳表が表示されます。
                </p>
                @can('update', \App\Models\RentalOrder::class)
                    <div class="pt-2">
                        <x-ui.button variant="primary" size="sm" id="btn-empty-create-group">
                            <span>➕</span>
                            <span>グループを作成する</span>
                        </x-ui.button>
                    </div>
                @endcan
            </div>
        @endif

        <!-- 5. 表示切替フィルターバー -->
        @if($matrix->groups !== [])
            <div class="bg-slate-50 border border-slate-200 rounded-xl p-3 shadow-2xs space-y-2.5 text-xs">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span class="font-bold text-slate-700 mr-1">グループ表示:</span>
                        <button type="button" id="btn-groups-select-all"
                            class="px-2 py-1 rounded-md bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 font-bold text-[11px] transition cursor-pointer">
                            全選択
                        </button>
                        <button type="button" id="btn-groups-clear-all"
                            class="px-2 py-1 rounded-md bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 font-bold text-[11px] transition cursor-pointer">
                            全解除
                        </button>
                        @foreach($matrix->groups as $group)
                            <button type="button"
                                class="btn-breakdown-group-chip inline-flex items-center space-x-1 px-2.5 py-1 rounded-full text-[11px] font-bold border transition cursor-pointer bg-indigo-600 text-white border-indigo-600"
                                data-group-key="{{ $group['key'] }}"
                                data-active="1">
                                <span class="chip-mark">✔</span>
                                <span>{{ $group['name'] }}</span>
                            </button>
                        @endforeach
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <div class="inline-flex items-center rounded-lg border border-slate-300 bg-white p-0.5 text-[11px]" role="group" aria-label="列展開モード">
                            <button type="button" data-expand-mode="all"
                                class="btn-breakdown-expand-mode px-2.5 py-1 rounded-md font-bold transition cursor-pointer bg-indigo-600 text-white">
                                グループ計＋個別列
                            </button>
                            <button type="button" data-expand-mode="summary"
                                class="btn-breakdown-expand-mode px-2.5 py-1 rounded-md font-bold transition cursor-pointer text-slate-600 hover:bg-slate-100">
                                グループ計のみ
                            </button>
                        </div>

                        <div class="inline-flex items-center rounded-lg border border-slate-300 bg-white p-0.5 text-[11px]" role="group" aria-label="品目表示切替">
                            <button type="button" data-row-filter="active"
                                class="btn-breakdown-row-filter px-2.5 py-1 rounded-md font-bold transition cursor-pointer bg-indigo-600 text-white">
                                数量ありのみ
                            </button>
                            <button type="button" data-row-filter="all"
                                class="btn-breakdown-row-filter px-2.5 py-1 rounded-md font-bold transition cursor-pointer text-slate-600 hover:bg-slate-100">
                                全品目
                            </button>
                        </div>

                        @if($matrix->includeZeroColumns)
                            <a href="{{ route('equipments.rentals.breakdown', ['festival_edition_id' => $edition->id, 'include_zero_columns' => 0]) }}"
                                class="px-2.5 py-1 rounded-lg bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 text-[11px] font-bold transition">
                                0数量列を隠す
                            </a>
                        @else
                            <a href="{{ route('equipments.rentals.breakdown', ['festival_edition_id' => $edition->id, 'include_zero_columns' => 1]) }}"
                                class="px-2.5 py-1 rounded-lg bg-indigo-50 border border-indigo-300 hover:bg-indigo-100 text-indigo-800 text-[11px] font-bold transition">
                                0数量列も表示
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        @endif

        <!-- 6. 内訳表マトリクステーブル -->
        <section class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table id="breakdown-matrix-table" class="w-max border-collapse text-[11px]">
                    <thead>
                        <tr class="bg-slate-100 text-slate-800 border-b border-slate-400">
                            <th rowspan="3" data-fixed-col="name" class="sticky left-0 z-20 bg-slate-100 border-r border-slate-400 px-2.5 py-2 text-left font-bold whitespace-nowrap">
                                品名
                            </th>
                            <th rowspan="3" data-fixed-col="spec" class="border-r border-slate-300 px-2 py-2 text-left font-bold whitespace-nowrap">
                                規格・寸法
                            </th>
                            <th rowspan="3" data-fixed-col="qty" class="border-r border-slate-300 px-2 py-2 text-right font-bold whitespace-nowrap">
                                数量
                            </th>
                            <th rowspan="3" data-fixed-col="unit" class="border-r border-slate-300 px-1.5 py-2 text-center font-bold whitespace-nowrap">
                                単位
                            </th>
                            <th rowspan="3" data-fixed-col="price" class="border-r border-slate-300 px-2 py-2 text-right font-bold whitespace-nowrap">
                                単価
                            </th>
                            <th rowspan="3" data-fixed-col="amt" class="border-r-2 border-slate-500 px-2.5 py-2 text-right font-bold whitespace-nowrap">
                                金額
                            </th>
                            @foreach($matrix->columns as $col)
                                <th colspan="2"
                                    class="border-r border-b border-slate-400 px-1.5 py-1 text-center font-bold whitespace-nowrap {{ $col->isGroupSummary() ? 'bg-slate-200/80 text-slate-900' : 'bg-amber-50/70 text-slate-800' }}"
                                    data-col-cell="1"
                                    data-col-header="top"
                                    data-col-key="{{ $col->key }}"
                                    data-group-key="{{ $col->groupKey }}"
                                    data-col-kind="{{ $col->columnKind }}"
                                    title="{{ $col->sourceSummary }}">
                                    {{ $col->headerTop !== '' ? $col->headerTop : '　' }}
                                </th>
                            @endforeach
                        </tr>
                        <tr class="bg-slate-50 text-slate-800 border-b border-slate-400">
                            @foreach($matrix->columns as $col)
                                <th colspan="2"
                                    class="border-r border-b border-slate-300 px-1.5 py-1 text-center font-bold whitespace-nowrap {{ $col->isGroupSummary() ? 'bg-slate-100 text-slate-900' : 'bg-amber-50/40 text-slate-700' }}"
                                    data-col-cell="1"
                                    data-col-header="bottom"
                                    data-col-key="{{ $col->key }}"
                                    data-group-key="{{ $col->groupKey }}"
                                    data-col-kind="{{ $col->columnKind }}">
                                    {{ $col->headerBottom }}
                                </th>
                            @endforeach
                        </tr>
                        <tr class="bg-slate-50 text-slate-600 border-b-2 border-slate-500 text-[10px]">
                            @foreach($matrix->columns as $col)
                                <th class="border-r border-slate-300 px-1.5 py-1 text-right font-semibold whitespace-nowrap {{ $col->isGroupSummary() ? 'bg-slate-100' : 'bg-amber-50/40' }}"
                                    data-col-cell="1"
                                    data-col-part="qty"
                                    data-col-key="{{ $col->key }}"
                                    data-group-key="{{ $col->groupKey }}"
                                    data-col-kind="{{ $col->columnKind }}">
                                    数量
                                </th>
                                <th class="border-r border-slate-400 px-1.5 py-1 text-right font-semibold whitespace-nowrap {{ $col->isGroupSummary() ? 'bg-slate-100' : 'bg-amber-50/40' }}"
                                    data-col-cell="1"
                                    data-col-part="amt"
                                    data-col-key="{{ $col->key }}"
                                    data-group-key="{{ $col->groupKey }}"
                                    data-col-kind="{{ $col->columnKind }}">
                                    金額
                                </th>
                            @endforeach
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-200">
                        @forelse($matrix->equipmentRows as $row)
                            <tr class="hover:bg-slate-50/80 transition breakdown-equipment-row {{ $row->hasAnyQuantity() ? '' : 'hidden' }}"
                                data-has-qty="{{ $row->hasAnyQuantity() ? '1' : '0' }}">
                                <td class="sticky left-0 z-10 bg-white border-r border-slate-300 px-2.5 py-1.5 font-bold text-slate-800 whitespace-nowrap">
                                    <div class="flex items-center justify-between gap-2">
                                        <span>{{ $row->name }}</span>
                                        <span class="flex items-center gap-1">
                                            @if($row->isUnregisteredInOrder)
                                                <span class="px-1 py-0.5 rounded text-[9px] font-bold bg-rose-50 text-rose-700 border border-rose-200">発注未登録</span>
                                            @endif
                                            @if($row->hasDiscrepancy())
                                                <span class="px-1 py-0.5 rounded text-[9px] font-bold font-mono bg-amber-50 text-amber-800 border border-amber-300" title="発注数量 - 内訳列合計">
                                                    差{{ $row->quantityDiff > 0 ? '+' . $row->quantityDiff : $row->quantityDiff }}
                                                </span>
                                            @endif
                                        </span>
                                    </div>
                                </td>
                                <td class="border-r border-slate-200 px-2 py-1.5 text-slate-500 whitespace-nowrap">
                                    {{ $row->specification !== '' ? $row->specification : '—' }}
                                </td>
                                <td class="border-r border-slate-200 px-2 py-1.5 text-right font-mono font-bold text-slate-900 whitespace-nowrap">
                                    {{ number_format($row->orderQuantity) }}
                                </td>
                                <td class="border-r border-slate-200 px-1.5 py-1.5 text-center text-slate-600 whitespace-nowrap">
                                    {{ $row->unit }}
                                </td>
                                <td class="border-r border-slate-200 px-2 py-1.5 text-right font-mono text-slate-700 whitespace-nowrap">
                                    {{ number_format($row->unitPrice) }}
                                </td>
                                <td class="border-r-2 border-slate-500 px-2.5 py-1.5 text-right font-mono font-bold text-slate-900 whitespace-nowrap">
                                    {{ number_format($row->orderAmount) }}
                                </td>
                                @foreach($matrix->columns as $col)
                                    @php
                                        $cell = $row->cellFor($col->key);
                                    @endphp
                                    <td class="border-r border-slate-200 px-1.5 py-1.5 text-right font-mono whitespace-nowrap {{ $col->isGroupSummary() ? 'bg-slate-50/70 font-bold text-slate-900' : 'bg-amber-50/20 text-slate-700' }}"
                                        data-col-cell="1"
                                        data-group-key="{{ $col->groupKey }}"
                                        data-col-kind="{{ $col->columnKind }}">
                                        {{ $cell['quantity'] > 0 ? number_format($cell['quantity']) : '' }}
                                    </td>
                                    <td class="border-r border-slate-300 px-1.5 py-1.5 text-right font-mono whitespace-nowrap {{ $col->isGroupSummary() ? 'bg-slate-50/70 font-bold text-slate-900' : 'bg-amber-50/20 text-slate-700' }}"
                                        data-col-cell="1"
                                        data-group-key="{{ $col->groupKey }}"
                                        data-col-kind="{{ $col->columnKind }}">
                                        {{ number_format($cell['amount']) }}
                                    </td>
                                @endforeach
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ 6 + (count($matrix->columns) * 2) }}" class="px-4 py-6 text-center text-slate-400">
                                    レンタル資機材明細がまだ登録されていません。
                                </td>
                            </tr>
                        @endforelse

                        <!-- 資機材費 計 -->
                        <tr class="bg-cyan-50 font-bold text-slate-900 border-t-2 border-slate-400">
                            <td class="sticky left-0 z-10 bg-cyan-50 border-r border-slate-300 px-2.5 py-1.5 whitespace-nowrap">資機材費　計</td>
                            <td class="border-r border-slate-200 px-2 py-1.5"></td>
                            <td class="border-r border-slate-200 px-2 py-1.5"></td>
                            <td class="border-r border-slate-200 px-1.5 py-1.5"></td>
                            <td class="border-r border-slate-200 px-2 py-1.5"></td>
                            <td class="border-r-2 border-slate-500 px-2.5 py-1.5 text-right font-mono whitespace-nowrap">{{ number_format($totals->equipmentSubtotal) }}</td>
                            @foreach($matrix->columns as $col)
                                <td class="border-r border-slate-200 px-1.5 py-1.5"
                                    data-col-cell="1"
                                    data-group-key="{{ $col->groupKey }}"
                                    data-col-kind="{{ $col->columnKind }}"></td>
                                <td class="border-r border-slate-300 px-1.5 py-1.5 text-right font-mono whitespace-nowrap"
                                    data-col-cell="1"
                                    data-group-key="{{ $col->groupKey }}"
                                    data-col-kind="{{ $col->columnKind }}">{{ number_format($col->equipmentSubtotal) }}</td>
                            @endforeach
                        </tr>

                        <!-- 労務費等明細 -->
                        @foreach($matrix->laborExpenseLines as $exp)
                            <tr class="hover:bg-slate-50/70">
                                <td class="sticky left-0 z-10 bg-white border-r border-slate-300 px-2.5 py-1.5 text-slate-800 whitespace-nowrap">{{ $exp->name }}</td>
                                <td class="border-r border-slate-200 px-2 py-1.5 text-slate-500 whitespace-nowrap">{{ $exp->notes ?: '' }}</td>
                                <td class="border-r border-slate-200 px-2 py-1.5 text-right font-mono whitespace-nowrap">{{ number_format($exp->quantity) }}</td>
                                <td class="border-r border-slate-200 px-1.5 py-1.5 text-center whitespace-nowrap">{{ $exp->unit }}</td>
                                <td class="border-r border-slate-200 px-2 py-1.5 text-right font-mono whitespace-nowrap">{{ number_format($exp->unit_price) }}</td>
                                <td class="border-r-2 border-slate-500 px-2.5 py-1.5 text-right font-mono font-bold whitespace-nowrap">{{ number_format($totals->lineSubtotal($exp)) }}</td>
                                @foreach($matrix->columns as $col)
                                    <td class="border-r border-slate-200 px-1.5 py-1.5 {{ $col->isGroupSummary() ? 'bg-slate-50/60' : 'bg-amber-50/15' }}"
                                        data-col-cell="1"
                                        data-group-key="{{ $col->groupKey }}"
                                        data-col-kind="{{ $col->columnKind }}"></td>
                                    <td class="border-r border-slate-300 px-1.5 py-1.5 text-right font-mono text-slate-400 {{ $col->isGroupSummary() ? 'bg-slate-50/60' : 'bg-amber-50/15' }}"
                                        data-col-cell="1"
                                        data-group-key="{{ $col->groupKey }}"
                                        data-col-kind="{{ $col->columnKind }}">0</td>
                                @endforeach
                            </tr>
                        @endforeach

                        <!-- 労務費等 計 -->
                        <tr class="bg-cyan-50 font-bold text-slate-900">
                            <td class="sticky left-0 z-10 bg-cyan-50 border-r border-slate-300 px-2.5 py-1.5 whitespace-nowrap">労務費等　計</td>
                            <td class="border-r border-slate-200 px-2 py-1.5"></td>
                            <td class="border-r border-slate-200 px-2 py-1.5"></td>
                            <td class="border-r border-slate-200 px-1.5 py-1.5"></td>
                            <td class="border-r border-slate-200 px-2 py-1.5"></td>
                            <td class="border-r-2 border-slate-500 px-2.5 py-1.5 text-right font-mono whitespace-nowrap">{{ number_format($totals->laborExpenseSubtotal) }}</td>
                            @foreach($matrix->columns as $col)
                                <td class="border-r border-slate-200 px-1.5 py-1.5"
                                    data-col-cell="1"
                                    data-group-key="{{ $col->groupKey }}"
                                    data-col-kind="{{ $col->columnKind }}"></td>
                                <td class="border-r border-slate-300 px-1.5 py-1.5 text-right font-mono whitespace-nowrap"
                                    data-col-cell="1"
                                    data-group-key="{{ $col->groupKey }}"
                                    data-col-kind="{{ $col->columnKind }}">0</td>
                            @endforeach
                        </tr>

                        <!-- レンタル費用計 -->
                        <tr class="bg-orange-50 font-bold text-slate-900 border-t-2 border-slate-400">
                            <td class="sticky left-0 z-10 bg-orange-50 border-r border-slate-300 px-2.5 py-1.5 whitespace-nowrap">レンタル費用計</td>
                            <td class="border-r border-slate-200 px-2 py-1.5"></td>
                            <td class="border-r border-slate-200 px-2 py-1.5"></td>
                            <td class="border-r border-slate-200 px-1.5 py-1.5"></td>
                            <td class="border-r border-slate-200 px-2 py-1.5"></td>
                            <td class="border-r-2 border-slate-500 px-2.5 py-1.5 text-right font-mono whitespace-nowrap">{{ number_format($totals->overheadBaseSubtotal) }}</td>
                            @foreach($matrix->columns as $col)
                                <td class="border-r border-slate-200 px-1.5 py-1.5"
                                    data-col-cell="1"
                                    data-group-key="{{ $col->groupKey }}"
                                    data-col-kind="{{ $col->columnKind }}"></td>
                                <td class="border-r border-slate-300 px-1.5 py-1.5 text-right font-mono whitespace-nowrap"
                                    data-col-cell="1"
                                    data-group-key="{{ $col->groupKey }}"
                                    data-col-kind="{{ $col->columnKind }}">{{ number_format($col->rentalTotal) }}</td>
                            @endforeach
                        </tr>

                        <!-- 営業経費 -->
                        @foreach($matrix->overheadLines as $ov)
                            @php
                                $ovAmount = $totals->lineSubtotal($ov);
                            @endphp
                            <tr class="bg-amber-50/40">
                                <td class="sticky left-0 z-10 bg-amber-50 border-r border-slate-300 px-2.5 py-1.5 text-slate-800 whitespace-nowrap">{{ $ov->name }}</td>
                                <td class="border-r border-slate-200 px-2 py-1.5 text-slate-600 whitespace-nowrap">上記計の{{ $ov->presenter()->formattedRate() }}%</td>
                                <td class="border-r border-slate-200 px-2 py-1.5 text-right font-mono whitespace-nowrap">{{ number_format($ov->quantity) }}</td>
                                <td class="border-r border-slate-200 px-1.5 py-1.5 text-center whitespace-nowrap">-</td>
                                <td class="border-r border-slate-200 px-2 py-1.5 text-right font-mono whitespace-nowrap">{{ $ov->presenter()->formattedRate() }}%</td>
                                <td class="border-r-2 border-slate-500 px-2.5 py-1.5 text-right font-mono font-bold whitespace-nowrap">{{ number_format($ovAmount) }}</td>
                                @foreach($matrix->columns as $col)
                                    <td class="border-r border-slate-200 px-1.5 py-1.5"
                                        data-col-cell="1"
                                        data-group-key="{{ $col->groupKey }}"
                                        data-col-kind="{{ $col->columnKind }}"></td>
                                    <td class="border-r border-slate-300 px-1.5 py-1.5 text-right font-mono text-slate-400"
                                        data-col-cell="1"
                                        data-group-key="{{ $col->groupKey }}"
                                        data-col-kind="{{ $col->columnKind }}">0</td>
                                @endforeach
                            </tr>
                        @endforeach

                        <!-- 特別値引き -->
                        @foreach($matrix->discountLines as $disc)
                            @php
                                $discAmount = $totals->lineSubtotal($disc);
                            @endphp
                            <tr class="bg-amber-50/40">
                                <td class="sticky left-0 z-10 bg-amber-50 border-r border-slate-300 px-2.5 py-1.5 text-slate-800 whitespace-nowrap">{{ $disc->name }}</td>
                                <td class="border-r border-slate-200 px-2 py-1.5 text-slate-500 whitespace-nowrap">{{ $disc->notes ?: '' }}</td>
                                <td class="border-r border-slate-200 px-2 py-1.5 text-right font-mono whitespace-nowrap">{{ number_format($disc->quantity) }}</td>
                                <td class="border-r border-slate-200 px-1.5 py-1.5 text-center whitespace-nowrap">-</td>
                                <td class="border-r border-slate-200 px-2 py-1.5 text-right font-mono whitespace-nowrap {{ $disc->unit_price < 0 ? 'text-rose-700 font-bold' : '' }}">
                                    {{ number_format($disc->unit_price) }}
                                </td>
                                <td class="border-r-2 border-slate-500 px-2.5 py-1.5 text-right font-mono font-bold whitespace-nowrap {{ $discAmount < 0 ? 'text-rose-700' : '' }}">
                                    {{ number_format($discAmount) }}
                                </td>
                                @foreach($matrix->columns as $col)
                                    <td class="border-r border-slate-200 px-1.5 py-1.5"
                                        data-col-cell="1"
                                        data-group-key="{{ $col->groupKey }}"
                                        data-col-kind="{{ $col->columnKind }}"></td>
                                    <td class="border-r border-slate-300 px-1.5 py-1.5 text-right font-mono text-slate-400"
                                        data-col-cell="1"
                                        data-group-key="{{ $col->groupKey }}"
                                        data-col-kind="{{ $col->columnKind }}">0</td>
                                @endforeach
                            </tr>
                        @endforeach

                        <!-- 合計（税抜） -->
                        <tr class="bg-orange-100/70 font-bold text-slate-900">
                            <td class="sticky left-0 z-10 bg-orange-100 border-r border-slate-300 px-2.5 py-1.5 whitespace-nowrap">合計</td>
                            <td class="border-r border-slate-200 px-2 py-1.5"></td>
                            <td class="border-r border-slate-200 px-2 py-1.5"></td>
                            <td class="border-r border-slate-200 px-1.5 py-1.5"></td>
                            <td class="border-r border-slate-200 px-2 py-1.5"></td>
                            <td class="border-r-2 border-slate-500 px-2.5 py-1.5 text-right font-mono whitespace-nowrap">{{ number_format($totals->subtotalExclTax) }}</td>
                            @foreach($matrix->columns as $col)
                                <td class="border-r border-slate-200 px-1.5 py-1.5"
                                    data-col-cell="1"
                                    data-group-key="{{ $col->groupKey }}"
                                    data-col-kind="{{ $col->columnKind }}"></td>
                                <td class="border-r border-slate-300 px-1.5 py-1.5 text-right font-mono whitespace-nowrap"
                                    data-col-cell="1"
                                    data-group-key="{{ $col->groupKey }}"
                                    data-col-kind="{{ $col->columnKind }}">{{ number_format($col->subtotalExclTax) }}</td>
                            @endforeach
                        </tr>

                        <!-- 消費税 -->
                        <tr class="bg-white text-slate-800">
                            <td class="sticky left-0 z-10 bg-white border-r border-slate-300 px-2.5 py-1.5 whitespace-nowrap">消費税{{ number_format($totals->taxRate, $totals->taxRate == floor($totals->taxRate) ? 0 : 1) }}%</td>
                            <td class="border-r border-slate-200 px-2 py-1.5"></td>
                            <td class="border-r border-slate-200 px-2 py-1.5"></td>
                            <td class="border-r border-slate-200 px-1.5 py-1.5"></td>
                            <td class="border-r border-slate-200 px-2 py-1.5"></td>
                            <td class="border-r-2 border-slate-500 px-2.5 py-1.5 text-right font-mono whitespace-nowrap">{{ number_format($totals->taxAmount) }}</td>
                            @foreach($matrix->columns as $col)
                                <td class="border-r border-slate-200 px-1.5 py-1.5"
                                    data-col-cell="1"
                                    data-group-key="{{ $col->groupKey }}"
                                    data-col-kind="{{ $col->columnKind }}"></td>
                                <td class="border-r border-slate-300 px-1.5 py-1.5 text-right font-mono whitespace-nowrap"
                                    data-col-cell="1"
                                    data-group-key="{{ $col->groupKey }}"
                                    data-col-kind="{{ $col->columnKind }}">{{ number_format($col->taxAmount) }}</td>
                            @endforeach
                        </tr>

                        <!-- 税込合計（請求額） -->
                        <tr class="bg-rose-50 font-bold text-slate-900 border-t-2 border-b-2 border-slate-800">
                            <td class="sticky left-0 z-10 bg-rose-50 border-r border-slate-400 px-2.5 py-2 whitespace-nowrap">税込合計（請求額）</td>
                            <td class="border-r border-slate-200 px-2 py-2"></td>
                            <td class="border-r border-slate-200 px-2 py-2"></td>
                            <td class="border-r border-slate-200 px-1.5 py-2"></td>
                            <td class="border-r border-slate-200 px-2 py-2"></td>
                            <td class="border-r-2 border-slate-600 px-2.5 py-2 text-right font-mono text-xs whitespace-nowrap">{{ number_format($totals->totalInclTax) }}</td>
                            @foreach($matrix->columns as $col)
                                <td class="border-r border-slate-200 px-1.5 py-2"
                                    data-col-cell="1"
                                    data-group-key="{{ $col->groupKey }}"
                                    data-col-kind="{{ $col->columnKind }}"></td>
                                <td class="border-r border-slate-400 px-1.5 py-2 text-right font-mono whitespace-nowrap"
                                    data-col-cell="1"
                                    data-group-key="{{ $col->groupKey }}"
                                    data-col-kind="{{ $col->columnKind }}">{{ number_format($col->totalInclTax) }}</td>
                            @endforeach
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    @endif

</div>

@if($edition)
    <div id="breakdown-pdf-download-status"
        class="hidden fixed bottom-5 right-5 z-[70] max-w-sm w-full bg-indigo-900 border border-indigo-700 text-white px-4 py-3 rounded-xl shadow-xl flex items-center space-x-3"
        role="status"
        aria-live="polite">
        <svg class="animate-spin h-4 w-4 text-indigo-200 shrink-0" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
        </svg>
        <div class="min-w-0">
            <div id="breakdown-pdf-download-status-title" class="text-xs font-bold leading-snug">PDFを作成・ダウンロード中です...</div>
            <div class="text-[11px] text-indigo-200 mt-0.5">ページ数が多い場合は数秒かかります。そのままお待ちください。</div>
        </div>
    </div>
@endif

@if($edition && $editorPayload !== null)
    @can('update', \App\Models\RentalOrder::class)
        @include('equipments.partials.rental-breakdown-modals', ['edition' => $edition, 'editorPayload' => $editorPayload])
    @endcan
@endif

@vite(['resources/js/equipment-rental-breakdown.js'])
</x-layouts.app>
