@php
    $canManage = auth()->user()?->can('update', App\Models\GozaDayCheckin::class) ?? false;
    $consumableHint = $consumableItems
        ->map(static fn ($item): string => $item->name.' ¥'.number_format((int) $item->unit_price))
        ->implode(' / ');
@endphp
<x-layouts.app :title="$timetable->name . ' 当日受付・集金'">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3.5 space-y-4">

        <!-- 1. ページヘッダー -->
        <x-page-header
            :title="$timetable->name . ' 当日受付・集金（チェックシート・事後転記）'"
            icon="🧾"
            description="印刷用チェックシート4種を出力し、終了後に結果（出欠・集金・当日追加販売）をまとめて転記・保存します。">
            <x-slot:breadcrumbs>
                <a href="{{ route('timetables.show', $timetable) }}" class="hover:text-indigo-600 transition flex items-center space-x-1 shrink-0">
                    <span>📅</span>
                    <span>{{ $timetable->name }}</span>
                </a>
                <span class="text-slate-300">/</span>
                <span class="text-slate-700 font-bold truncate">🧾 当日受付・集金</span>
            </x-slot:breadcrumbs>

            <x-slot:actions>
                <x-ui.button variant="header-action" :href="route('goza.settlement.index', array_filter(['festival_edition_id' => $timetable->festival_edition_id]))">
                    <span>📊</span>
                    <span>事後精算・評価へ</span>
                </x-ui.button>
            </x-slot:actions>
        </x-page-header>

        <!-- 2. 運行日コンテキストバー（2タブ構成） -->
        <x-timetable-context-bar :timetable="$timetable" active="goza-checkin" />

        <x-ui.validation-errors title="転記内容の入力エラーがあります。" />

        <!-- 3. 現場用 PDF チェックシート出力パネル -->
        <section class="bg-white border border-slate-200 rounded-xl p-3.5 shadow-xs space-y-2.5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                    <span>🖨️</span>
                    <span>現場用チェックシート・提出帳票（印刷して使用）</span>
                </h2>
                <span class="text-[11px] text-slate-500">現場で紙シートへ記入し、終了後に下の一括転記フォームへ入力します</span>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2 text-xs">
                <a href="{{ route('timetables.goza.reports.reception-ledger-pdf', $timetable) }}" target="_blank"
                    class="flex items-center gap-1.5 px-2.5 py-2 rounded-lg border border-slate-200 bg-slate-50 hover:bg-indigo-50 hover:border-indigo-300 text-slate-800 hover:text-indigo-700 font-bold transition">
                    <span>①</span>
                    <span class="truncate">受付・集金 PDF</span>
                </a>
                <a href="{{ route('timetables.goza.reports.equipment-handover-pdf', $timetable) }}" target="_blank"
                    class="flex items-center justify-between gap-1 px-2.5 py-2 rounded-lg border border-slate-200 bg-slate-50 hover:bg-indigo-50 hover:border-indigo-300 text-slate-800 hover:text-indigo-700 font-bold transition">
                    <span class="truncate">② 備品貸出返却 PDF</span>
                    <span class="shrink-0 px-1.5 py-0.2 rounded bg-indigo-100 text-indigo-800 font-mono text-[10px]">{{ $summary->rentedAppsCount }}</span>
                </a>
                <a href="{{ route('timetables.goza.reports.setup-patrol-pdf', $timetable) }}" target="_blank"
                    class="flex items-center gap-1.5 px-2.5 py-2 rounded-lg border border-slate-200 bg-slate-50 hover:bg-indigo-50 hover:border-indigo-300 text-slate-800 hover:text-indigo-700 font-bold transition">
                    <span>③</span>
                    <span class="truncate">設営確認巡回 PDF</span>
                </a>
                <a href="{{ route('timetables.goza.reports.extra-bag-sales-pdf', $timetable) }}" target="_blank"
                    class="flex items-center gap-1.5 px-2.5 py-2 rounded-lg border border-orange-200 bg-orange-50 hover:bg-orange-100 hover:border-orange-300 text-orange-900 font-bold transition">
                    <span>④</span>
                    <span class="truncate">追加ゴミ袋 PDF</span>
                </a>
                <a href="{{ route('timetables.goza.reports.permits-pdf', $timetable) }}" target="_blank"
                    class="flex items-center gap-1.5 px-2.5 py-2 rounded-lg border border-slate-200 bg-white hover:bg-indigo-50 hover:border-indigo-300 text-slate-700 hover:text-indigo-700 font-bold transition">
                    <span>🪪</span>
                    <span class="truncate">出店許可証 PDF</span>
                </a>
                <a href="{{ route('timetables.goza.reports.reception-ledger-csv', $timetable) }}"
                    class="flex items-center gap-1.5 px-2.5 py-2 rounded-lg border border-slate-200 bg-white hover:bg-indigo-50 hover:border-indigo-300 text-slate-700 hover:text-indigo-700 font-bold transition">
                    <span>📄</span>
                    <span class="truncate">受付集金 CSV</span>
                </a>
            </div>
        </section>

        <!-- 4. KPI サマリーカード（4枚・リアルタイムプレビュー連動） -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <div class="flex items-center justify-between text-[11px] font-bold text-slate-500">
                    <span>出席 ／ 未転記 ／ 欠席</span>
                    <span class="text-sm">👥</span>
                </div>
                <div class="mt-1 font-mono text-2xl font-bold text-slate-900">
                    <span data-kpi="checked_in">{{ $summary->checkedInCount }}</span>
                    <span class="text-sm text-slate-400 font-normal">/</span>
                    <span data-kpi="expected" class="text-lg text-slate-600">{{ $summary->expectedCount }}</span>
                    <span class="text-sm text-slate-400 font-normal">/</span>
                    <span data-kpi="absent" class="text-lg text-amber-700">{{ $summary->absentCount }}</span>
                </div>
                <div class="mt-1 text-[10px] text-slate-500">本日対象 {{ $summary->approvedCount }} 店舗</div>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <div class="flex items-center justify-between text-[11px] font-bold text-slate-500">
                    <span>本日 集金実績</span>
                    <span class="text-sm">💴</span>
                </div>
                <div data-kpi="collected_amount" class="mt-1 font-mono text-2xl font-bold text-indigo-700">
                    ¥{{ number_format($summary->collectedTodayAmount) }}
                </div>
                <div class="mt-1 text-[10px] text-slate-500">
                    予定 ¥{{ number_format($summary->dueTotalAmount) }} ／ 未集金残 <span data-kpi="unpaid_all" class="font-bold font-mono text-slate-700">{{ $summary->unpaidAllCount }}</span>件
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <div class="flex items-center justify-between text-[11px] font-bold text-slate-500">
                    <span>当日追加販売（ゴミ袋等）</span>
                    <span class="text-sm">🛍️</span>
                </div>
                <div data-kpi="item_sales_amount" class="mt-1 font-mono text-2xl font-bold text-orange-700">
                    ¥{{ number_format($summary->itemSalesTodayAmount) }}
                </div>
                <div class="mt-1 text-[10px] text-slate-500 truncate" title="{{ $consumableHint }}">
                    {{ $consumableHint ?: '当日販売品未登録' }}
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <div class="flex items-center justify-between text-[11px] font-bold text-slate-500">
                    <span>本日 現金合計（レジ突合額）</span>
                    <span class="text-sm">🧾</span>
                </div>
                <div data-kpi="total_cash_amount" class="mt-1 font-mono text-2xl font-bold text-emerald-700">
                    ¥{{ number_format($summary->totalCashTodayAmount) }}
                </div>
                <div class="mt-1 text-[10px] text-slate-500">本体集金 ＋ 当日追加販売</div>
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
                            'expected' => '未転記',
                            'checked_in' => '出席',
                            'unpaid' => '要集金',
                            'absent' => '当日欠席',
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

        <!-- 6. 単一トランザクション一括転記フォーム -->
        <form id="gozaBulkCheckinForm" method="POST" action="{{ route('timetables.goza.checkin.bulk-update', $timetable) }}" class="space-y-4">
            @csrf

            <!-- 共通アクションバー -->
            <div class="bg-white border border-slate-200 rounded-xl px-4 py-2.5 shadow-xs flex flex-wrap items-center justify-between gap-2 text-xs">
                <div class="flex flex-wrap items-center gap-2">
                    @if($canManage)
                        <button type="button" id="btnBulkFillAttended"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 font-bold transition cursor-pointer">
                            <span>⚡</span>
                            <span>未転記を全員「出席・満額集金済」に一括セット</span>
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

            <!-- 上段: 受付・本体集金 一括転記テーブル -->
            <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
                <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between text-xs">
                    <h2 class="font-bold text-slate-800">① 受付・本体集金 一括転記（全{{ count($rows) }}店舗）</h2>
                    <span class="text-[11px] text-slate-500">屋号をクリックすると申込詳細・料金内訳・注意事項を閲覧できます</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="bg-slate-50/80 border-b border-slate-200 text-slate-600 font-semibold">
                                <th class="py-2.5 px-3 whitespace-nowrap">コマ / 申込番号</th>
                                <th class="py-2.5 px-3">屋号・出店者</th>
                                <th class="py-2.5 px-3 text-right whitespace-nowrap">契約額 / 本日要集金額</th>
                                <th class="py-2.5 px-3 whitespace-nowrap">当日出欠</th>
                                <th class="py-2.5 px-3 whitespace-nowrap">集金（2日分込み）</th>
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
                                        'vendor_name' => $vendor?->name ?? '(名称未設定)',
                                        'vendor_kana' => $vendor?->name_kana ?? '',
                                        'member_type_label' => $app->member_type_enum->shortLabel(),
                                        'items_summary' => $app->items_summary ?? '',
                                        'booth_fee_subtotal' => (int) $app->booth_fee_subtotal,
                                        'rental_fee_subtotal' => (int) $app->rental_fee_subtotal,
                                        'fee_adjustment' => (int) $app->fee_adjustment,
                                        'adjustment_reason' => (string) ($app->adjustment_reason ?? ''),
                                        'total_fee' => (int) $app->total_fee,
                                        'due_amount_today' => $row->dueAmountToday,
                                        'paid_other_day' => $row->paidOtherDay,
                                        'paid_other_day_label' => $row->paidOtherDayLabel,
                                        'lines' => $row->applicationLines,
                                        'equipments' => $row->rentalEquipments,
                                        'other_days' => $row->otherDayStatuses,
                                        'today_sales' => array_map(static fn ($s): array => [
                                            'item_name' => $s->itemName,
                                            'unit_label' => $s->unitLabel,
                                            'quantity' => $s->quantity,
                                            'subtotal_amount' => $s->subtotalAmount,
                                            'notes' => $s->notes,
                                        ], $row->todayItemSales),
                                        'contact_person' => $canViewSensitive ? ($vendor?->contact_person ?? '') : '非公開',
                                        'contact' => $canViewSensitive ? ($vendor?->contact ?? '') : '非公開',
                                        'is_watchlisted' => (bool) ($vendor?->is_watchlisted ?? false),
                                        'vendor_notes' => (string) ($vendor?->notes ?? ''),
                                        'consultation_memo' => (string) ($app->consultation_memo ?? ''),
                                    ], JSON_UNESCAPED_UNICODE);
                                @endphp
                                <tr data-checkin-row
                                    data-search="{{ $searchHaystack }}"
                                    data-attendance="{{ $row->attendanceStatus }}"
                                    data-paid-other-day="{{ $row->paidOtherDay ? '1' : '0' }}"
                                    data-paid-anywhere="{{ $row->paidAnywhere ? '1' : '0' }}"
                                    data-due-amount="{{ $row->dueAmountToday }}"
                                    class="hover:bg-slate-50/70 transition">
                                    <td class="py-2.5 px-3 whitespace-nowrap">
                                        <input type="hidden" name="records[{{ $index }}][goza_application_id]" value="{{ $app->id }}">
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded bg-slate-100 border border-slate-200 font-mono font-bold text-slate-800 text-[11px]">
                                            {{ implode(', ', $row->boothCodes) ?: '未配置' }}
                                        </span>
                                        <div class="font-mono text-[10px] text-slate-500 mt-0.5">{{ $app->application_code }}</div>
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
                                            @if($row->itemSalesTodayAmount > 0)
                                                <span class="px-1.5 py-0.2 rounded bg-orange-50 text-orange-800 border border-orange-200 text-[10px] font-mono font-bold">
                                                    追加販売 ¥{{ number_format($row->itemSalesTodayAmount) }}
                                                </span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="py-2.5 px-3 text-right font-mono whitespace-nowrap">
                                        <div class="text-[10px] text-slate-500">契約 ¥{{ number_format($app->total_fee) }}</div>
                                        @if($row->paidOtherDay)
                                            <div class="font-bold text-emerald-700">¥0</div>
                                        @else
                                            <div class="font-bold text-slate-900">要 ¥{{ number_format($row->dueAmountToday) }}</div>
                                        @endif
                                    </td>
                                    <td class="py-2.5 px-3 whitespace-nowrap">
                                        <select name="records[{{ $index }}][attendance_status]"
                                            data-role="attendance"
                                            @disabled(! $canManage)
                                            class="bg-white border border-slate-300 rounded-lg px-2 py-1 text-xs font-bold text-slate-800 disabled:bg-slate-100">
                                            @foreach($attendanceStatuses as $st)
                                                <option value="{{ $st->value }}" @selected($row->attendanceStatus === $st->value)>
                                                    {{ $st->label() }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td class="py-2.5 px-3 whitespace-nowrap">
                                        @if($row->paidOtherDay)
                                            <input type="hidden" name="records[{{ $index }}][payment_completed]" value="0">
                                            <input type="hidden" name="records[{{ $index }}][collected_amount]" value="0">
                                            <span class="inline-flex items-center px-2 py-1 rounded-lg bg-emerald-50 text-emerald-800 border border-emerald-200 text-[11px] font-bold">
                                                ✓ {{ $row->paidOtherDayLabel }}で集金済
                                            </span>
                                        @else
                                            <div class="flex items-center gap-1.5">
                                                <label class="inline-flex items-center gap-1 cursor-pointer select-none">
                                                    <input type="checkbox"
                                                        name="records[{{ $index }}][payment_completed]"
                                                        value="1"
                                                        data-role="payment-completed"
                                                        @checked($row->paidToday)
                                                        @disabled(! $canManage)
                                                        class="rounded border-slate-300 text-indigo-600">
                                                    <span class="text-[11px] font-bold text-slate-700">済</span>
                                                </label>
                                                <input type="number"
                                                    name="records[{{ $index }}][collected_amount]"
                                                    value="{{ $row->collectedAmountToday }}"
                                                    min="0"
                                                    max="1000000"
                                                    data-role="collected-amount"
                                                    aria-label="当日集金額"
                                                    @disabled(! $canManage)
                                                    class="w-24 px-2 py-1 bg-white border border-slate-300 rounded-lg text-xs font-mono text-right text-slate-900 disabled:bg-slate-100">
                                            </div>
                                        @endif
                                    </td>
                                    <td class="py-2.5 px-3 min-w-[160px]">
                                        <input type="text"
                                            name="records[{{ $index }}][notes]"
                                            value="{{ $row->checkin?->notes ?? '' }}"
                                            maxlength="1000"
                                            placeholder="過不足理由・特記・破損等"
                                            @disabled(! $canManage)
                                            class="w-full px-2 py-1 bg-white border border-slate-300 rounded-lg text-xs text-slate-900 disabled:bg-slate-100">
                                    </td>
                                    <td class="py-2.5 px-3 text-center whitespace-nowrap">
                                        <a href="{{ route('timetables.goza.incidents.index', ['timetable' => $timetable, 'goza_application_id' => $app->id]) }}"
                                            title="この出店者のインシデントを記録"
                                            class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-slate-50 hover:bg-red-50 border border-slate-200 hover:border-red-300 transition">
                                            🚨
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="py-8 text-center text-slate-400">本日の確定申込データがありません。</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- 下段: 当日追加販売（追加ゴミ袋等）事後転記カード（発生分だけ登録） -->
            <section class="bg-white border border-orange-200 rounded-xl shadow-xs overflow-hidden">
                <div class="px-4 py-3 bg-orange-50/70 border-b border-orange-200 flex flex-wrap items-center justify-between gap-2 text-xs">
                    <div>
                        <h2 class="font-bold text-orange-950 flex items-center gap-1.5">
                            <span>🛍️</span>
                            <span>② 当日追加販売（追加ゴミ袋等）事後転記（発生分だけ登録）</span>
                        </h2>
                        <p class="text-[11px] text-orange-900/80 mt-0.5">
                            別紙④の記載内容から実際に購入があった分だけ行を追加してください。店名控え忘れ等は「店舗未指定（日計まとめ）」で計上できます。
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
                                        <td class="py-2 px-2 min-w-[200px]">
                                            <input type="hidden" name="item_sales[{{ $sIdx }}][id]" value="{{ $sale->id }}">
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
                        本日の追加販売記録はありません。発生分がある場合は「＋ 販売行を追加」から登録してください。
                    </div>
                </div>
            </section>
        </form>
    </div>

    <!-- 当日追加販売 行追加テンプレート -->
    <template id="gozaItemSaleRowTemplate">
        <tr data-item-sale-row class="hover:bg-orange-50/30">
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

    <!-- 閲覧専用 受付詳細モーダル（閉じるボタンのみ） -->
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
                            <div class="flex justify-between text-indigo-700 font-bold"><span>本日要集金額</span><span id="detailDueToday" class="font-mono"></span></div>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 space-y-1">
                            <div class="font-bold text-slate-700">連絡先・基本情報</div>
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

                    <div class="p-3 rounded-xl bg-white border border-slate-200 space-y-1">
                        <div class="font-bold text-slate-700">他日程の出欠・集金状況</div>
                        <ul id="detailOtherDaysList" class="space-y-0.5 text-slate-700"></ul>
                    </div>

                    <div class="p-3 rounded-xl bg-orange-50/50 border border-orange-200 space-y-1">
                        <div class="font-bold text-orange-900">本日の当日追加販売履歴</div>
                        <ul id="detailTodaySalesList" class="space-y-0.5 text-orange-950"></ul>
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
