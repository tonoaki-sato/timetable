@php
    $equipCount = $rentalItems->count();
    $equipTotalWidthPct = $equipCount > 0 ? 28.0 : 0.0;
    $equipColWidthPct = $equipCount > 0 ? round($equipTotalWidthPct / $equipCount, 2) : 0.0;
    // 固定9列の合計幅（機材列合計28%を差し引き、機材0件時は余白を名称・ブース列へ再配分）
    $extraWidth = $equipCount === 0 ? 28.0 : 0.0;
    $colVendorW = round(14.0 + ($extraWidth * 0.5), 2);
    $colMemberW = 5.0;
    $colBoothW = round(12.0 + ($extraWidth * 0.5), 2);
    $colPhoneW = 9.0;
    $colRepW = 8.0;
    $colUnitsW = 4.5;
    $colBoothFeeW = 6.5;
    $colRentalFeeW = 6.5;
    $colTotalFeeW = 6.5;
    $tableFontPt = $equipCount >= 8 ? 5.9 : 6.5;
    $headerFontPt = $equipCount >= 8 ? 5.5 : 6.1;
@endphp
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>ござ市 出店・機材・料金一覧</title>
    <style>
        @font-face {
            font-family: 'JapaneseFont';
            src: url('{{ $japaneseFontPath }}') format('truetype');
            font-weight: normal;
            font-style: normal;
        }
        @font-face {
            font-family: 'JapaneseFont';
            src: url('{{ $japaneseFontPath }}') format('truetype');
            font-weight: bold;
            font-style: normal;
        }
        @page {
            size: A4 landscape;
            margin: 8mm;
        }
        body, table, thead, tbody, tr, th, td, h1, h2, h3, div, span, strong, b, p {
            font-family: 'JapaneseFont', sans-serif !important;
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            color: #0f172a;
            font-size: {{ $tableFontPt }}pt;
            line-height: 1.25;
        }
        .header-table {
            width: 100%;
            border-bottom: 1.5pt solid #0f172a;
            padding-bottom: 4pt;
            margin-bottom: 5pt;
        }
        .header-table th.col-left {
            width: 72%;
            text-align: left;
            vertical-align: top;
        }
        .header-table th.col-right {
            width: 28%;
            text-align: right;
            font-weight: normal;
            font-size: 6.8pt;
            color: #334155;
            vertical-align: top;
        }
        .title {
            font-size: 11pt;
            font-weight: bold;
            color: #0f172a;
        }
        .subtitle {
            font-size: 7.2pt;
            color: #475569;
            margin-top: 1.5pt;
        }
        .filter-bar {
            background-color: #f8fafc;
            border: 0.6pt solid #cbd5e1;
            padding: 3pt 5pt;
            margin-bottom: 5pt;
            font-size: 6.8pt;
            color: #334155;
        }
        .roster-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }
        .roster-table thead {
            display: table-header-group;
        }
        .roster-table tr {
            page-break-inside: avoid;
        }
        .roster-table th,
        .roster-table td {
            border: 0.6pt solid #94a3b8;
            padding: 2.5pt 2.8pt;
            vertical-align: middle;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        .roster-table th {
            background-color: #e2e8f0;
            font-weight: bold;
            font-size: {{ $headerFontPt }}pt;
            color: #0f172a;
            text-align: left;
        }
        .roster-table th.col-vendor { width: {{ $colVendorW }}%; }
        .roster-table th.col-member { width: {{ $colMemberW }}%; text-align: center; }
        .roster-table th.col-booth { width: {{ $colBoothW }}%; }
        .roster-table th.col-phone { width: {{ $colPhoneW }}%; }
        .roster-table th.col-rep { width: {{ $colRepW }}%; }
        .roster-table th.col-units { width: {{ $colUnitsW }}%; text-align: right; }
        .roster-table th.col-equip {
            width: {{ $equipColWidthPct }}%;
            text-align: right;
            background-color: #fef3c7;
            color: #78350f;
        }
        .roster-table th.col-booth-fee { width: {{ $colBoothFeeW }}%; text-align: right; }
        .roster-table th.col-rental-fee { width: {{ $colRentalFeeW }}%; text-align: right; }
        .roster-table th.col-total-fee {
            width: {{ $colTotalFeeW }}%;
            text-align: right;
            background-color: #d1fae5;
            color: #064e3b;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .muted { color: #94a3b8; }
        .sub-note {
            font-size: 5.2pt;
            color: #475569;
            margin-top: 0.5pt;
        }
        .total-row td {
            background-color: #f1f5f9;
            border-top: 1.2pt solid #334155;
            font-weight: bold;
            color: #0f172a;
        }
        .total-row td.total-amount-cell {
            background-color: #ecfdf5;
            color: #065f46;
        }
        .footer-note {
            margin-top: 5pt;
            font-size: 6.4pt;
            color: #475569;
        }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <th class="col-left">
                <div class="title">ござ市 出店・機材・料金一覧</div>
                <div class="subtitle">
                    対象回次: {{ $activeEdition?->name ?? '全回次' }} ／
                    件数: {{ number_format($summary->totalCount) }}件 ／
                    合計区画数: {{ number_format($summary->totalBoothUnits, 1) }}区画 ／
                    出店料小計: ¥{{ number_format($summary->boothFeeSubtotalSum) }} ／
                    レンタル料小計: ¥{{ number_format($summary->rentalFeeSubtotalSum) }} ／
                    合計金額: ¥{{ number_format($summary->totalFeeSum) }}
                </div>
            </th>
            <th class="col-right">
                <div>出力日時: {{ $generatedAt }}</div>
                <div>※ 出店料・機材貸出料は2日間込み</div>
            </th>
        </tr>
    </table>

    <div class="filter-bar">
        <strong>適用中の絞り込み条件:</strong>
        {{ $filterLabels !== [] ? implode(' ／ ', $filterLabels) : '絞り込みなし' }}
    </div>

    <table class="roster-table">
        <thead>
            <tr>
                <th class="col-vendor">出店者名</th>
                <th class="col-member">区分</th>
                <th class="col-booth">ブース名</th>
                <th class="col-phone">出展者電話番号</th>
                <th class="col-rep">代表者</th>
                <th class="col-units">区画数</th>
                @foreach($rentalItems as $rentalItem)
                    <th class="col-equip">
                        <div>{{ $rentalItem->name }}</div>
                        <div class="sub-note">({{ $rentalItem->unit_label }})</div>
                    </th>
                @endforeach
                <th class="col-booth-fee">出店料小計</th>
                <th class="col-rental-fee">レンタル小計</th>
                <th class="col-total-fee">合計金額</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $row)
                <tr>
                    <td><strong>{{ $row->vendorName }}</strong></td>
                    <td class="text-center">{{ $row->memberType->shortLabel() }}</td>
                    <td>{{ $row->boothName }}</td>
                    <td>{{ $includeSensitive ? $row->phone : '非公開' }}</td>
                    <td>{{ $includeSensitive ? $row->representative : '非公開' }}</td>
                    <td class="text-right">{{ number_format($row->totalBoothUnits, 1) }}</td>
                    @foreach($rentalItems as $rentalItem)
                        @php
                            $reqQty = $row->equipmentRequestedQty((int) $rentalItem->id);
                            $bundledQty = $row->equipmentBundledQty((int) $rentalItem->id);
                        @endphp
                        <td class="text-right">
                            @if($reqQty > 0)
                                <div>{{ number_format($reqQty) }}</div>
                                @if($bundledQty > 0)
                                    <div class="sub-note">内セット{{ number_format($bundledQty) }}</div>
                                @endif
                            @else
                                <span class="muted">0</span>
                            @endif
                        </td>
                    @endforeach
                    <td class="text-right">¥{{ number_format($row->boothFeeSubtotal) }}</td>
                    <td class="text-right">¥{{ number_format($row->rentalFeeSubtotal) }}</td>
                    <td class="text-right">
                        <div><strong>¥{{ number_format($row->totalFee) }}</strong></div>
                        @if($row->feeAdjustment !== 0)
                            <div class="sub-note">調整 {{ $row->feeAdjustment > 0 ? '+' : '' }}¥{{ number_format($row->feeAdjustment) }}</div>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ 9 + $equipCount }}" class="text-center muted">該当する出店データがありません。</td>
                </tr>
            @endforelse

            @if($rows !== [])
                <tr class="total-row">
                    <td colspan="5">合計（{{ number_format($summary->totalCount) }} 件）</td>
                    <td class="text-right">{{ number_format($summary->totalBoothUnits, 1) }}</td>
                    @foreach($rentalItems as $rentalItem)
                        @php
                            $itemTotalQty = $summary->equipmentRequestedTotal((int) $rentalItem->id);
                            $itemBundledTotal = $summary->equipmentBundledTotal((int) $rentalItem->id);
                            $itemPhysicalTotal = $summary->equipmentPhysicalTotal((int) $rentalItem->id);
                        @endphp
                        <td class="text-right">
                            <div>{{ number_format($itemTotalQty) }}</div>
                            @if((int) $rentalItem->unit_pack_size > 1 && $itemPhysicalTotal > 0)
                                <div class="sub-note">実数{{ number_format($itemPhysicalTotal) }}</div>
                            @elseif($itemBundledTotal > 0)
                                <div class="sub-note">内セット{{ number_format($itemBundledTotal) }}</div>
                            @endif
                        </td>
                    @endforeach
                    <td class="text-right">¥{{ number_format($summary->boothFeeSubtotalSum) }}</td>
                    <td class="text-right">¥{{ number_format($summary->rentalFeeSubtotalSum) }}</td>
                    <td class="text-right total-amount-cell">
                        <div>¥{{ number_format($summary->totalFeeSum) }}</div>
                        @if($summary->feeAdjustmentSum !== 0)
                            <div class="sub-note">調整 {{ $summary->feeAdjustmentSum > 0 ? '+' : '' }}¥{{ number_format($summary->feeAdjustmentSum) }}</div>
                        @endif
                    </td>
                </tr>
            @endif
        </tbody>
    </table>

    @if(! $includeSensitive)
        <div class="footer-note">※ 閲覧権限に基づき、出展者電話番号および代表者は「非公開」として出力しています。</div>
    @endif
</body>
</html>
