<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>レンタル資機材 数量・レンタル料内訳表</title>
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
            margin: 8mm 7mm 8mm 7mm;
        }
        body, table, thead, tbody, tr, th, td, h1, h2, h3, div, span, strong, b, p {
            font-family: 'JapaneseFont', sans-serif !important;
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            color: #0f172a;
            font-size: 6.4pt;
            line-height: 1.2;
        }
        .pdf-page {
            page-break-after: always;
        }
        .pdf-page-last {
            page-break-after: auto;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 3pt;
            border-bottom: 1.2pt solid #0f172a;
        }
        .header-table td {
            vertical-align: bottom;
            padding-bottom: 2pt;
        }
        .header-table td.h-left { width: 65%; }
        .header-table td.h-right { width: 35%; text-align: right; font-size: 6.2pt; color: #334155; }
        .doc-title {
            font-size: 9.5pt;
            font-weight: bold;
            color: #0f172a;
        }
        .doc-subtitle {
            font-size: 6.3pt;
            color: #475569;
            margin-top: 1pt;
        }

        table.matrix-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }
        table.matrix-table th,
        table.matrix-table td {
            border: 0.5pt solid #334155;
            vertical-align: middle;
            overflow: hidden;
            word-wrap: break-word;
            word-break: break-all;
        }
        .density-normal table.matrix-table th,
        .density-normal table.matrix-table td {
            font-size: 6.1pt;
            padding: 2pt 2.5pt;
        }
        .density-compact table.matrix-table th,
        .density-compact table.matrix-table td {
            font-size: 5.6pt;
            padding: 1.4pt 2pt;
        }
        .density-tight table.matrix-table th,
        .density-tight table.matrix-table td {
            font-size: 5.0pt;
            padding: 1pt 1.6pt;
        }

        table.p1-cols-0 th.col-p1-name { width: 34%; }
        table.p1-cols-0 th.col-p1-spec { width: 22%; }
        table.p1-cols-0 th.col-p1-qty { width: 10%; }
        table.p1-cols-0 th.col-p1-unit { width: 8%; }
        table.p1-cols-0 th.col-p1-price { width: 12%; }
        table.p1-cols-0 th.col-p1-amt { width: 14%; }

        table.p1-cols-1 th.col-p1-name,
        table.p1-cols-2 th.col-p1-name,
        table.p1-cols-3 th.col-p1-name,
        table.p1-cols-4 th.col-p1-name { width: 14%; }
        table.p1-cols-1 th.col-p1-spec,
        table.p1-cols-2 th.col-p1-spec,
        table.p1-cols-3 th.col-p1-spec,
        table.p1-cols-4 th.col-p1-spec { width: 7.5%; }
        table.p1-cols-1 th.col-p1-qty,
        table.p1-cols-2 th.col-p1-qty,
        table.p1-cols-3 th.col-p1-qty,
        table.p1-cols-4 th.col-p1-qty { width: 3.5%; }
        table.p1-cols-1 th.col-p1-unit,
        table.p1-cols-2 th.col-p1-unit,
        table.p1-cols-3 th.col-p1-unit,
        table.p1-cols-4 th.col-p1-unit { width: 3.0%; }
        table.p1-cols-1 th.col-p1-price,
        table.p1-cols-2 th.col-p1-price,
        table.p1-cols-3 th.col-p1-price,
        table.p1-cols-4 th.col-p1-price { width: 4.5%; }
        table.p1-cols-1 th.col-p1-amt,
        table.p1-cols-2 th.col-p1-amt,
        table.p1-cols-3 th.col-p1-amt,
        table.p1-cols-4 th.col-p1-amt { width: 5.5%; }

        table.p1-cols-1 th.col-dyn-qty { width: 22%; }
        table.p1-cols-1 th.col-dyn-amt { width: 40%; }
        table.p1-cols-2 th.col-dyn-qty { width: 11%; }
        table.p1-cols-2 th.col-dyn-amt { width: 20%; }
        table.p1-cols-3 th.col-dyn-qty { width: 7.3%; }
        table.p1-cols-3 th.col-dyn-amt { width: 13.3%; }
        table.p1-cols-4 th.col-dyn-qty { width: 5.5%; }
        table.p1-cols-4 th.col-dyn-amt { width: 10.0%; }

        table.pn-cols-1 th.col-pn-name,
        table.pn-cols-2 th.col-pn-name,
        table.pn-cols-3 th.col-pn-name,
        table.pn-cols-4 th.col-pn-name,
        table.pn-cols-5 th.col-pn-name,
        table.pn-cols-6 th.col-pn-name { width: 13%; }
        table.pn-cols-1 th.col-pn-unit,
        table.pn-cols-2 th.col-pn-unit,
        table.pn-cols-3 th.col-pn-unit,
        table.pn-cols-4 th.col-pn-unit,
        table.pn-cols-5 th.col-pn-unit,
        table.pn-cols-6 th.col-pn-unit { width: 3.5%; }
        table.pn-cols-1 th.col-pn-price,
        table.pn-cols-2 th.col-pn-price,
        table.pn-cols-3 th.col-pn-price,
        table.pn-cols-4 th.col-pn-price,
        table.pn-cols-5 th.col-pn-price,
        table.pn-cols-6 th.col-pn-price { width: 5.5%; }

        table.pn-cols-1 th.col-dyn-qty { width: 28%; }
        table.pn-cols-1 th.col-dyn-amt { width: 50%; }
        table.pn-cols-2 th.col-dyn-qty { width: 14%; }
        table.pn-cols-2 th.col-dyn-amt { width: 25%; }
        table.pn-cols-3 th.col-dyn-qty { width: 9.3%; }
        table.pn-cols-3 th.col-dyn-amt { width: 16.7%; }
        table.pn-cols-4 th.col-dyn-qty { width: 7.0%; }
        table.pn-cols-4 th.col-dyn-amt { width: 12.5%; }
        table.pn-cols-5 th.col-dyn-qty { width: 5.6%; }
        table.pn-cols-5 th.col-dyn-amt { width: 10.0%; }
        table.pn-cols-6 th.col-dyn-qty { width: 4.5%; }
        table.pn-cols-6 th.col-dyn-amt { width: 8.5%; }

        .th-base { background-color: #e2e8f0; text-align: center; font-weight: bold; color: #0f172a; }
        .th-group { background-color: #f1f5f9; text-align: center; font-weight: bold; color: #0f172a; }
        .th-leaf { background-color: #fffde7; text-align: center; font-weight: bold; color: #0f172a; }
        .th-sub { text-align: center; font-weight: normal; background-color: #f8fafc; }
        .th-sub-leaf { text-align: center; font-weight: normal; background-color: #fffde7; }
        .td-leaf { background-color: #fffde7; }
        .td-group { background-color: #ffffff; font-weight: bold; }
        .row-subtotal td { background-color: #dff6ff; font-weight: bold; }
        .row-rental-total td { background-color: #ffdfba; font-weight: bold; }
        .row-overhead td { background-color: #fff8e1; }
        .row-total-excl td { background-color: #ffdfba; font-weight: bold; }
        .row-grand-total td {
            background-color: #ffd6dc;
            font-weight: bold;
            border-top: 1.3pt solid #0f172a;
            border-bottom: 1.3pt solid #0f172a;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .text-left { text-align: left; }
        .text-danger { color: #be123c; font-weight: bold; }
        .border-r-bold { border-right: 1.2pt solid #0f172a !important; }
        .footer-note {
            margin-top: 2.5pt;
            font-size: 5.5pt;
            color: #64748b;
            text-align: right;
        }
    </style>
</head>
<body>
@foreach($pages as $page)
    @php
        $colCount = count($page->columns);
        $tableClass = $page->isFirstPage ? 'p1-cols-' . $colCount : 'pn-cols-' . $colCount;
        $isLastPage = $page->pageNumber === $page->totalPages;
        $taxLabelRate = number_format($totals->taxRate, $totals->taxRate == floor($totals->taxRate) ? 0 : 1);
    @endphp
    <div class="{{ $densityClass }} {{ $isLastPage ? 'pdf-page-last' : 'pdf-page' }}">
        <table class="header-table">
            <tr>
                <td class="h-left">
                    <div class="doc-title">{{ $edition->name }} レンタル資機材 数量・レンタル料内訳表</div>
                    <div class="doc-subtitle">表示範囲: {{ $page->groupSummaryLabel }}（税抜積算・消費税 {{ $taxLabelRate }}% 円未満切り捨て）</div>
                </td>
                <td class="h-right">
                    <div><strong>手配先:</strong> {{ $vendorName }} 御中</div>
                    <div>出力: {{ $generatedAt }} ／ <strong>{{ $page->pageNumber }} / {{ $page->totalPages }} ページ</strong></div>
                </td>
            </tr>
        </table>

        <table class="matrix-table {{ $tableClass }}">
            <thead>
                <tr>
                    @if($page->isFirstPage)
                        <th rowspan="3" class="th-base col-p1-name">品　　名</th>
                        <th rowspan="3" class="th-base col-p1-spec">規格・寸法</th>
                        <th rowspan="3" class="th-base col-p1-qty">数量</th>
                        <th rowspan="3" class="th-base col-p1-unit">単位</th>
                        <th rowspan="3" class="th-base col-p1-price">単価</th>
                        <th rowspan="3" class="th-base col-p1-amt border-r-bold">金額</th>
                    @else
                        <th rowspan="3" class="th-base col-pn-name">品　　名</th>
                        <th rowspan="3" class="th-base col-pn-unit">単位</th>
                        <th rowspan="3" class="th-base col-pn-price border-r-bold">単価</th>
                    @endif
                    @foreach($page->columns as $col)
                        <th colspan="2" class="{{ $col->isGroupSummary() ? 'th-group' : 'th-leaf' }}">{{ $col->headerTop !== '' ? $col->headerTop : ' ' }}</th>
                    @endforeach
                </tr>
                <tr>
                    @foreach($page->columns as $col)
                        <th colspan="2" class="{{ $col->isGroupSummary() ? 'th-group' : 'th-leaf' }}">{{ $col->headerBottom }}</th>
                    @endforeach
                </tr>
                <tr>
                    @foreach($page->columns as $col)
                        <th class="{{ $col->isGroupSummary() ? 'th-sub' : 'th-sub-leaf' }} col-dyn-qty">数量</th>
                        <th class="{{ $col->isGroupSummary() ? 'th-sub' : 'th-sub-leaf' }} col-dyn-amt">金額</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse($equipmentRows as $row)
                    <tr>
                        <td class="text-left">{{ $row->name }}</td>
                        @if($page->isFirstPage)
                            <td class="text-left">{{ $row->specification }}</td>
                            <td class="text-right">{{ number_format($row->orderQuantity) }}</td>
                            <td class="text-center">{{ $row->unit }}</td>
                            <td class="text-right">{{ number_format($row->unitPrice) }}</td>
                            <td class="text-right border-r-bold">{{ number_format($row->orderAmount) }}</td>
                        @else
                            <td class="text-center">{{ $row->unit }}</td>
                            <td class="text-right border-r-bold">{{ number_format($row->unitPrice) }}</td>
                        @endif
                        @foreach($page->columns as $col)
                            @php
                                $cell = $row->cellFor($col->key);
                            @endphp
                            <td class="text-right {{ $col->isGroupSummary() ? 'td-group' : 'td-leaf' }}">{{ $cell['quantity'] > 0 ? number_format($cell['quantity']) : '' }}</td>
                            <td class="text-right {{ $col->isGroupSummary() ? 'td-group' : 'td-leaf' }}">{{ number_format($cell['amount']) }}</td>
                        @endforeach
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ ($page->isFirstPage ? 6 : 3) + ($colCount * 2) }}" class="text-center">数量が設定されたレンタル資機材はありません。</td>
                    </tr>
                @endforelse

                <tr class="row-subtotal">
                    @if($page->isFirstPage)
                        <td colspan="5" class="text-left">資機材費　計</td>
                        <td class="text-right border-r-bold">{{ number_format($totals->equipmentSubtotal) }}</td>
                    @else
                        <td colspan="3" class="text-left border-r-bold">資機材費　計</td>
                    @endif
                    @foreach($page->columns as $col)
                        <td></td>
                        <td class="text-right">{{ number_format($col->equipmentSubtotal) }}</td>
                    @endforeach
                </tr>

                @foreach($matrix->laborExpenseLines as $exp)
                    <tr>
                        <td class="text-left">{{ $exp->name }}</td>
                        @if($page->isFirstPage)
                            <td class="text-left">{{ $exp->notes ?: '' }}</td>
                            <td class="text-right">{{ number_format($exp->quantity) }}</td>
                            <td class="text-center">{{ $exp->unit }}</td>
                            <td class="text-right">{{ number_format($exp->unit_price) }}</td>
                            <td class="text-right border-r-bold">{{ number_format($totals->lineSubtotal($exp)) }}</td>
                        @else
                            <td class="text-center">{{ $exp->unit }}</td>
                            <td class="text-right border-r-bold">{{ number_format($exp->unit_price) }}</td>
                        @endif
                        @foreach($page->columns as $col)
                            <td class="{{ $col->isGroupSummary() ? 'td-group' : 'td-leaf' }}"></td>
                            <td class="text-right {{ $col->isGroupSummary() ? 'td-group' : 'td-leaf' }}">0</td>
                        @endforeach
                    </tr>
                @endforeach

                <tr class="row-subtotal">
                    @if($page->isFirstPage)
                        <td colspan="5" class="text-left">労務費等　計</td>
                        <td class="text-right border-r-bold">{{ number_format($totals->laborExpenseSubtotal) }}</td>
                    @else
                        <td colspan="3" class="text-left border-r-bold">労務費等　計</td>
                    @endif
                    @foreach($page->columns as $col)
                        <td></td>
                        <td class="text-right">0</td>
                    @endforeach
                </tr>

                <tr class="row-rental-total">
                    @if($page->isFirstPage)
                        <td colspan="5" class="text-left">レンタル費用計</td>
                        <td class="text-right border-r-bold">{{ number_format($totals->overheadBaseSubtotal) }}</td>
                    @else
                        <td colspan="3" class="text-left border-r-bold">レンタル費用計</td>
                    @endif
                    @foreach($page->columns as $col)
                        <td></td>
                        <td class="text-right">{{ number_format($col->rentalTotal) }}</td>
                    @endforeach
                </tr>

                @foreach($matrix->overheadLines as $ov)
                    @php
                        $ovAmt = $totals->lineSubtotal($ov);
                        $ovRate = $ov->presenter()->formattedRate();
                    @endphp
                    <tr class="row-overhead">
                        <td class="text-left">{{ $ov->name }}</td>
                        @if($page->isFirstPage)
                            <td class="text-left">上記計の{{ $ovRate }}%</td>
                            <td class="text-right">{{ number_format($ov->quantity) }}</td>
                            <td class="text-center">-</td>
                            <td class="text-right">{{ $ovRate }}%</td>
                            <td class="text-right border-r-bold">{{ number_format($ovAmt) }}</td>
                        @else
                            <td class="text-center">-</td>
                            <td class="text-right border-r-bold">{{ $ovRate }}%</td>
                        @endif
                        @foreach($page->columns as $col)
                            <td></td>
                            <td class="text-right">0</td>
                        @endforeach
                    </tr>
                @endforeach

                @foreach($matrix->discountLines as $disc)
                    @php
                        $discAmt = $totals->lineSubtotal($disc);
                    @endphp
                    <tr class="row-overhead">
                        <td class="text-left">{{ $disc->name }}</td>
                        @if($page->isFirstPage)
                            <td class="text-left">{{ $disc->notes ?: '' }}</td>
                            <td class="text-right">{{ number_format($disc->quantity) }}</td>
                            <td class="text-center">-</td>
                            <td class="text-right {{ $disc->unit_price < 0 ? 'text-danger' : '' }}">{{ number_format($disc->unit_price) }}</td>
                            <td class="text-right border-r-bold {{ $discAmt < 0 ? 'text-danger' : '' }}">{{ number_format($discAmt) }}</td>
                        @else
                            <td class="text-center">-</td>
                            <td class="text-right border-r-bold {{ $disc->unit_price < 0 ? 'text-danger' : '' }}">{{ number_format($disc->unit_price) }}</td>
                        @endif
                        @foreach($page->columns as $col)
                            <td></td>
                            <td class="text-right">0</td>
                        @endforeach
                    </tr>
                @endforeach

                <tr class="row-total-excl">
                    @if($page->isFirstPage)
                        <td colspan="5" class="text-left">合計</td>
                        <td class="text-right border-r-bold">{{ number_format($totals->subtotalExclTax) }}</td>
                    @else
                        <td colspan="3" class="text-left border-r-bold">合計</td>
                    @endif
                    @foreach($page->columns as $col)
                        <td></td>
                        <td class="text-right">{{ number_format($col->subtotalExclTax) }}</td>
                    @endforeach
                </tr>

                <tr>
                    @if($page->isFirstPage)
                        <td colspan="5" class="text-left">消費税{{ $taxLabelRate }}%</td>
                        <td class="text-right border-r-bold">{{ number_format($totals->taxAmount) }}</td>
                    @else
                        <td colspan="3" class="text-left border-r-bold">消費税{{ $taxLabelRate }}%</td>
                    @endif
                    @foreach($page->columns as $col)
                        <td></td>
                        <td class="text-right">{{ number_format($col->taxAmount) }}</td>
                    @endforeach
                </tr>

                <tr class="row-grand-total">
                    @if($page->isFirstPage)
                        <td colspan="5" class="text-left">税込合計（請求額）</td>
                        <td class="text-right border-r-bold">{{ number_format($totals->totalInclTax) }}</td>
                    @else
                        <td colspan="3" class="text-left border-r-bold">税込合計（請求額）</td>
                    @endif
                    @foreach($page->columns as $col)
                        <td></td>
                        <td class="text-right">{{ number_format($col->totalInclTax) }}</td>
                    @endforeach
                </tr>
            </tbody>
        </table>

        <div class="footer-note">
            ※ 全体列は発注基準（RentalOrder）、右側の各グループ・ブース／設備列はブース・設備マスターの使用資機材明細基準で算出しています。
        </div>
    </div>
@endforeach
</body>
</html>
