<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>レンタル資機材 数量・レンタル料内訳書</title>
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
            size: A4 portrait;
            margin: 12mm;
        }
        body, table, th, td, h1, h2, h3, div, span, strong, b, p, ul, li {
            font-family: 'JapaneseFont', sans-serif !important;
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            color: #0f172a;
            font-size: 9pt;
            line-height: 1.4;
        }
        .header-table {
            width: 100%;
            border-bottom: 1.5pt solid #0f172a;
            padding-bottom: 5pt;
            margin-bottom: 10pt;
        }
        .header-title {
            font-size: 13pt;
            font-weight: bold;
            color: #0f172a;
        }
        .header-subtitle {
            font-size: 8pt;
            color: #475569;
            margin-top: 2pt;
        }
        .header-meta {
            text-align: right;
            font-size: 8pt;
            color: #334155;
        }
        .info-box {
            background-color: #f8fafc;
            border: 0.75pt solid #cbd5e1;
            padding: 6pt 8pt;
            margin-bottom: 10pt;
            font-size: 8.5pt;
        }
        .section-title {
            font-size: 9.5pt;
            font-weight: bold;
            color: #0f172a;
            margin-bottom: 4pt;
            margin-top: 6pt;
        }
        .rental-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10pt;
        }
        .rental-table th,
        .rental-table td {
            border: 0.75pt solid #94a3b8;
            padding: 4.5pt 6pt;
            vertical-align: middle;
        }
        .rental-table th {
            background-color: #e2e8f0;
            font-size: 8pt;
            font-weight: bold;
            text-align: left;
            color: #0f172a;
        }
        .rental-table th.col-name { width: 26%; }
        .rental-table th.col-spec { width: 14%; }
        .rental-table th.col-qty-detail { width: 16%; text-align: right; }
        .rental-table th.col-qty-total { width: 10%; text-align: right; }
        .rental-table th.col-price { width: 11%; text-align: right; }
        .rental-table th.col-subtotal { width: 12%; text-align: right; }
        .rental-table th.col-notes { width: 11%; }

        .expense-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10pt;
        }
        .expense-table th,
        .expense-table td {
            border: 0.75pt solid #94a3b8;
            padding: 4.5pt 6pt;
            vertical-align: middle;
        }
        .expense-table th {
            background-color: #f1f5f9;
            font-size: 8pt;
            font-weight: bold;
            text-align: left;
            color: #0f172a;
        }
        .expense-table th.col-exp-type { width: 14%; }
        .expense-table th.col-exp-name { width: 32%; }
        .expense-table th.col-exp-qty { width: 12%; text-align: right; }
        .expense-table th.col-exp-price { width: 14%; text-align: right; }
        .expense-table th.col-exp-amount { width: 14%; text-align: right; }
        .expense-table th.col-exp-notes { width: 14%; }

        .summary-table {
            width: 52%;
            margin-left: 48%;
            border-collapse: collapse;
            margin-bottom: 10pt;
        }
        .summary-table th,
        .summary-table td {
            border: 0.75pt solid #94a3b8;
            padding: 4.5pt 7pt;
        }
        .summary-table th {
            background-color: #f1f5f9;
            text-align: left;
            font-size: 8.5pt;
            width: 58%;
        }
        .summary-table td {
            text-align: right;
            font-weight: bold;
            font-size: 9pt;
            width: 42%;
        }
        .summary-table tr.grand-total th,
        .summary-table tr.grand-total td {
            background-color: #e0e7ff;
            font-size: 10pt;
            color: #1e3a8a;
        }
        .text-right { text-align: right; }
        .text-danger { color: #be123c; }
        .note-box {
            border: 0.75pt solid #cbd5e1;
            background-color: #f8fafc;
            padding: 6pt 8pt;
            font-size: 8pt;
            color: #334155;
        }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <td>
                <div class="header-title">レンタル資機材 数量・レンタル料内訳書</div>
                <div class="header-subtitle">対象回次: {{ $edition->name }}（{{ $edition->year }}年・第{{ $edition->edition_number }}回）</div>
            </td>
            <td class="header-meta">
                <div><strong>手配先:</strong> {{ $vendorName }} 御中</div>
                <div><strong>ステータス:</strong> {{ $statusLabel }} ／ 出力日時: {{ $generatedAt }}</div>
            </td>
        </tr>
    </table>

    <div class="info-box">
        <strong>手配品目数:</strong> {{ $totals->orderedEquipmentItemCount }}品目 ／
        <strong>資機材合計点数:</strong> {{ number_format($totals->totalEquipmentQuantity) }}点 ／
        <strong>適用消費税率:</strong> {{ number_format($totals->taxRate, 1) }}%（税抜積算・円未満切り捨て）
    </div>

    <div class="section-title">1. レンタル資機材明細</div>
    <table class="rental-table">
        <thead>
            <tr>
                <th class="col-name">品目名</th>
                <th class="col-spec">規格・寸法</th>
                <th class="col-qty-detail">内訳(運営/ござ市)</th>
                <th class="col-qty-total">合計数量</th>
                <th class="col-price">単価(税抜)</th>
                <th class="col-subtotal">金額(税抜)</th>
                <th class="col-notes">備考</th>
            </tr>
        </thead>
        <tbody>
            @forelse($equipmentLines as $line)
                <tr>
                    <td><strong>{{ $line->name }}</strong></td>
                    <td>{{ $line->equipment?->specification ?: '—' }}</td>
                    <td class="text-right">{{ $line->quantity }} / {{ $line->goza_quantity }}</td>
                    <td class="text-right"><strong>{{ number_format($line->total_quantity) }} {{ $line->unit }}</strong></td>
                    <td class="text-right">¥{{ number_format($line->unit_price) }}</td>
                    <td class="text-right"><strong>¥{{ number_format($line->subtotal) }}</strong></td>
                    <td>{{ $line->notes ?: '' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7">数量が設定されているレンタル資機材はありません。</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @if($expenseLines->isNotEmpty())
        <div class="section-title">2. 諸経費・運搬設営費・値引き調整</div>
        <table class="expense-table">
            <thead>
                <tr>
                    <th class="col-exp-type">区分</th>
                    <th class="col-exp-name">項目名</th>
                    <th class="col-exp-qty">数量</th>
                    <th class="col-exp-price">単価(税抜)</th>
                    <th class="col-exp-amount">金額(税抜)</th>
                    <th class="col-exp-notes">備考</th>
                </tr>
            </thead>
            <tbody>
                @foreach($expenseLines as $exp)
                    <tr>
                        <td>{{ $exp->line_type_enum->label() }}</td>
                        <td><strong>{{ $exp->name }}</strong></td>
                        <td class="text-right">{{ number_format($exp->quantity) }} {{ $exp->unit }}</td>
                        <td class="text-right {{ $exp->unit_price < 0 ? 'text-danger' : '' }}">
                            {{ $exp->unit_price < 0 ? '-¥' . number_format(abs($exp->unit_price)) : '¥' . number_format($exp->unit_price) }}
                        </td>
                        <td class="text-right {{ $exp->subtotal < 0 ? 'text-danger' : '' }}">
                            <strong>{{ $exp->subtotal < 0 ? '-¥' . number_format(abs($exp->subtotal)) : '¥' . number_format($exp->subtotal) }}</strong>
                        </td>
                        <td>{{ $exp->notes ?: '' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <table class="summary-table">
        <tr>
            <th>資機材 税抜小計</th>
            <td>¥{{ number_format($totals->equipmentSubtotal) }}</td>
        </tr>
        <tr>
            <th>諸経費・値引き 税抜小計</th>
            <td>{{ $totals->expenseSubtotal < 0 ? '-¥' . number_format(abs($totals->expenseSubtotal)) : '¥' . number_format($totals->expenseSubtotal) }}</td>
        </tr>
        <tr>
            <th>税抜合計</th>
            <td>¥{{ number_format($totals->subtotalExclTax) }}</td>
        </tr>
        <tr>
            <th>消費税 ({{ number_format($totals->taxRate, 1) }}%)</th>
            <td>¥{{ number_format($totals->taxAmount) }}</td>
        </tr>
        <tr class="grand-total">
            <th>税込合計</th>
            <td>¥{{ number_format($totals->totalInclTax) }}</td>
        </tr>
    </table>

    @if($order?->notes)
        <div class="note-box">
            <strong>条件・備考メモ:</strong> {{ $order->notes }}
        </div>
    @endif
</body>
</html>
