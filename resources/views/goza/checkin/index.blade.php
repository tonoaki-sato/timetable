@php
    $canManage = auth()->user()?->can('update', App\Models\GozaDayCheckin::class) ?? false;
    $editionQuery = $edition ? ['festival_edition_id' => $edition->id] : [];
    $consumableHint = $consumableItems
        ->map(static fn ($item): string => $item->name.' ¥'.number_format((int) $item->unit_price))
        ->implode(' / ');
    $sectionTabs = [
        ['key' => 'goza-checkin', 'label' => '当日受付・集金', 'icon' => '🧾', 'url' => route('goza.checkin.index', $editionQuery)],
        ['key' => 'goza-incidents', 'label' => 'インシデント記録', 'icon' => '🚨', 'url' => route('goza.incidents.index', $editionQuery)],
    ];
    $day1Label = $dayLabels[1] ?? '1日目';
    $day2Label = $dayLabels[2] ?? '2日目';
@endphp
<x-layouts.app title="ござ市 当日受付・集金">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3.5 space-y-4">

        <!-- 1. ページヘッダー -->
        <x-page-header
            title="ござ市 当日受付・集金（チェックシート・事後転記）"
            icon="🧾"
            description="開催回次単位で両日統合チェックシート・提出帳票を出力し、終了後に1日目・2日目の出欠・集金・当日追加販売を1画面でまとめて転記・保存します。">
            <x-slot:breadcrumbs>
                <span class="text-slate-500">🎪 ござ市</span>
                <span class="text-slate-300">/</span>
                <span class="text-slate-700 font-bold truncate">🧾 当日受付・集金</span>
            </x-slot:breadcrumbs>

            @if($edition)
                <x-slot:badges>
                    <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-orange-50 text-orange-800 border border-orange-200 whitespace-nowrap">
                        🗓️ {{ $edition->name }}
                    </span>
                </x-slot:badges>
            @endif

            <x-slot:actions>
                <x-ui.button variant="header-action" :href="route('goza.settlement.index', $editionQuery)">
                    <span>📊</span>
                    <span>事後精算・評価へ</span>
                </x-ui.button>
            </x-slot:actions>
        </x-page-header>

        <!-- 2. セクションタブ（運行日切替なし） -->
        <x-section-tabs :tabs="$sectionTabs" active="goza-checkin" label="当日運営セクション切り替え" :meta="$periodLabel" />

        <x-ui.validation-errors title="転記内容の入力エラーがあります。" />

        @if(! $edition)
            <div class="bg-white border border-slate-200 rounded-xl p-8 text-center text-xs text-slate-500">
                開催回次が登録されていません。先に「開催回次・運行日程・権限」から開催回次を登録してください。
            </div>
        @else
            <!-- 3. 現場用 PDF チェックシート・提出帳票出力パネル（7種・1クリック出力） -->
            <section class="bg-white border border-slate-200 rounded-xl p-3.5 shadow-xs space-y-2.5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                        <span>🖨️</span>
                        <span>現場用チェックシート・提出帳票（開催回次一括・運行日切替なし）</span>
                    </h2>
                    <span class="text-[11px] text-slate-500">②・③は1PDF内に1日目・2日目セットで出力されます</span>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-2 text-xs">
                    <a href="{{ route('goza.reports.reception-ledger-pdf', $editionQuery) }}" target="_blank"
                        class="flex items-center gap-1.5 px-2.5 py-2 rounded-lg border border-slate-200 bg-slate-50 hover:bg-indigo-50 hover:border-indigo-300 text-slate-800 hover:text-indigo-700 font-bold transition">
                        <span>①</span>
                        <span class="truncate">受付・集金 PDF</span>
                    </a>
                    <a href="{{ route('goza.reports.equipment-handover-pdf', $editionQuery) }}" target="_blank"
                        class="flex items-center justify-between gap-1 px-2.5 py-2 rounded-lg border border-slate-200 bg-slate-50 hover:bg-indigo-50 hover:border-indigo-300 text-slate-800 hover:text-indigo-700 font-bold transition">
                        <span class="truncate">② 備品貸出返却</span>
                        <span class="shrink-0 px-1.5 py-0.2 rounded bg-indigo-100 text-indigo-800 font-mono text-[10px]">{{ $summary->rentedAppsCount }}</span>
                    </a>
                    <a href="{{ route('goza.reports.setup-patrol-pdf', $editionQuery) }}" target="_blank"
                        class="flex items-center gap-1.5 px-2.5 py-2 rounded-lg border border-slate-200 bg-slate-50 hover:bg-indigo-50 hover:border-indigo-300 text-slate-800 hover:text-indigo-700 font-bold transition">
                        <span>③</span>
                        <span class="truncate">設営確認巡回</span>
                    </a>
                    <a href="{{ route('goza.reports.extra-bag-sales-pdf', $editionQuery) }}" target="_blank"
                        class="flex items-center gap-1.5 px-2.5 py-2 rounded-lg border border-orange-200 bg-orange-50 hover:bg-orange-100 hover:border-orange-300 text-orange-900 font-bold transition">
                        <span>④</span>
                        <span class="truncate">追加ゴミ袋</span>
                    </a>
                    <a href="{{ route('goza.reports.permits-pdf', $editionQuery) }}" target="_blank"
                        class="flex items-center gap-1.5 px-2.5 py-2 rounded-lg border border-slate-200 bg-white hover:bg-indigo-50 hover:border-indigo-300 text-slate-700 hover:text-indigo-700 font-bold transition">
                        <span>🪪</span>
                        <span class="truncate">出店許可証</span>
                    </a>
                    <a href="{{ route('goza.reports.health-center-pdf', $editionQuery) }}" target="_blank"
                        class="flex items-center gap-1.5 px-2.5 py-2 rounded-lg border border-slate-200 bg-white hover:bg-indigo-50 hover:border-indigo-300 text-slate-700 hover:text-indigo-700 font-bold transition">
                        <span>🩺</span>
                        <span class="truncate">保健所食品</span>
                    </a>
                    <a href="{{ route('goza.reports.reception-ledger-csv', $editionQuery) }}"
                        class="flex items-center gap-1.5 px-2.5 py-2 rounded-lg border border-slate-200 bg-white hover:bg-indigo-50 hover:border-indigo-300 text-slate-700 hover:text-indigo-700 font-bold transition">
                        <span>📄</span>
                        <span class="truncate">台帳 CSV</span>
                    </a>
                </div>
            </section>

            <!-- 4. KPI サマリーカード（4枚・リアルタイムプレビュー連動） -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
                <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                    <div class="flex items-center justify-between text-[11px] font-bold text-slate-500">
                        <span>出席状況（1日目 / 2日目）</span>
                        <span class="text-sm">👥</span>
                    </div>
                    <div class="mt-1 font-mono text-xl font-bold text-slate-900">
                        <span class="text-xs font-sans text-slate-500">1日</span> <span data-kpi="day1_checked_in">{{ $summary->day1CheckedInCount }}</span><span class="text-xs text-slate-400">/{{ $summary->day1TargetCount }}</span>
                        <span class="text-slate-300 mx-1">·</span>
                        <span class="text-xs font-sans text-slate-500">2日</span> <span data-kpi="day2_checked_in">{{ $summary->day2CheckedInCount }}</span><span class="text-xs text-slate-400">/{{ $summary->day2TargetCount }}</span>
                    </div>
                    <div class="mt-1 text-[10px] text-slate-500">確定対象 {{ $summary->approvedCount }} 店舗（両日統合）</div>
                </div>

                <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                    <div class="flex items-center justify-between text-[11px] font-bold text-slate-500">
                        <span>本体 集金実績（2日分込み）</span>
                        <span class="text-sm">💴</span>
                    </div>
                    <div data-kpi="collected_amount" class="mt-1 font-mono text-2xl font-bold text-indigo-700">
                        ¥{{ number_format($summary->collectedTotalAmount) }}
                    </div>
                    <div class="mt-1 text-[10px] text-slate-500">
                        契約 ¥{{ number_format($summary->contractTotalAmount) }} ／ 未集金 <span data-kpi="unpaid_all" class="font-bold font-mono text-slate-700">{{ $summary->unpaidAllCount }}</span>件
                    </div>
                </div>

                <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                    <div class="flex items-center justify-between text-[11px] font-bold text-slate-500">
                        <span>当日追加販売（ゴミ袋等）</span>
                        <span class="text-sm">🛍️</span>
                    </div>
                    <div data-kpi="item_sales_amount" class="mt-1 font-mono text-2xl font-bold text-orange-700">
                        ¥{{ number_format($summary->itemSalesTotalAmount) }}
                    </div>
                    <div class="mt-1 text-[10px] text-slate-500 font-mono truncate" title="{{ $consumableHint }}">
                        1日 <span data-kpi="item_sales_day1">¥{{ number_format($summary->itemSalesDay1Amount) }}</span> ／ 2日 <span data-kpi="item_sales_day2">¥{{ number_format($summary->itemSalesDay2Amount) }}</span>
                    </div>
                </div>

                <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                    <div class="flex items-center justify-between text-[11px] font-bold text-slate-500">
                        <span>現金合計（2日計・レジ突合額）</span>
                        <span class="text-sm">🧾</span>
                    </div>
                    <div data-kpi="total_cash_amount" class="mt-1 font-mono text-2xl font-bold text-emerald-700">
                        ¥{{ number_format($summary->totalCashAmount) }}
                    </div>
                    <div class="mt-1 text-[10px] text-slate-500 font-mono">
                        1日 <span data-kpi="total_cash_day1">¥{{ number_format($summary->totalCashDay1Amount) }}</span> ／ 2日 <span data-kpi="total_cash_day2">¥{{ number_format($summary->totalCashDay2Amount) }}</span>
                    </div>
                </div>
            </div>

            <!-- 5. 即時検索・クイックフィルタバー -->
            <div class="bg-slate-50 border border-slate-200 rounded-xl p-3 shadow-2xs flex flex-col lg:flex-row lg:items-center justify-between gap-2.5 text-xs">
                <div class="flex flex-wrap items-center gap-2 flex-1">
                    <input type="text" id="gozaCheckinSearch" value="{{ $search }}"
                        placeholder="コマ番号・申込番号・屋号・よみカナ・出品内容で絞り込み..."
                        class="w-full sm:w-72 px-3 py-1.5 bg-white border border-slate-300 rounded-lg text-xs text-slate-900 placeholder:text-slate-400">
                    <div class="flex flex-wrap items-center gap-1" id="gozaCheckinFilters">
                        @php
                            $filterDefs = [
                                '' => 'すべて',
                                'expected' => '未転記あり',
                                'unpaid' => '未集金',
                                'absent' => '欠席あり',
                                'day1' => '1日目対象',
                                'day2' => '2日目対象',
                            ];
                        @endphp
                        @foreach($filterDefs as $key => $label)
                            <button type="button"
                                data-filter-btn="{{ $key }}"
                                class="px-2.5 py-1 rounded-lg border font-bold transition cursor-pointer {{ $filter === $key ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-100' }}">
                                {{ $label }}
                            </button>
                        @endforeach
                        <button type="button" id="gozaCheckinFilterReset"
                            class="px-2.5 py-1 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-slate-600 font-bold cursor-pointer">
                            クリア
                        </button>
                    </div>
                </div>
                <div class="text-[11px] font-mono text-slate-600 shrink-0">
                    表示 <span id="gozaVisibleRowCount" class="font-bold text-slate-900">{{ count($rows) }}</span> / {{ count($rows) }} 店舗
                </div>
            </div>

            <!-- 6. 単一トランザクション一括転記フォーム（両日統合） -->
            <form id="gozaBulkCheckinForm" method="POST" action="{{ route('goza.checkin.bulk-update') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="festival_edition_id" value="{{ $edition->id }}">

                <!-- 共通アクションバー -->
                <div class="bg-white border border-slate-200 rounded-xl px-4 py-2.5 shadow-xs flex flex-wrap items-center justify-between gap-2 text-xs">
                    <div class="flex flex-wrap items-center gap-2">
                        @if($canManage)
                            <button type="button" id="btnBulkFillAttended"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 font-bold transition cursor-pointer">
                                <span>⚡</span>
                                <span>未転記を全員「両日出席・満額集金済(1日目)」に一括セット</span>
                            </button>
                        @endif
                        <span id="gozaDirtyBadge" class="hidden px-2 py-0.5 rounded-full bg-amber-50 text-amber-800 border border-amber-300 text-[11px] font-bold">
                            未保存の変更あり
                        </span>
                    </div>
                    @if($canManage)
                        <button type="submit" id="btnBulkSaveCheckins"
                            class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-bold shadow-2xs transition cursor-pointer">
                            <span>💾</span>
                            <span>転記内容を一括保存</span>
                        </button>
                    @else
                        <span class="text-[11px] text-slate-500 font-bold">閲覧専用モード</span>
                    @endif
                </div>

                <!-- 上段: 受付・本体集金 一括転記テーブル（1申込＝1行） -->
                <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
                    <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between text-xs">
                        <h2 class="font-bold text-slate-800">① 受付・本体集金 一括転記（全{{ count($rows) }}店舗・両日統合）</h2>
                        <span class="text-[11px] text-slate-500">屋号をクリックすると申込詳細・料金内訳・注意事項を閲覧できます</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs border-collapse">
                            <thead>
                                <tr class="bg-slate-50/80 border-b border-slate-200 text-slate-600 font-semibold">
                                    <th class="py-2.5 px-3 whitespace-nowrap">コマ / 参加日</th>
                                    <th class="py-2.5 px-3">屋号・出店者</th>
                                    <th class="py-2.5 px-3 text-right whitespace-nowrap">契約額</th>
                                    <th class="py-2.5 px-3 whitespace-nowrap">{{ $day1Label }}</th>
                                    <th class="py-2.5 px-3 whitespace-nowrap">{{ $day2Label }}</th>
                                    <th class="py-2.5 px-3 whitespace-nowrap">本体集金（2日分込み）</th>
                                    <th class="py-2.5 px-3">備考</th>
                                    <th class="py-2.5 px-3 text-center whitespace-nowrap">事案</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100" id="gozaCheckinTableBody">
                                @forelse($rows as $index => $row)
                                    @php
                                        /** @var App\DTOs\Goza\GozaReceptionRowDTO $row */
                                        $app = $row->application;
                                        $vendor = $app->vendor;
                                        $searchHaystack = mb_strtolower(implode(' ', array_filter([
                                            implode(' ', $row->boothCodes),
                                            $app->application_code,
                                            $vendor?->name ?? '',
                                            $vendor?->name_kana ?? '',
                                            $app->items_summary ?? '',
                                        ])));
                                        $detailPayload = json_encode([
                                            'application_code' => $app->application_code,
                                            'booth_codes' => $row->boothCodes,
                                            'participation_label' => $row->participationDays->label(),
                                            'vendor_name' => $vendor?->name ?? '(名称未設定)',
                                            'vendor_kana' => $vendor?->name_kana ?? '',
                                            'member_type_label' => $app->member_type_enum->shortLabel(),
                                            'items_summary' => $app->items_summary ?? '',
                                            'booth_fee_subtotal' => (int) $app->booth_fee_subtotal,
                                            'rental_fee_subtotal' => (int) $app->rental_fee_subtotal,
                                            'fee_adjustment' => (int) $app->fee_adjustment,
                                            'adjustment_reason' => (string) ($app->adjustment_reason ?? ''),
                                            'total_fee' => (int) $app->total_fee,
                                            'payment_completed' => $row->paymentCompleted,
                                            'collected_amount' => $row->collectedAmount,
                                            'collected_day' => $row->collectedDay,
                                            'day1_status_label' => $row->participatesDay1 ? $row->day1AttendanceEnum->label() : '対象外',
                                            'day2_status_label' => $row->participatesDay2 ? $row->day2AttendanceEnum->label() : '対象外',
                                            'lines' => $row->applicationLines,
                                            'equipments' => $row->rentalEquipments,
                                            'item_sales' => array_map(static fn ($s): array => [
                                                'sale_day' => $s->saleDay,
                                                'item_name' => $s->itemName,
                                                'unit_label' => $s->unitLabel,
                                                'quantity' => $s->quantity,
                                                'subtotal_amount' => $s->subtotalAmount,
                                                'notes' => $s->notes,
                                            ], $row->itemSales),
                                            'contact_person' => $canViewSensitive ? ($vendor?->contact_person ?? '') : '非公開',
                                            'contact' => $canViewSensitive ? ($vendor?->contact ?? '') : '非公開',
                                            'is_watchlisted' => (bool) ($vendor?->is_watchlisted ?? false),
                                            'vendor_notes' => (string) ($vendor?->notes ?? ''),
                                            'consultation_memo' => (string) ($app->consultation_memo ?? ''),
                                        ], JSON_UNESCAPED_UNICODE);
                                    @endphp
                                    <tr data-checkin-row
                                        data-search="{{ $searchHaystack }}"
                                        data-day1-active="{{ $row->participatesDay1 ? '1' : '0' }}"
                                        data-day2-active="{{ $row->participatesDay2 ? '1' : '0' }}"
                                        data-day1-status="{{ $row->day1AttendanceStatus }}"
                                        data-day2-status="{{ $row->day2AttendanceStatus }}"
                                        data-paid="{{ $row->paymentCompleted ? '1' : '0' }}"
                                        data-total-fee="{{ (int) $app->total_fee }}"
                                        class="hover:bg-slate-50/70 transition">
                                        <td class="py-2.5 px-3 whitespace-nowrap">
                                            <input type="hidden" name="records[{{ $index }}][goza_application_id]" value="{{ $app->id }}">
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded bg-slate-100 border border-slate-200 font-mono font-bold text-slate-800 text-[11px]">
                                                {{ implode(', ', $row->boothCodes) ?: '未配置' }}
                                            </span>
                                            <div class="flex items-center gap-1 mt-0.5">
                                                <span class="font-mono text-[10px] text-slate-500">{{ $app->application_code }}</span>
                                                <span class="px-1 py-0.2 rounded border text-[9px] font-bold {{ $row->participationDays->badgeClasses() }}">
                                                    {{ $row->participationDays->shortLabel() }}
                                                </span>
                                            </div>
                                        </td>
                                        <td class="py-2.5 px-3">
                                            <button type="button"
                                                data-open-reception-detail
                                                data-detail="{{ $detailPayload }}"
                                                class="text-left font-bold text-slate-900 hover:text-indigo-600 hover:underline transition cursor-pointer">
                                                {{ $vendor?->name ?? '(名称未設定)' }}
                                            </button>
                                            <div class="flex flex-wrap items-center gap-1 mt-0.5">
                                                @if($vendor?->name_kana)
                                                    <span class="text-[10px] text-slate-500">{{ $vendor->name_kana }}</span>
                                                @endif
                                                @if($vendor?->is_watchlisted)
                                                    <span class="px-1 py-0.2 rounded bg-red-50 text-red-700 border border-red-200 text-[9px] font-bold">要注意</span>
                                                @endif
                                                @if($row->itemSalesAmount > 0)
                                                    <span class="px-1.5 py-0.2 rounded bg-orange-50 text-orange-800 border border-orange-200 text-[10px] font-mono font-bold">
                                                        追加販売 ¥{{ number_format($row->itemSalesAmount) }}
                                                    </span>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="py-2.5 px-3 text-right font-mono font-bold text-slate-900 whitespace-nowrap">
                                            ¥{{ number_format($app->total_fee) }}
                                        </td>
                                        <td class="py-2.5 px-3 whitespace-nowrap">
                                            @if($row->participatesDay1)
                                                <select name="records[{{ $index }}][day1_attendance_status]"
                                                    data-role="day1-attendance"
                                                    aria-label="1日目出欠"
                                                    @disabled(! $canManage)
                                                    class="bg-white border border-slate-300 rounded-lg px-2 py-1 text-xs font-bold text-slate-800 disabled:bg-slate-100">
                                                    @foreach($attendanceStatuses as $st)
                                                        <option value="{{ $st->value }}" @selected($row->day1AttendanceStatus === $st->value)>
                                                            {{ $st->label() }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            @else
                                                <input type="hidden" name="records[{{ $index }}][day1_attendance_status]" value="expected">
                                                <span class="text-[11px] text-slate-400">— 対象外</span>
                                            @endif
                                        </td>
                                        <td class="py-2.5 px-3 whitespace-nowrap">
                                            @if($row->participatesDay2)
                                                <select name="records[{{ $index }}][day2_attendance_status]"
                                                    data-role="day2-attendance"
                                                    aria-label="2日目出欠"
                                                    @disabled(! $canManage)
                                                    class="bg-white border border-slate-300 rounded-lg px-2 py-1 text-xs font-bold text-slate-800 disabled:bg-slate-100">
                                                    @foreach($attendanceStatuses as $st)
                                                        <option value="{{ $st->value }}" @selected($row->day2AttendanceStatus === $st->value)>
                                                            {{ $st->label() }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            @else
                                                <input type="hidden" name="records[{{ $index }}][day2_attendance_status]" value="expected">
                                                <span class="text-[11px] text-slate-400">— 対象外</span>
                                            @endif
                                        </td>
                                        <td class="py-2.5 px-3 whitespace-nowrap">
                                            <div class="flex items-center gap-1.5">
                                                <label class="inline-flex items-center gap-1 cursor-pointer select-none">
                                                    <input type="checkbox"
                                                        name="records[{{ $index }}][payment_completed]"
                                                        value="1"
                                                        data-role="payment-completed"
                                                        @checked($row->paymentCompleted)
                                                        @disabled(! $canManage)
                                                        class="rounded border-slate-300 text-indigo-600">
                                                    <span class="text-[11px] font-bold text-slate-700">済</span>
                                                </label>
                                                <input type="number"
                                                    name="records[{{ $index }}][collected_amount]"
                                                    value="{{ $row->collectedAmount }}"
                                                    min="0"
                                                    max="1000000"
                                                    data-role="collected-amount"
                                                    aria-label="集金額"
                                                    @disabled(! $canManage)
                                                    class="w-24 px-2 py-1 bg-white border border-slate-300 rounded-lg text-xs font-mono text-right text-slate-900 disabled:bg-slate-100">
                                                <select name="records[{{ $index }}][collected_day]"
                                                    data-role="collected-day"
                                                    aria-label="集金日"
                                                    @disabled(! $canManage)
                                                    class="bg-white border border-slate-300 rounded-lg px-1.5 py-1 text-[11px] font-bold text-slate-700 disabled:bg-slate-100">
                                                    <option value="">日?</option>
                                                    <option value="1" @selected($row->collectedDay === 1)>1日目</option>
                                                    <option value="2" @selected($row->collectedDay === 2)>2日目</option>
                                                </select>
                                            </div>
                                        </td>
                                        <td class="py-2.5 px-3 min-w-[150px]">
                                            <input type="text"
                                                name="records[{{ $index }}][notes]"
                                                value="{{ $row->checkin?->notes ?? '' }}"
                                                maxlength="1000"
                                                placeholder="過不足・破損等"
                                                @disabled(! $canManage)
                                                class="w-full px-2 py-1 bg-white border border-slate-300 rounded-lg text-xs text-slate-900 disabled:bg-slate-100">
                                        </td>
                                        <td class="py-2.5 px-3 text-center whitespace-nowrap">
                                            <a href="{{ route('goza.incidents.index', ['festival_edition_id' => $edition->id, 'goza_application_id' => $app->id]) }}"
                                                title="この出店者のインシデントを記録"
                                                class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-slate-50 hover:bg-red-50 border border-slate-200 hover:border-red-300 transition">
                                                🚨
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="py-8 text-center text-slate-400">この開催回次の確定申込データがありません。</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- 下段: 当日追加販売（追加ゴミ袋等）事後転記カード（両日統合・発生分だけ登録） -->
                <section class="bg-white border border-orange-200 rounded-xl shadow-xs overflow-hidden">
                    <div class="px-4 py-3 bg-orange-50/70 border-b border-orange-200 flex flex-wrap items-center justify-between gap-2 text-xs">
                        <div>
                            <h2 class="font-bold text-orange-950 flex items-center gap-1.5">
                                <span>🛍️</span>
                                <span>② 当日追加販売（追加ゴミ袋等）事後転記（発生分だけ登録）</span>
                            </h2>
                            <p class="text-[11px] text-orange-900/80 mt-0.5">
                                別紙④の記載内容から、販売日（1日目／2日目）を選んで発生分だけ行を追加してください。店名控え忘れ等は「店舗未指定（日計まとめ）」で計上できます。
                            </p>
                        </div>
                        @if($canManage)
                            <button type="button" id="btnAddItemSaleRow"
                                class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-orange-600 hover:bg-orange-700 text-white font-bold shadow-2xs transition cursor-pointer">
                                <span>➕</span>
                                <span>販売行を追加</span>
                            </button>
                        @endif
                    </div>

                    <div class="p-3.5 space-y-2">
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs border-collapse">
                                <thead>
                                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold">
                                        <th class="py-2 px-2 whitespace-nowrap">販売日</th>
                                        <th class="py-2 px-2">購入出店者</th>
                                        <th class="py-2 px-2">販売品目</th>
                                        <th class="py-2 px-2 text-right whitespace-nowrap">数量</th>
                                        <th class="py-2 px-2 text-right whitespace-nowrap">小計</th>
                                        <th class="py-2 px-2">備考</th>
                                        <th class="py-2 px-2 text-center whitespace-nowrap">削除</th>
                                    </tr>
                                </thead>
                                <tbody id="gozaItemSalesBody" class="divide-y divide-slate-100">
                                    @foreach($itemSales as $sIdx => $sale)
                                        <tr data-item-sale-row class="hover:bg-orange-50/30">
                                            <td class="py-2 px-2 whitespace-nowrap">
                                                <input type="hidden" name="item_sales[{{ $sIdx }}][id]" value="{{ $sale->id }}">
                                                <select name="item_sales[{{ $sIdx }}][sale_day]"
                                                    data-role="sale-day"
                                                    required
                                                    @disabled(! $canManage)
                                                    class="px-2 py-1 bg-white border border-slate-300 rounded-lg text-xs font-bold text-slate-900 disabled:bg-slate-100">
                                                    <option value="1" @selected($sale->saleDay === 1)>1日目</option>
                                                    <option value="2" @selected($sale->saleDay === 2)>2日目</option>
                                                </select>
                                            </td>
                                            <td class="py-2 px-2 min-w-[200px]">
                                                <select name="item_sales[{{ $sIdx }}][goza_application_id]"
                                                    @disabled(! $canManage)
                                                    class="w-full px-2 py-1 bg-white border border-slate-300 rounded-lg text-xs text-slate-900 disabled:bg-slate-100">
                                                    <option value="">店舗未指定（日計まとめ）</option>
                                                    @foreach($rows as $optRow)
                                                        <option value="{{ $optRow->application->id }}" @selected($sale->gozaApplicationId === $optRow->application->id)>
                                                            [{{ $optRow->primaryCode }}] {{ $optRow->application->vendor?->name ?? '(名称未設定)' }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </td>
                                            <td class="py-2 px-2 min-w-[180px]">
                                                <select name="item_sales[{{ $sIdx }}][goza_rental_item_id]"
                                                    data-role="sale-item"
                                                    data-original-item-id="{{ $sale->gozaRentalItemId }}"
                                                    data-original-unit-price="{{ $sale->unitPrice }}"
                                                    required
                                                    @disabled(! $canManage)
                                                    class="w-full px-2 py-1 bg-white border border-slate-300 rounded-lg text-xs text-slate-900 disabled:bg-slate-100">
                                                    @foreach($consumableItems as $cItem)
                                                        <option value="{{ $cItem->id }}"
                                                            data-unit-price="{{ (int) $cItem->unit_price }}"
                                                            @selected($sale->gozaRentalItemId === (int) $cItem->id)>
                                                            {{ $cItem->name }}（¥{{ number_format((int) $cItem->unit_price) }}/{{ $cItem->unit_label }}）
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </td>
                                            <td class="py-2 px-2 whitespace-nowrap">
                                                <input type="number"
                                                    name="item_sales[{{ $sIdx }}][quantity]"
                                                    value="{{ $sale->quantity }}"
                                                    min="1"
                                                    max="500"
                                                    required
                                                    data-role="sale-qty"
                                                    @disabled(! $canManage)
                                                    class="w-20 px-2 py-1 bg-white border border-slate-300 rounded-lg text-xs font-mono text-right text-slate-900 disabled:bg-slate-100">
                                            </td>
                                            <td class="py-2 px-2 text-right font-mono font-bold text-orange-800 whitespace-nowrap" data-role="sale-subtotal">
                                                ¥{{ number_format($sale->subtotalAmount) }}
                                            </td>
                                            <td class="py-2 px-2 min-w-[180px]">
                                                <input type="text"
                                                    name="item_sales[{{ $sIdx }}][notes]"
                                                    value="{{ $sale->notes }}"
                                                    maxlength="255"
                                                    placeholder="メモ・出典等"
                                                    @disabled(! $canManage)
                                                    class="w-full px-2 py-1 bg-white border border-slate-300 rounded-lg text-xs text-slate-900 disabled:bg-slate-100">
                                            </td>
                                            <td class="py-2 px-2 text-center whitespace-nowrap">
                                                @if($canManage)
                                                    <button type="button" data-remove-sale-row
                                                        class="px-2 py-1 rounded-lg bg-red-50 hover:bg-red-100 text-red-600 border border-red-200 text-xs font-bold cursor-pointer">
                                                        削除
                                                    </button>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div id="gozaItemSalesEmpty" class="{{ count($itemSales) === 0 ? '' : 'hidden' }} py-4 text-center text-xs text-slate-400">
                            追加販売記録はありません。発生分がある場合は「＋ 販売行を追加」から登録してください。
                        </div>
                    </div>
                </section>
            </form>
        @endif
    </div>

    <!-- 当日追加販売 行追加テンプレート -->
    <template id="gozaItemSaleRowTemplate">
        <tr data-item-sale-row class="hover:bg-orange-50/30">
            <td class="py-2 px-2 whitespace-nowrap">
                <select data-name-field="sale_day"
                    data-role="sale-day"
                    required
                    class="px-2 py-1 bg-white border border-slate-300 rounded-lg text-xs font-bold text-slate-900">
                    <option value="1" selected>1日目</option>
                    <option value="2">2日目</option>
                </select>
            </td>
            <td class="py-2 px-2 min-w-[200px]">
                <select data-name-field="goza_application_id"
                    class="w-full px-2 py-1 bg-white border border-slate-300 rounded-lg text-xs text-slate-900">
                    <option value="">店舗未指定（日計まとめ）</option>
                    @foreach($rows as $optRow)
                        <option value="{{ $optRow->application->id }}">
                            [{{ $optRow->primaryCode }}] {{ $optRow->application->vendor?->name ?? '(名称未設定)' }}
                        </option>
                    @endforeach
                </select>
            </td>
            <td class="py-2 px-2 min-w-[180px]">
                <select data-name-field="goza_rental_item_id"
                    data-role="sale-item"
                    required
                    class="w-full px-2 py-1 bg-white border border-slate-300 rounded-lg text-xs text-slate-900">
                    @foreach($consumableItems as $cItem)
                        <option value="{{ $cItem->id }}" data-unit-price="{{ (int) $cItem->unit_price }}">
                            {{ $cItem->name }}（¥{{ number_format((int) $cItem->unit_price) }}/{{ $cItem->unit_label }}）
                        </option>
                    @endforeach
                </select>
            </td>
            <td class="py-2 px-2 whitespace-nowrap">
                <input type="number"
                    data-name-field="quantity"
                    data-role="sale-qty"
                    value="1"
                    min="1"
                    max="500"
                    required
                    class="w-20 px-2 py-1 bg-white border border-slate-300 rounded-lg text-xs font-mono text-right text-slate-900">
            </td>
            <td class="py-2 px-2 text-right font-mono font-bold text-orange-800 whitespace-nowrap" data-role="sale-subtotal">
                ¥0
            </td>
            <td class="py-2 px-2 min-w-[180px]">
                <input type="text"
                    data-name-field="notes"
                    maxlength="255"
                    placeholder="メモ・出典等"
                    class="w-full px-2 py-1 bg-white border border-slate-300 rounded-lg text-xs text-slate-900">
            </td>
            <td class="py-2 px-2 text-center whitespace-nowrap">
                <button type="button" data-remove-sale-row
                    class="px-2 py-1 rounded-lg bg-red-50 hover:bg-red-100 text-red-600 border border-red-200 text-xs font-bold cursor-pointer">
                    削除
                </button>
            </td>
        </tr>
    </template>

    <!-- 閲覧専用 受付詳細モーダル -->
    <div id="gozaReceptionDetailModal" class="hidden fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="gozaDetailTitle">
        <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs" data-close-detail-modal></div>
        <div class="flex min-h-full items-center justify-center p-4">
            <div class="relative w-full sm:max-w-2xl rounded-2xl bg-white shadow-xl border border-slate-200 overflow-hidden">
                <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                    <div>
                        <h3 id="gozaDetailTitle" class="text-sm font-bold text-slate-900">出店者詳細</h3>
                        <p id="gozaDetailSub" class="text-[11px] text-slate-500 font-mono mt-0.5"></p>
                    </div>
                    <button type="button" data-close-detail-modal class="text-slate-400 hover:text-slate-600 text-lg cursor-pointer">✕</button>
                </div>
                <div class="p-5 space-y-3.5 text-xs max-h-[75vh] overflow-y-auto">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 space-y-1">
                            <div class="font-bold text-slate-700">料金内訳（2日分込み）</div>
                            <div class="flex justify-between"><span>出店料小計</span><span id="detailBoothFee" class="font-mono font-bold"></span></div>
                            <div class="flex justify-between"><span>貸出備品料小計</span><span id="detailRentalFee" class="font-mono font-bold"></span></div>
                            <div class="flex justify-between"><span>個別調整額</span><span id="detailAdjustment" class="font-mono font-bold"></span></div>
                            <div id="detailAdjustmentReason" class="text-[11px] text-slate-500"></div>
                            <div class="flex justify-between pt-1 border-t border-slate-200 font-bold text-slate-900"><span>契約合計</span><span id="detailTotalFee" class="font-mono"></span></div>
                            <div class="flex justify-between text-indigo-700 font-bold"><span>集金状況</span><span id="detailPaymentStatus" class="font-mono"></span></div>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 space-y-1">
                            <div class="font-bold text-slate-700">連絡先・参加日程</div>
                            <div><span class="text-slate-500">参加日程:</span> <span id="detailParticipation" class="font-bold"></span></div>
                            <div><span class="text-slate-500">出欠:</span> <span id="detailAttendancePair" class="font-bold"></span></div>
                            <div><span class="text-slate-500">区分:</span> <span id="detailMemberType" class="font-bold"></span></div>
                            <div><span class="text-slate-500">品目:</span> <span id="detailItemsSummary"></span></div>
                            <div><span class="text-slate-500">担当:</span> <span id="detailContactPerson"></span></div>
                            <div><span class="text-slate-500">連絡先:</span> <span id="detailContact" class="font-mono"></span></div>
                        </div>
                    </div>

                    <div class="p-3 rounded-xl bg-white border border-slate-200 space-y-1">
                        <div class="font-bold text-slate-700">申込区分明細</div>
                        <ul id="detailLinesList" class="space-y-0.5 text-slate-700"></ul>
                    </div>

                    <div class="p-3 rounded-xl bg-white border border-slate-200 space-y-1">
                        <div class="font-bold text-slate-700">貸出備品契約明細</div>
                        <ul id="detailEquipmentsList" class="space-y-0.5 text-slate-700"></ul>
                    </div>

                    <div class="p-3 rounded-xl bg-orange-50/50 border border-orange-200 space-y-1">
                        <div class="font-bold text-orange-900">当日追加販売履歴</div>
                        <ul id="detailItemSalesList" class="space-y-0.5 text-orange-950"></ul>
                    </div>

                    <div class="p-3 rounded-xl bg-amber-50/50 border border-amber-200 space-y-1">
                        <div class="font-bold text-amber-900">注意事項・相談メモ</div>
                        <div id="detailWatchlistFlag" class="hidden inline-block px-1.5 py-0.5 rounded bg-red-100 text-red-800 font-bold text-[10px]">要注意出店者</div>
                        <div id="detailVendorNotes" class="text-slate-700"></div>
                        <div id="detailConsultationMemo" class="text-slate-700"></div>
                    </div>
                </div>
                <div class="px-5 py-3 bg-slate-50 border-t border-slate-200 flex justify-end">
                    <x-ui.button variant="secondary" size="sm" type="button" data-close-detail-modal>閉じる</x-ui.button>
                </div>
            </div>
        </div>
    </div>

    @vite(['resources/js/goza-checkin.js'])
</x-layouts.app>
