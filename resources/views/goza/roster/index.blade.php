@php
    $baseEditionQuery = array_filter(['festival_edition_id' => $filter->festivalEditionId]);
    $pdfExportQuery = $filter->toQueryArray();
    $equipColCount = $rentalItems->count();
@endphp
<x-layouts.app title="ござ市 出店・機材・料金一覧">
    <div class="max-w-full mx-auto px-4 sm:px-6 lg:px-8 py-3.5 space-y-3.5">

        <!-- 1. ページヘッダー -->
        <x-page-header
            title="ござ市 出店・機材・料金一覧"
            icon="📋"
            description="出店者別の区分・ブース名・連絡先・区画数・貸出機材数量および出店料・レンタル料・合計金額を一覧確認・PDF出力します。">
            <x-slot:breadcrumbs>
                <span class="text-slate-500">🎪 ござ市</span>
                <span class="text-slate-300">/</span>
                <span class="text-slate-700 font-bold truncate">📋 出店・機材・料金一覧</span>
            </x-slot:breadcrumbs>

            @if($activeEdition)
                <x-slot:badges>
                    <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-orange-50 text-orange-800 border border-orange-200 whitespace-nowrap">
                        🗓️ {{ $activeEdition->name }}
                    </span>
                </x-slot:badges>
            @endif

            <x-slot:actions>
                <x-ui.button variant="header-action" :href="route('goza.roster.export-pdf', $pdfExportQuery)" target="_blank">
                    <span>🖨️</span>
                    <span>一覧PDF出力</span>
                </x-ui.button>
                <x-ui.button variant="header-action" :href="route('goza.applications.index', $baseEditionQuery)">
                    <span>📝</span>
                    <span>申込・審査へ</span>
                </x-ui.button>
            </x-slot:actions>
        </x-page-header>

        <!-- 2. KPI サマリーカード -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <div class="flex items-center justify-between text-xs font-medium text-slate-500">
                    <span>表示件数 / 合計区画数</span>
                    <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-slate-100 text-sm">🏪</span>
                </div>
                <div class="mt-1 flex items-baseline gap-2">
                    <span class="text-2xl font-mono font-bold text-slate-900">{{ number_format($summary->totalCount) }}</span>
                    <span class="text-xs font-bold text-slate-500">件</span>
                </div>
                <div class="mt-1 text-[11px] text-slate-500 font-mono">
                    合計 {{ number_format($summary->totalBoothUnits, 1) }} 区画
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <div class="flex items-center justify-between text-xs font-medium text-slate-500">
                    <span>出店料小計 合計</span>
                    <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-indigo-50 text-sm">🏷️</span>
                </div>
                <div class="mt-1 font-mono text-2xl font-bold text-indigo-700">
                    ¥{{ number_format($summary->boothFeeSubtotalSum) }}
                </div>
                <div class="mt-1 text-[11px] text-slate-500">2日間込み単価ベース</div>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <div class="flex items-center justify-between text-xs font-medium text-slate-500">
                    <span>レンタル機材小計 合計</span>
                    <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-amber-50 text-sm">🧰</span>
                </div>
                <div class="mt-1 font-mono text-2xl font-bold text-amber-700">
                    ¥{{ number_format($summary->rentalFeeSubtotalSum) }}
                </div>
                <div class="mt-1 text-[11px] text-slate-500">貸出機材 {{ $equipColCount }} 品目</div>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <div class="flex items-center justify-between text-xs font-medium text-slate-500">
                    <span>合計金額 総合計</span>
                    <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-emerald-50 text-sm">💴</span>
                </div>
                <div class="mt-1 font-mono text-2xl font-bold text-emerald-700">
                    ¥{{ number_format($summary->totalFeeSum) }}
                </div>
                <div class="mt-1 text-[11px] text-slate-500 font-mono">
                    @if($summary->feeAdjustmentSum !== 0)
                        特例調整合計 {{ $summary->feeAdjustmentSum > 0 ? '+' : '' }}¥{{ number_format($summary->feeAdjustmentSum) }}
                    @else
                        特例調整なし
                    @endif
                </div>
            </div>
        </div>

        <!-- 3. 絞り込み・検索バー -->
        <div class="bg-slate-50 border border-slate-200 rounded-xl p-3 shadow-2xs">
            <form method="GET" action="{{ route('goza.roster.index') }}" class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-wrap items-center gap-2">
                    @if($filter->festivalEditionId !== null)
                        <input type="hidden" name="festival_edition_id" value="{{ $filter->festivalEditionId }}">
                    @endif

                    <select name="status" aria-label="審査状況" class="px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs text-slate-700">
                        <option value="approved" {{ $filter->status === 'approved' ? 'selected' : '' }}>審査状況: 出店決定（標準）</option>
                        <option value="{{ \App\DTOs\Goza\GozaRosterFilterDTO::STATUS_ALL }}" {{ $filter->status === \App\DTOs\Goza\GozaRosterFilterDTO::STATUS_ALL ? 'selected' : '' }}>審査状況: すべて</option>
                        @foreach(\App\Enums\Goza\GozaApplicationStatus::cases() as $st)
                            @if($st->value !== 'approved')
                                <option value="{{ $st->value }}" {{ $filter->status === $st->value ? 'selected' : '' }}>審査状況: {{ $st->label() }}</option>
                            @endif
                        @endforeach
                    </select>

                    <select name="member_type" aria-label="区分" class="px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs text-slate-700">
                        <option value="">区分: すべて</option>
                        @foreach(\App\Enums\Goza\GozaMemberType::cases() as $mType)
                            <option value="{{ $mType->value }}" {{ $filter->memberType === $mType->value ? 'selected' : '' }}>区分: {{ $mType->shortLabel() }}</option>
                        @endforeach
                    </select>

                    <input type="text" name="search" value="{{ $filter->search ?? '' }}"
                        placeholder="{{ $canViewSensitive ? '出店者名・ブース名・代表者・電話...' : '出店者名・ブース名・申込番号...' }}"
                        class="px-3 py-1.5 bg-white border border-slate-300 rounded-lg text-xs text-slate-800 w-64">

                    <button type="submit" class="px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-xs font-bold transition cursor-pointer">
                        絞り込み
                    </button>
                    <a href="{{ route('goza.roster.index', $baseEditionQuery) }}" class="px-2.5 py-1.5 bg-white border border-slate-300 hover:bg-slate-100 text-slate-600 rounded-lg text-xs font-medium transition">
                        クリア
                    </a>
                </div>

                <div class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-white border border-slate-200 rounded-lg text-xs font-bold text-slate-700 whitespace-nowrap">
                    <span>表示:</span>
                    <span class="font-mono text-indigo-700">{{ number_format($summary->totalCount) }}</span>
                    <span>件</span>
                </div>
            </form>
        </div>

        <!-- 4. 一覧データテーブル -->
        <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
            @if($rows === [])
                <x-ui.empty-state
                    icon="📋"
                    title="該当する出店データがありません。"
                    description="絞り込み条件（審査状況・区分・キーワード）を変更してお試しください。" />
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-xs border-collapse">
                        <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold">
                            <tr>
                                <x-ui.sortable-th column="vendor_name" label="出店者名" default-sort="application_code"
                                    class="px-3 py-2.5 sticky left-0 z-10 bg-slate-50 border-r border-slate-200 min-w-44" />
                                <x-ui.sortable-th column="member_type" label="区分" default-sort="application_code"
                                    class="px-3 py-2.5" />
                                <x-ui.sortable-th column="booth_name" label="ブース名" default-sort="application_code"
                                    class="px-3 py-2.5 min-w-36" />
                                <th scope="col" class="px-3 py-2.5 whitespace-nowrap">出展者電話番号</th>
                                <th scope="col" class="px-3 py-2.5 whitespace-nowrap">代表者</th>
                                <x-ui.sortable-th column="total_booth_units" label="区画数" align="right" default-sort="application_code"
                                    class="px-3 py-2.5" />

                                @foreach($rentalItems as $rentalItem)
                                    <th scope="col" class="px-2.5 py-2 text-right whitespace-nowrap border-l border-slate-200/70 bg-amber-50/40 text-amber-950">
                                        <div class="leading-tight">{{ $rentalItem->name }}</div>
                                        <div class="text-[10px] font-normal text-amber-800">({{ $rentalItem->unit_label }})</div>
                                    </th>
                                @endforeach

                                <x-ui.sortable-th column="booth_fee_subtotal" label="出店料小計" align="right" default-sort="application_code"
                                    class="px-3 py-2.5 border-l border-slate-200" />
                                <x-ui.sortable-th column="rental_fee_subtotal" label="レンタル機材小計" align="right" default-sort="application_code"
                                    class="px-3 py-2.5" />
                                <x-ui.sortable-th column="total_fee" label="合計金額" align="right" default-sort="application_code"
                                    class="px-3 py-2.5 bg-emerald-50/40 text-emerald-950" />
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100">
                            @foreach($rows as $row)
                                @php
                                    $payloadJson = json_encode($row->detailModalPayload, JSON_UNESCAPED_UNICODE);
                                @endphp
                                <tr class="group hover:bg-slate-50/70 transition">
                                    <td class="px-3 py-2.5 sticky left-0 z-10 bg-white group-hover:bg-slate-50 border-r border-slate-100">
                                        <button type="button"
                                            class="btn-view-goza-roster-detail font-bold text-slate-800 hover:text-indigo-600 hover:underline transition cursor-pointer text-left"
                                            data-application="{{ $payloadJson }}">
                                            {{ $row->vendorName }}
                                        </button>
                                    </td>
                                    <td class="px-3 py-2.5 whitespace-nowrap">
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold border {{ $row->memberType->badgeClasses() }}">
                                            {{ $row->memberType->shortLabel() }}
                                        </span>
                                    </td>
                                    <td class="px-3 py-2.5 text-slate-700">
                                        {{ $row->boothName }}
                                    </td>
                                    <td class="px-3 py-2.5 font-mono text-slate-700 whitespace-nowrap">
                                        @if($canViewSensitive)
                                            {{ $row->phone }}
                                        @else
                                            <span class="text-slate-400">非公開</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2.5 text-slate-700 whitespace-nowrap">
                                        @if($canViewSensitive)
                                            {{ $row->representative }}
                                        @else
                                            <span class="text-slate-400">非公開</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2.5 text-right font-mono text-slate-800 whitespace-nowrap">
                                        {{ number_format($row->totalBoothUnits, 1) }}
                                    </td>

                                    @foreach($rentalItems as $rentalItem)
                                        @php
                                            $reqQty = $row->equipmentRequestedQty((int) $rentalItem->id);
                                            $bundledQty = $row->equipmentBundledQty((int) $rentalItem->id);
                                        @endphp
                                        <td class="px-2.5 py-2.5 text-right font-mono whitespace-nowrap border-l border-slate-100">
                                            @if($reqQty > 0)
                                                <div class="font-bold text-slate-900">{{ number_format($reqQty) }}</div>
                                                @if($bundledQty > 0)
                                                    <div class="text-[10px] font-normal text-emerald-700">内セット{{ number_format($bundledQty) }}</div>
                                                @endif
                                            @else
                                                <span class="text-slate-300">0</span>
                                            @endif
                                        </td>
                                    @endforeach

                                    <td class="px-3 py-2.5 text-right font-mono text-slate-800 whitespace-nowrap border-l border-slate-200">
                                        ¥{{ number_format($row->boothFeeSubtotal) }}
                                    </td>
                                    <td class="px-3 py-2.5 text-right font-mono text-slate-800 whitespace-nowrap">
                                        ¥{{ number_format($row->rentalFeeSubtotal) }}
                                    </td>
                                    <td class="px-3 py-2.5 text-right font-mono whitespace-nowrap bg-emerald-50/20">
                                        <div class="font-bold text-slate-900">¥{{ number_format($row->totalFee) }}</div>
                                        @if($row->feeAdjustment !== 0)
                                            <div class="text-[10px] font-normal text-amber-700">
                                                調整 {{ $row->feeAdjustment > 0 ? '+' : '' }}¥{{ number_format($row->feeAdjustment) }}
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>

                        <tfoot class="bg-slate-100 border-t-2 border-slate-300 font-bold text-slate-900">
                            <tr>
                                <td colspan="5" class="px-3 py-3 text-left sticky left-0 z-10 bg-slate-100 border-r border-slate-200">
                                    合計（{{ number_format($summary->totalCount) }} 件）
                                </td>
                                <td class="px-3 py-3 text-right font-mono whitespace-nowrap">
                                    {{ number_format($summary->totalBoothUnits, 1) }}
                                </td>

                                @foreach($rentalItems as $rentalItem)
                                    @php
                                        $itemTotalQty = $summary->equipmentRequestedTotal((int) $rentalItem->id);
                                        $itemBundledTotal = $summary->equipmentBundledTotal((int) $rentalItem->id);
                                        $itemPhysicalTotal = $summary->equipmentPhysicalTotal((int) $rentalItem->id);
                                    @endphp
                                    <td class="px-2.5 py-2.5 text-right font-mono whitespace-nowrap border-l border-slate-200">
                                        <div>{{ number_format($itemTotalQty) }}</div>
                                        @if((int) $rentalItem->unit_pack_size > 1 && $itemPhysicalTotal > 0)
                                            <div class="text-[10px] font-normal text-slate-600">実数{{ number_format($itemPhysicalTotal) }}</div>
                                        @elseif($itemBundledTotal > 0)
                                            <div class="text-[10px] font-normal text-emerald-700">内セット{{ number_format($itemBundledTotal) }}</div>
                                        @endif
                                    </td>
                                @endforeach

                                <td class="px-3 py-3 text-right font-mono whitespace-nowrap border-l border-slate-200">
                                    ¥{{ number_format($summary->boothFeeSubtotalSum) }}
                                </td>
                                <td class="px-3 py-3 text-right font-mono whitespace-nowrap">
                                    ¥{{ number_format($summary->rentalFeeSubtotalSum) }}
                                </td>
                                <td class="px-3 py-3 text-right font-mono whitespace-nowrap bg-emerald-50/50 text-emerald-900">
                                    <div>¥{{ number_format($summary->totalFeeSum) }}</div>
                                    @if($summary->feeAdjustmentSum !== 0)
                                        <div class="text-[10px] font-normal text-amber-700">
                                            調整 {{ $summary->feeAdjustmentSum > 0 ? '+' : '' }}¥{{ number_format($summary->feeAdjustmentSum) }}
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            @endif
        </div>

        <!-- 5. 閲覧専用詳細モーダル -->
        <x-ui.modal id="modal-goza-roster-detail" title="ござ市 出店詳細" icon="📋" maxWidth="2xl">
            <div class="space-y-4 text-xs">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 bg-slate-50 border border-slate-200 rounded-xl p-3">
                    <div>
                        <div class="text-[10px] font-bold text-slate-500">申込番号</div>
                        <div id="roster-detail-code" class="font-mono font-bold text-slate-900 mt-0.5">—</div>
                    </div>
                    <div>
                        <div class="text-[10px] font-bold text-slate-500">審査状況</div>
                        <div id="roster-detail-status" class="font-bold text-slate-900 mt-0.5">—</div>
                    </div>
                    <div>
                        <div class="text-[10px] font-bold text-slate-500">出店者名</div>
                        <div id="roster-detail-vendor" class="font-bold text-slate-900 mt-0.5">—</div>
                    </div>
                    <div>
                        <div class="text-[10px] font-bold text-slate-500">区分</div>
                        <div id="roster-detail-member-type" class="font-bold text-slate-900 mt-0.5">—</div>
                    </div>
                    <div class="sm:col-span-2">
                        <div class="text-[10px] font-bold text-slate-500">ブース名</div>
                        <div id="roster-detail-booth-name" class="text-slate-800 mt-0.5">—</div>
                    </div>
                    <div>
                        <div class="text-[10px] font-bold text-slate-500">代表者</div>
                        <div id="roster-detail-representative" class="text-slate-800 mt-0.5">—</div>
                    </div>
                    <div>
                        <div class="text-[10px] font-bold text-slate-500">出展者電話番号</div>
                        <div id="roster-detail-phone" class="font-mono text-slate-800 mt-0.5">—</div>
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-2 text-center">
                    <div class="bg-indigo-50/60 border border-indigo-200 rounded-xl p-2.5">
                        <div class="text-[10px] font-bold text-indigo-700">出店料小計</div>
                        <div id="roster-detail-booth-fee" class="font-mono text-sm font-bold text-indigo-900 mt-0.5">¥0</div>
                    </div>
                    <div class="bg-amber-50/60 border border-amber-200 rounded-xl p-2.5">
                        <div class="text-[10px] font-bold text-amber-700">レンタル機材小計</div>
                        <div id="roster-detail-rental-fee" class="font-mono text-sm font-bold text-amber-900 mt-0.5">¥0</div>
                    </div>
                    <div class="bg-emerald-50/60 border border-emerald-200 rounded-xl p-2.5">
                        <div class="text-[10px] font-bold text-emerald-700">合計金額</div>
                        <div id="roster-detail-total-fee" class="font-mono text-sm font-bold text-emerald-900 mt-0.5">¥0</div>
                    </div>
                </div>

                <div>
                    <div class="text-[11px] font-bold text-slate-700 mb-1">区画・貸出機材明細</div>
                    <div id="roster-detail-breakdown" class="bg-white border border-slate-200 rounded-xl p-3 space-y-1 text-slate-700"></div>
                </div>

                <div>
                    <div class="text-[11px] font-bold text-slate-700 mb-1">販売品目</div>
                    <div id="roster-detail-items" class="bg-white border border-slate-200 rounded-xl p-3 whitespace-pre-wrap text-slate-700">—</div>
                </div>

                <div>
                    <div class="text-[11px] font-bold text-slate-700 mb-1">ご相談メモ・特記</div>
                    <div id="roster-detail-memo" class="bg-white border border-slate-200 rounded-xl p-3 whitespace-pre-wrap text-slate-700">—</div>
                </div>
            </div>

            <x-slot:footer>
                <x-ui.button variant="secondary" data-close-target="#modal-goza-roster-detail">閉じる</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>

    </div>

    @vite(['resources/js/goza-roster.js'])
</x-layouts.app>
