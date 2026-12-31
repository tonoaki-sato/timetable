<x-layouts.app :title="($edition?->name ?? 'レンタル数量・料金') . ' - レンタル資機材 数量・料金管理'">
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3.5 space-y-3.5">

    <!-- 1. ページヘッダー -->
    <x-page-header
        title="レンタル資機材 数量・レンタル料"
        icon="💴"
        :description="$edition ? '「' . $edition->name . '」のレンタル手配数量および単価・労務費等・営業経費・消費税を管理し、内訳書を出力します。' : '開催回次ごとのレンタル数量・料金を管理します。'">
        <x-slot:breadcrumbs>
            <span class="text-slate-500">⏱️ 運行・人員・資機材</span>
            <span class="text-slate-300">/</span>
            <span class="text-slate-700 font-bold truncate">💴 レンタル数量・料金</span>
        </x-slot:breadcrumbs>

        @if($edition)
            <x-slot:badges>
                <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-indigo-50 text-indigo-800 border border-indigo-200 whitespace-nowrap">
                    🗓️ {{ $edition->name }}
                </span>
            </x-slot:badges>

            <x-slot:actions>
                @can('update', \App\Models\RentalOrder::class)
                    @if($sourceEditions->isNotEmpty())
                        <x-ui.button variant="header-action" id="btn-open-rental-clone">
                            <span>🔁</span>
                            <span>過去回次からコピー</span>
                        </x-ui.button>
                    @endif
                @endcan
                <x-ui.button variant="header-action" :href="route('equipments.rentals.export-csv', ['festival_edition_id' => $edition->id])">
                    <span>📥</span>
                    <span>CSV出力</span>
                </x-ui.button>
                <x-ui.button variant="header-action" :href="route('equipments.rentals.pdf', ['festival_edition_id' => $edition->id])" target="_blank">
                    <span>📄</span>
                    <span>内訳書PDF</span>
                </x-ui.button>
                <x-ui.button variant="header-action" :href="route('equipments.rentals.breakdown', ['festival_edition_id' => $edition->id])">
                    <span>📊</span>
                    <span>内訳表</span>
                </x-ui.button>
                <x-ui.button variant="header-action" :href="route('equipments.rentals.breakdown.pdf', ['festival_edition_id' => $edition->id])" target="_blank">
                    <span>📑</span>
                    <span>内訳表PDF</span>
                </x-ui.button>
                @can('update', \App\Models\RentalOrder::class)
                    <x-ui.button variant="header-action" id="btn-open-rental-order-meta">
                        <span>⚙️</span>
                        <span>基本設定・税率</span>
                    </x-ui.button>
                @endcan
            </x-slot:actions>
        @endif
    </x-page-header>

    <x-section-tabs label="資機材手配・レンタルセクション" active="rentals" :tabs="\App\Presenters\NavigationPresenter::equipmentOpsTabs($edition?->id)" />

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
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <div class="text-[11px] font-bold text-slate-500 flex items-center justify-between">
                    <span>レンタル料 税込合計</span>
                    <span class="text-base">💴</span>
                </div>
                <div class="mt-1 flex items-baseline space-x-1">
                    <span id="kpi-rental-total-incl-tax" class="text-2xl font-bold font-mono text-indigo-700">¥{{ number_format($totals->totalInclTax) }}</span>
                </div>
                <div class="mt-1 text-[10px] text-slate-500 font-mono">
                    税抜 <span id="kpi-rental-subtotal-excl-tax">¥{{ number_format($totals->subtotalExclTax) }}</span> ／ 税{{ number_format($totals->taxRate, 1) }}% <span id="kpi-rental-tax-amount">¥{{ number_format($totals->taxAmount) }}</span>
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <div class="text-[11px] font-bold text-slate-500 flex items-center justify-between">
                    <span>資機材費 計（税抜）</span>
                    <span class="text-base">⛺</span>
                </div>
                <div class="mt-1 flex items-baseline space-x-1.5">
                    <span id="kpi-rental-equipment-subtotal" class="text-2xl font-bold font-mono text-slate-900">¥{{ number_format($totals->equipmentSubtotal) }}</span>
                </div>
                <div class="mt-1 text-[10px] text-slate-500 font-mono">
                    手配 <span id="kpi-rental-ordered-count">{{ $totals->orderedEquipmentItemCount }}</span> 品目 / 計 <span id="kpi-rental-total-qty">{{ number_format($totals->totalEquipmentQuantity) }}</span> 点
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <div class="text-[11px] font-bold text-slate-500 flex items-center justify-between">
                    <span>労務費等 計（税抜）</span>
                    <span class="text-base">🚚</span>
                </div>
                <div class="mt-1 flex items-baseline space-x-1.5">
                    <span class="text-2xl font-bold font-mono text-amber-700">¥{{ number_format($totals->laborExpenseSubtotal) }}</span>
                </div>
                <div class="mt-1 text-[10px] text-slate-500">
                    運搬・設営撤去・労務 {{ $totals->laborExpenseLineCount }} 件
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <div class="text-[11px] font-bold text-slate-500 flex items-center justify-between">
                    <span>営業経費・値引き（税抜）</span>
                    <span class="text-base">📊</span>
                </div>
                <div class="mt-1 flex items-baseline space-x-1.5">
                    <span id="kpi-rental-overhead-subtotal" class="text-2xl font-bold font-mono text-violet-700">¥{{ number_format($totals->overheadSubtotal) }}</span>
                </div>
                <div class="mt-1 text-[10px] text-slate-500 font-mono">
                    定率 {{ $totals->overheadLineCount }} 件 ／ 値引き {{ $totals->discountSubtotal < 0 ? '-¥' . number_format(abs($totals->discountSubtotal)) : '¥' . number_format($totals->discountSubtotal) }}
                </div>
            </div>
        </div>

        <!-- 3. 手配先・諸条件メタバー & 操作パネル -->
        <div class="bg-slate-50 border border-slate-200 rounded-xl p-3 shadow-2xs flex flex-col lg:flex-row lg:items-center justify-between gap-3 text-xs">
            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-slate-600">
                <div>
                    <span class="text-slate-400">手配先:</span>
                    <strong class="text-slate-800">{{ ($order?->vendor_name ?? '') !== '' ? $order->vendor_name : config('festival.default_rental_vendor') }}</strong>
                </div>
                <div>
                    <span class="text-slate-400">適用税率:</span>
                    <strong class="font-mono text-slate-800">{{ number_format($order?->tax_rate ?? 10.0, 1) }}%</strong>
                </div>
                @if($order?->notes)
                    <div class="truncate max-w-md" title="{{ $order->notes }}">
                        <span class="text-slate-400">メモ:</span>
                        <span class="text-slate-700">{{ $order->notes }}</span>
                    </div>
                @endif
            </div>

            @can('update', \App\Models\RentalOrder::class)
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <form method="POST" action="{{ route('equipments.rentals.sync-requirements') }}" class="inline"
                        data-confirm="「年次必要数・在庫管理」のレンタル必要数から数量を完全同期しますか？&#10;（未登録で必要数1以上の品目は最新マスター単価で追加し、既存のマスター紐付き品目は必要数0を含めて数量を上書きします。適用単価・備考・スポット品目は保持されます。）">
                        @csrf
                        <input type="hidden" name="festival_edition_id" value="{{ $edition->id }}">
                        @if($requirementDiffCount > 0)
                            <button type="submit" class="px-3 py-1.5 bg-sky-50 border border-sky-300 hover:bg-sky-100 text-sky-800 rounded-lg font-bold transition cursor-pointer shadow-2xs">
                                📥 年次必要数から数量を取込 ({{ $requirementDiffCount }})
                            </button>
                        @else
                            <button type="submit" class="px-3 py-1.5 bg-white border border-slate-300 hover:bg-indigo-600 hover:text-white hover:border-indigo-600 text-slate-700 rounded-lg font-bold transition cursor-pointer shadow-2xs">
                                📥 年次必要数から数量を取込
                            </button>
                        @endif
                    </form>

                    @if($missingMasterCount > 0)
                        <form method="POST" action="{{ route('equipments.rentals.initialize') }}" class="inline">
                            @csrf
                            <input type="hidden" name="festival_edition_id" value="{{ $edition->id }}">
                            <button type="submit" class="px-3 py-1.5 bg-white border border-slate-300 hover:bg-indigo-600 hover:text-white hover:border-indigo-600 text-slate-700 rounded-lg font-bold transition cursor-pointer shadow-2xs">
                                📦 マスター未登録を一括追加 ({{ $missingMasterCount }})
                            </button>
                        </form>
                    @endif

                    @if($priceDriftCount > 0)
                        <form method="POST" action="{{ route('equipments.rentals.apply-master-prices') }}" class="inline"
                            data-confirm="マスター単価と差異のある {{ $priceDriftCount }} 品目の適用単価を、最新のマスター参考単価で上書きしますか？">
                            @csrf
                            <input type="hidden" name="festival_edition_id" value="{{ $edition->id }}">
                            <button type="submit" class="px-3 py-1.5 bg-amber-50 border border-amber-300 hover:bg-amber-100 text-amber-800 rounded-lg font-bold transition cursor-pointer shadow-2xs">
                                🔄 現行マスター単価を反映 ({{ $priceDriftCount }})
                            </button>
                        </form>
                    @endif

                    <button type="button" id="btn-open-add-equipment-line"
                        class="px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg font-bold transition cursor-pointer shadow-2xs">
                        ➕ 資機材行を追加
                    </button>
                </div>
            @endcan
        </div>

        <!-- 4. 資機材明細テーブル（一括保存フォーム） -->
        <section class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
            <form method="POST" action="{{ route('equipments.rentals.lines.bulk-save') }}" id="form-rental-bulk-save"
                data-tax-rate="{{ $totals->taxRate }}"
                data-labor-expense-subtotal="{{ $totals->laborExpenseSubtotal }}"
                data-discount-subtotal="{{ $totals->discountSubtotal }}">
                @csrf
                <input type="hidden" name="festival_edition_id" value="{{ $edition->id }}">

                <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-bold text-slate-800 flex items-center space-x-1.5">
                            <span>⛺</span>
                            <span>レンタル資機材 数量・適用単価明細</span>
                        </h2>
                        <p class="text-[11px] text-slate-500 mt-0.5">
                            開催回次ごとのスナップショット単価（税抜）を保持します。マスター単価を改定しても過去の単価は自動変更されません。※ CSV / PDF 内訳書には数量が1以上の資機材と労務費等・営業経費・値引きが出力されます。
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        @if($equipmentLines->isNotEmpty())
                            <div class="inline-flex items-center rounded-lg border border-slate-300 bg-white p-0.5 text-[11px]" role="group" aria-label="表示フィルター">
                                <button type="button" data-filter="all"
                                    class="btn-rental-filter px-2.5 py-1 rounded-md font-bold transition cursor-pointer bg-indigo-600 text-white">
                                    全品目 (<span id="filter-count-all">{{ $equipmentLines->count() }}</span>)
                                </button>
                                <button type="button" data-filter="ordered"
                                    class="btn-rental-filter px-2.5 py-1 rounded-md font-bold transition cursor-pointer text-slate-600 hover:bg-slate-100">
                                    数量ありのみ (<span id="filter-count-ordered">{{ $totals->orderedEquipmentItemCount }}</span>)
                                </button>
                            </div>
                        @endif

                        @can('update', \App\Models\RentalOrder::class)
                            @if($equipmentLines->isNotEmpty())
                                <span id="rental-unsaved-badge" class="hidden px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800 border border-amber-300 whitespace-nowrap">
                                    未保存の変更あり
                                </span>
                                <x-ui.button variant="primary" size="sm" type="submit" id="btn-rental-bulk-save">
                                    <span>💾</span>
                                    <span>数量・単価を一括保存</span>
                                </x-ui.button>
                            @endif
                        @endcan
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                        <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold">
                            <tr>
                                <th class="px-3 py-2.5">品目名 / 規格</th>
                                <th class="px-3 py-2.5 text-right whitespace-nowrap">年次必要数</th>
                                <th class="px-3 py-2.5 text-right whitespace-nowrap">数量</th>
                                <th class="px-3 py-2.5 text-right whitespace-nowrap">適用単価(税抜)</th>
                                <th class="px-3 py-2.5 text-right whitespace-nowrap">税抜小計</th>
                                <th class="px-3 py-2.5">備考</th>
                                <th class="px-3 py-2.5 text-right whitespace-nowrap">操作</th>
                            </tr>
                        </thead>
                        <tbody id="rental-equipment-tbody"
                            class="divide-y divide-slate-100 bg-white"
                            data-reorder-url="{{ route('equipments.rentals.lines.reorder') }}"
                            data-edition-id="{{ $edition->id }}"
                            data-reorder-group="equipment">
                            @forelse($equipmentLines as $idx => $line)
                                @php
                                    $eq = $line->equipment;
                                    $latestPrice = $eq?->latestRentalPrice;
                                    $hasDrift = $line->hasMasterPriceDrift();
                                    $requiredQty = $line->equipment_id !== null
                                        ? (int) ($requiredQtyByEquipmentId[$line->equipment_id] ?? 0)
                                        : null;
                                    $presenter = $line->presenter();
                                    $diffBadge = $presenter->requirementDiffBadge($requiredQty);
                                    $detailPayload = json_encode($presenter->toEquipmentDetailPayload($requiredQty), JSON_UNESCAPED_UNICODE);
                                    $editPayload = json_encode($presenter->toEquipmentEditPayload(), JSON_UNESCAPED_UNICODE);
                                @endphp
                                <tr class="hover:bg-slate-50/50 transition rental-equipment-row"
                                    data-line-id="{{ $line->id }}"
                                    data-required-qty="{{ $requiredQty ?? '' }}"
                                    data-unit="{{ $line->unit }}">
                                    <td class="px-3 py-2.5">
                                        <input type="hidden" name="lines[{{ $idx }}][id]" value="{{ $line->id }}">
                                        <button type="button"
                                            class="btn-view-rental-line font-bold text-slate-800 hover:text-indigo-600 hover:underline transition cursor-pointer text-left"
                                            data-line="{{ $detailPayload }}">
                                            {{ $line->name }}
                                        </button>
                                        <div class="flex flex-wrap items-center gap-1 mt-0.5">
                                            @if($eq?->specification)
                                                <span class="text-[10px] font-mono text-slate-500">{{ $eq->specification }}</span>
                                            @endif
                                            @if($eq === null)
                                                <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-600 border border-slate-200">スポット追加</span>
                                            @endif
                                            @if($hasDrift)
                                                @can('update', \App\Models\RentalOrder::class)
                                                    <button type="button"
                                                        class="btn-apply-single-master-price px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-300 transition cursor-pointer"
                                                        data-master-price="{{ $latestPrice->unit_price }}"
                                                        title="クリックして現行マスター単価を単価欄に反映">
                                                        現行マスター: ¥{{ number_format($latestPrice->unit_price) }} を反映
                                                    </button>
                                                @else
                                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                                                        現行マスター: ¥{{ number_format($latestPrice->unit_price) }}
                                                    </span>
                                                @endcan
                                            @endif
                                        </div>
                                    </td>

                                    <td class="px-3 py-2.5 text-right whitespace-nowrap">
                                        @if($requiredQty !== null)
                                            <div class="font-mono text-slate-700">{{ number_format($requiredQty) }} {{ $line->unit }}</div>
                                            @if($diffBadge !== null)
                                                <span class="badge-req-diff inline-flex items-center px-1.5 py-0.5 rounded-full text-[10px] font-bold border mt-0.5 {{ $diffBadge['classes'] }}">
                                                    {{ $diffBadge['label'] }}
                                                </span>
                                            @endif
                                        @else
                                            <span class="text-slate-300">—</span>
                                        @endif
                                    </td>

                                    <td class="px-3 py-2.5 text-right whitespace-nowrap">
                                        @can('update', \App\Models\RentalOrder::class)
                                            <div class="inline-flex items-center space-x-1">
                                                <input type="number"
                                                    name="lines[{{ $idx }}][quantity]"
                                                    value="{{ $line->quantity }}"
                                                    min="0" max="100000"
                                                    class="input-line-qty w-20 px-2 py-1 bg-white border border-slate-300 rounded-lg text-xs font-mono font-bold text-right text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                                <span class="text-[11px] text-slate-500">{{ $line->unit }}</span>
                                            </div>
                                        @else
                                            <span class="font-mono font-bold text-slate-800">{{ number_format($line->quantity) }} {{ $line->unit }}</span>
                                        @endcan
                                    </td>

                                    <td class="px-3 py-2.5 text-right whitespace-nowrap">
                                        @can('update', \App\Models\RentalOrder::class)
                                            <div class="inline-flex items-center space-x-1">
                                                <span class="text-slate-400">¥</span>
                                                <input type="number"
                                                    name="lines[{{ $idx }}][unit_price]"
                                                    value="{{ $line->unit_price }}"
                                                    min="0" max="99999999"
                                                    class="input-line-unit-price w-24 px-2 py-1 bg-white border border-slate-300 rounded-lg text-xs font-mono font-bold text-right text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                            </div>
                                        @else
                                            <span class="font-mono text-slate-800">¥{{ number_format($line->unit_price) }}</span>
                                        @endcan
                                    </td>

                                    <td class="px-3 py-2.5 text-right font-mono font-bold text-indigo-800 whitespace-nowrap">
                                        <span class="cell-line-subtotal">¥{{ number_format($line->subtotal) }}</span>
                                    </td>

                                    <td class="px-3 py-2.5">
                                        @can('update', \App\Models\RentalOrder::class)
                                            <input type="text"
                                                name="lines[{{ $idx }}][notes]"
                                                value="{{ $line->notes }}"
                                                maxlength="255"
                                                placeholder="設置場所・備考"
                                                class="input-line-notes w-36 px-2 py-1 bg-white border border-slate-200 rounded-lg text-[11px] text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                        @else
                                            <span class="text-[11px] text-slate-600">{{ $line->notes ?: '—' }}</span>
                                        @endcan
                                    </td>

                                    <td class="px-3 py-2.5 text-right whitespace-nowrap">
                                        @can('update', \App\Models\RentalOrder::class)
                                            <div class="inline-flex items-center space-x-1">
                                                <button type="button"
                                                    class="btn-move-line-up px-1.5 py-1 bg-slate-50 hover:bg-slate-100 text-slate-600 border border-slate-200 rounded-md text-xs font-bold transition cursor-pointer disabled:opacity-30 disabled:cursor-not-allowed"
                                                    title="上へ移動"
                                                    aria-label="{{ $line->name }}を1つ上へ移動"
                                                    {{ $loop->first ? 'disabled' : '' }}>
                                                    ↑
                                                </button>
                                                <button type="button"
                                                    class="btn-move-line-down px-1.5 py-1 bg-slate-50 hover:bg-slate-100 text-slate-600 border border-slate-200 rounded-md text-xs font-bold transition cursor-pointer disabled:opacity-30 disabled:cursor-not-allowed"
                                                    title="下へ移動"
                                                    aria-label="{{ $line->name }}を1つ下へ移動"
                                                    {{ $loop->last ? 'disabled' : '' }}>
                                                    ↓
                                                </button>
                                                <button type="button"
                                                    class="btn-edit-equipment-line inline-flex items-center space-x-1 px-2.5 py-1 bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200 rounded-lg text-xs font-bold transition cursor-pointer"
                                                    data-equipment="{{ $editPayload }}">
                                                    <span>✏️</span>
                                                    <span>編集</span>
                                                </button>
                                                <button type="button"
                                                    class="btn-delete-rental-line inline-flex items-center space-x-1 px-2.5 py-1 bg-red-50 hover:bg-red-100 text-red-600 border border-red-200 rounded-lg text-xs font-bold transition cursor-pointer"
                                                    data-delete-url="{{ route('equipments.rentals.lines.destroy', $line) }}"
                                                    data-line-name="{{ $line->name }}">
                                                    <span>🗑️</span>
                                                    <span>削除</span>
                                                </button>
                                            </div>
                                        @endcan
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-4 py-8 text-center text-slate-400">
                                        <p class="font-bold text-slate-600 mb-1">まだレンタル資機材明細が登録されていません。</p>
                                        <p class="text-[11px]">上部の「年次必要数から数量を取込」「マスター未登録を一括追加」または「資機材行を追加」から数量・単価を設定してください。</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </form>
        </section>

        <!-- 5. 労務費等・営業経費・値引き調整明細テーブル -->
        <section class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
            <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold text-slate-800 flex items-center space-x-1.5">
                        <span>🚚</span>
                        <span>労務費等・営業経費・値引き調整</span>
                    </h2>
                    <p class="text-[11px] text-slate-500 mt-0.5">
                        運搬・設営撤去などの労務費等、定率自動計算の営業経費（（資機材費 計＋労務費等 計）× 料率％・円未満切り捨て）、および値引き調整（税抜）を管理します。
                    </p>
                </div>
                @can('update', \App\Models\RentalOrder::class)
                    <div class="flex flex-wrap items-center gap-2">
                        <x-ui.button variant="header-action" id="btn-open-add-overhead-line">
                            <span>📊</span>
                            <span>営業経費(10%)を追加</span>
                        </x-ui.button>
                        <x-ui.button variant="header-action" id="btn-open-add-expense-line">
                            <span>➕</span>
                            <span>労務費等・経費を追加</span>
                        </x-ui.button>
                    </div>
                @endcan
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold">
                        <tr>
                            <th class="px-3 py-2.5">区分</th>
                            <th class="px-3 py-2.5">項目名</th>
                            <th class="px-3 py-2.5 text-right">数量 / 単位</th>
                            <th class="px-3 py-2.5 text-right">単価 / 料率</th>
                            <th class="px-3 py-2.5 text-right">金額(税抜)</th>
                            <th class="px-3 py-2.5">備考</th>
                            <th class="px-3 py-2.5 text-right">操作</th>
                        </tr>
                    </thead>
                    <tbody id="rental-expense-tbody"
                        class="divide-y divide-slate-100 bg-white"
                        data-reorder-url="{{ route('equipments.rentals.lines.reorder') }}"
                        data-edition-id="{{ $edition->id }}"
                        data-reorder-group="expense">
                        @forelse($expenseLines as $exp)
                            @php
                                $expAmount = $totals->lineSubtotal($exp);
                                $expPayload = json_encode($exp->presenter()->toExpenseEditPayload(), JSON_UNESCAPED_UNICODE);
                                $expFormattedRate = $exp->isOverhead() ? $exp->presenter()->formattedRate() : '';
                            @endphp
                            <tr class="hover:bg-slate-50/50 transition rental-expense-row"
                                data-line-id="{{ $exp->id }}"
                                data-line-type="{{ $exp->line_type }}"
                                @if($exp->isOverhead()) data-rate="{{ $exp->rate }}" @endif>
                                <td class="px-3 py-2.5 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold border {{ $exp->line_type_enum->badgeClasses() }}">
                                        {{ $exp->line_type_enum->icon() }} {{ $exp->line_type_enum->label() }}
                                    </span>
                                </td>
                                <td class="px-3 py-2.5 font-bold text-slate-800">
                                    <div>{{ $exp->name }}</div>
                                    @if($exp->isOverhead())
                                        <div class="text-[10px] font-normal text-violet-700 mt-0.5">（資機材費 計 ＋ 労務費等 計）× {{ $expFormattedRate }}%</div>
                                    @endif
                                </td>
                                <td class="px-3 py-2.5 text-right font-mono text-slate-700 whitespace-nowrap">{{ number_format($exp->quantity) }} {{ $exp->unit }}</td>
                                <td class="px-3 py-2.5 text-right font-mono {{ $exp->unit_price < 0 ? 'text-rose-700' : 'text-slate-800' }} whitespace-nowrap">
                                    @if($exp->isOverhead())
                                        <span class="font-bold text-violet-700">{{ $expFormattedRate }}%</span>
                                    @else
                                        {{ $exp->unit_price < 0 ? '-¥' . number_format(abs($exp->unit_price)) : '¥' . number_format($exp->unit_price) }}
                                    @endif
                                </td>
                                <td class="px-3 py-2.5 text-right font-mono font-bold {{ $expAmount < 0 ? 'text-rose-700' : 'text-slate-900' }} whitespace-nowrap">
                                    @if($exp->isOverhead())
                                        <span class="cell-overhead-amount text-violet-800">¥{{ number_format($expAmount) }}</span>
                                    @else
                                        {{ $expAmount < 0 ? '-¥' . number_format(abs($expAmount)) : '¥' . number_format($expAmount) }}
                                    @endif
                                </td>
                                <td class="px-3 py-2.5 text-[11px] text-slate-600">{{ $exp->notes ?: '—' }}</td>
                                <td class="px-3 py-2.5 text-right whitespace-nowrap">
                                    @can('update', \App\Models\RentalOrder::class)
                                        <div class="inline-flex items-center space-x-1">
                                            <button type="button"
                                                class="btn-move-line-up px-1.5 py-1 bg-slate-50 hover:bg-slate-100 text-slate-600 border border-slate-200 rounded-md text-xs font-bold transition cursor-pointer disabled:opacity-30 disabled:cursor-not-allowed"
                                                title="上へ移動"
                                                aria-label="{{ $exp->name }}を1つ上へ移動"
                                                {{ $loop->first ? 'disabled' : '' }}>
                                                ↑
                                            </button>
                                            <button type="button"
                                                class="btn-move-line-down px-1.5 py-1 bg-slate-50 hover:bg-slate-100 text-slate-600 border border-slate-200 rounded-md text-xs font-bold transition cursor-pointer disabled:opacity-30 disabled:cursor-not-allowed"
                                                title="下へ移動"
                                                aria-label="{{ $exp->name }}を1つ下へ移動"
                                                {{ $loop->last ? 'disabled' : '' }}>
                                                ↓
                                            </button>
                                            <button type="button"
                                                class="btn-edit-expense-line inline-flex items-center space-x-1 px-2.5 py-1 bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200 rounded-lg text-xs font-bold transition cursor-pointer"
                                                data-expense="{{ $expPayload }}">
                                                <span>✏️</span>
                                                <span>編集</span>
                                            </button>
                                            <button type="button"
                                                class="btn-delete-rental-line inline-flex items-center space-x-1 px-2.5 py-1 bg-red-50 hover:bg-red-100 text-red-600 border border-red-200 rounded-lg text-xs font-bold transition cursor-pointer"
                                                data-delete-url="{{ route('equipments.rentals.lines.destroy', $exp) }}"
                                                data-line-name="{{ $exp->name }}">
                                                <span>🗑️</span>
                                                <span>削除</span>
                                            </button>
                                        </div>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-6 text-center text-slate-400">
                                    労務費等・営業経費・値引き行はまだ登録されていません。
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <!-- 6. 見積金額合計サマリーパネル -->
        <section class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
            <div class="space-y-3">
                <div class="flex flex-wrap items-baseline justify-between gap-2 text-xs text-slate-600">
                    <div class="font-bold text-slate-800">💴 レンタル料 積算サマリー（{{ $edition->name }}）</div>
                    <p class="text-[11px] text-slate-500">
                        営業経費は（資機材費 計＋労務費等 計）× 料率％、消費税額は税抜合計 × {{ number_format($totals->taxRate, 1) }}%（いずれも円未満切り捨て）で自動算出されます。
                    </p>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-2.5 text-right text-xs">
                    <div class="bg-slate-50 border border-slate-200 rounded-lg px-3 py-2">
                        <div class="text-[10px] text-slate-500">資機材費 計(税抜)</div>
                        <div id="summary-equipment-subtotal" class="font-mono font-bold text-slate-900 mt-0.5">¥{{ number_format($totals->equipmentSubtotal) }}</div>
                    </div>
                    <div class="bg-slate-50 border border-slate-200 rounded-lg px-3 py-2">
                        <div class="text-[10px] text-slate-500">労務費等 計(税抜)</div>
                        <div id="summary-labor-expense-subtotal" class="font-mono font-bold text-slate-900 mt-0.5">¥{{ number_format($totals->laborExpenseSubtotal) }}</div>
                    </div>
                    <div class="bg-violet-50 border border-violet-200 rounded-lg px-3 py-2">
                        <div class="text-[10px] text-violet-700">営業経費(税抜)</div>
                        <div id="summary-overhead-subtotal" class="font-mono font-bold text-violet-800 mt-0.5">¥{{ number_format($totals->overheadSubtotal) }}</div>
                    </div>
                    <div class="bg-slate-50 border border-slate-200 rounded-lg px-3 py-2">
                        <div class="text-[10px] text-slate-500">値引き・調整(税抜)</div>
                        <div id="summary-discount-subtotal" class="font-mono font-bold {{ $totals->discountSubtotal < 0 ? 'text-rose-700' : 'text-slate-900' }} mt-0.5">
                            {{ $totals->discountSubtotal < 0 ? '-¥' . number_format(abs($totals->discountSubtotal)) : '¥' . number_format($totals->discountSubtotal) }}
                        </div>
                    </div>
                    <div class="bg-slate-50 border border-slate-200 rounded-lg px-3 py-2">
                        <div class="text-[10px] text-slate-500">税抜合計</div>
                        <div id="summary-subtotal-excl-tax" class="font-mono font-bold text-slate-900 mt-0.5">¥{{ number_format($totals->subtotalExclTax) }}</div>
                    </div>
                    <div class="bg-slate-50 border border-slate-200 rounded-lg px-3 py-2">
                        <div class="text-[10px] text-slate-500">消費税 ({{ number_format($totals->taxRate, 1) }}%)</div>
                        <div id="summary-tax-amount" class="font-mono font-bold text-slate-900 mt-0.5">¥{{ number_format($totals->taxAmount) }}</div>
                    </div>
                    <div class="bg-indigo-50 border border-indigo-200 rounded-lg px-3 py-2 col-span-2 sm:col-span-1">
                        <div class="text-[10px] font-bold text-indigo-700">税込合計</div>
                        <div id="summary-total-incl-tax" class="font-mono font-bold text-indigo-800 text-sm mt-0.5">¥{{ number_format($totals->totalInclTax) }}</div>
                    </div>
                </div>
            </div>
        </section>
    @endif

</div>

@if($edition)
    <!-- 削除共通フォーム -->
    @can('update', \App\Models\RentalOrder::class)
        <form id="form-rental-line-delete" method="POST" action="" class="hidden">
            @csrf
            @method('DELETE')
        </form>
    @endcan

    @include('equipments.partials.rental-modals')
@endif

@vite(['resources/js/equipment-rentals.js'])
</x-layouts.app>
