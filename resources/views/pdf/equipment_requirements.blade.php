<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>年次 資機材必要数・在庫一覧表</title>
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
            padding-bottom: 4pt;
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
            font-size: 10pt;
            font-weight: bold;
            color: #0f172a;
            margin-top: 8pt;
            margin-bottom: 4pt;
        }
        .req-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10pt;
        }
        .req-table th,
        .req-table td {
            border: 0.75pt solid #94a3b8;
            padding: 4.5pt 6pt;
            vertical-align: top;
        }
        .req-table th {
            background-color: #e2e8f0;
            font-size: 8pt;
            font-weight: bold;
            text-align: left;
            color: #0f172a;
        }
        .req-table th.col-code { width: 12%; }
        .req-table th.col-name { width: 21%; }
        .req-table th.col-place { width: 16%; }
        .req-table th.col-qty { width: 11%; text-align: right; }
        .req-table th.col-supply { width: 11%; text-align: right; }
        .req-table th.col-breakdown { width: 29%; }
        .mono { font-weight: bold; font-size: 8pt; color: #334155; }
        .qty-cell {
            text-align: right;
            font-size: 9.5pt;
            font-weight: bold;
            color: #1e3a8a;
            white-space: nowrap;
        }
        .supply-cell {
            text-align: right;
            font-size: 9pt;
            font-weight: bold;
            color: #0f172a;
            white-space: nowrap;
        }
        .shortage-text {
            font-size: 7.5pt;
            color: #b91c1c;
        }
        .surplus-text {
            font-size: 7.5pt;
            color: #047857;
        }
        .spec-text {
            font-size: 7.5pt;
            color: #475569;
        }
        .breakdown-line {
            font-size: 8pt;
            color: #334155;
        }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <td>
                <div class="header-title">年次 資機材必要数・在庫一覧表</div>
                <div class="header-subtitle">対象回次: {{ $edition->name }}（{{ $edition->year }}年・第{{ $edition->edition_number }}回）</div>
            </td>
            <td class="header-meta">
                <div>出力日時: {{ $generatedAt }}</div>
                <div>開催日程数: {{ $summary->timetableCount }}日</div>
            </td>
        </tr>
    </table>

    <div class="info-box">
        <strong>必要品目合計:</strong> {{ $summary->totalRequiredItemCount }}品目（計 {{ number_format($summary->totalRequiredQuantity) }}点） ／
        <strong>実行委員会備品:</strong> {{ $summary->committeeItemCount }}品目（計 {{ number_format($summary->committeeTotalQuantity) }}点） ／
        <strong>レンタル機材:</strong> {{ $summary->rentalItemCount }}品目（計 {{ number_format($summary->rentalTotalQuantity) }}点）
    </div>

    <div class="section-title">1. 実行委員会備品</div>
    <table class="req-table">
        <thead>
            <tr>
                <th class="col-code">資材コード</th>
                <th class="col-name">品名 / 規格</th>
                <th class="col-place">保管場所</th>
                <th class="col-qty">必要数量</th>
                <th class="col-supply">在庫 / 過不足</th>
                <th class="col-breakdown">算出内訳 / 年次メモ</th>
            </tr>
        </thead>
        <tbody>
            @forelse($committeeItems as $item)
                <tr>
                    <td class="mono">{{ $item->code ?: '—' }}</td>
                    <td>
                        <strong>{{ $item->name }}</strong>
                        @if($item->specification)
                            <div class="spec-text">{{ $item->specification }}</div>
                        @endif
                    </td>
                    <td>{{ $item->storageLocationName }}</td>
                    <td class="qty-cell">{{ number_format($item->totalRequiredQuantity) }} {{ $item->unit }}</td>
                    <td class="supply-cell">
                        {{ $item->stockQuantity !== null ? number_format($item->stockQuantity).' '.$item->unit : '—' }}
                        @if($item->shortageOrSurplus !== null)
                            <div class="{{ $item->shortageOrSurplus < 0 ? 'shortage-text' : 'surplus-text' }}">
                                ({{ $item->shortageOrSurplus > 0 ? '+'.$item->shortageOrSurplus : $item->shortageOrSurplus }})
                            </div>
                        @endif
                    </td>
                    <td>
                        @foreach($item->breakdowns as $b)
                            <div class="breakdown-line">・{{ $b['label'] }}: {{ $b['quantity'] }}{{ $b['unit'] }}@if(!empty($b['detail']))（{{ $b['detail'] }}）@endif</div>
                        @endforeach
                        @if($item->editionNotes)
                            <div class="spec-text">メモ: {{ $item->editionNotes }}</div>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6">実行委員会備品の必要資機材はありません。</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="section-title">2. レンタル機材</div>
    <table class="req-table">
        <thead>
            <tr>
                <th class="col-code">資材コード</th>
                <th class="col-name">品名 / 規格</th>
                <th class="col-place">手配区分</th>
                <th class="col-qty">必要数量</th>
                <th class="col-supply">単価(税抜)</th>
                <th class="col-breakdown">算出内訳 / 年次メモ</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rentalItems as $item)
                <tr>
                    <td class="mono">{{ $item->code ?: '—' }}</td>
                    <td>
                        <strong>{{ $item->name }}</strong>
                        @if($item->specification)
                            <div class="spec-text">{{ $item->specification }}</div>
                        @endif
                    </td>
                    <td>{{ $item->storageLocationName }}</td>
                    <td class="qty-cell">{{ number_format($item->totalRequiredQuantity) }} {{ $item->unit }}</td>
                    <td class="supply-cell">
                        {{ $item->latestRentalUnitPrice !== null ? '¥'.number_format($item->latestRentalUnitPrice) : '—' }}
                    </td>
                    <td>
                        @foreach($item->breakdowns as $b)
                            <div class="breakdown-line">・{{ $b['label'] }}: {{ $b['quantity'] }}{{ $b['unit'] }}@if(!empty($b['detail']))（{{ $b['detail'] }}）@endif</div>
                        @endforeach
                        @if($item->editionNotes)
                            <div class="spec-text">メモ: {{ $item->editionNotes }}</div>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6">レンタル対象の必要機材はありません。</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @if(!empty($personalItems))
        <div class="section-title">3. 個人持込機材</div>
        <table class="req-table">
            <thead>
                <tr>
                    <th class="col-code">資材コード</th>
                    <th class="col-name">品名 / 規格</th>
                    <th class="col-place">所有者 / 保管場所</th>
                    <th class="col-qty">必要数量</th>
                    <th class="col-supply">持込 / 過不足</th>
                    <th class="col-breakdown">算出内訳 / 年次メモ</th>
                </tr>
            </thead>
            <tbody>
                @foreach($personalItems as $item)
                    <tr>
                        <td class="mono">{{ $item->code ?: '—' }}</td>
                        <td>
                            <strong>{{ $item->name }}</strong>
                            @if($item->specification)
                                <div class="spec-text">{{ $item->specification }}</div>
                            @endif
                        </td>
                        <td>
                            <div>{{ $item->ownerStaffName ?? '—' }}</div>
                            <div class="spec-text">{{ $item->storageLocationName }}</div>
                        </td>
                        <td class="qty-cell">{{ number_format($item->totalRequiredQuantity) }} {{ $item->unit }}</td>
                        <td class="supply-cell">
                            {{ $item->bringInQuantity !== null ? number_format($item->bringInQuantity).' '.$item->unit : '—' }}
                            @if($item->shortageOrSurplus !== null)
                                <div class="{{ $item->shortageOrSurplus < 0 ? 'shortage-text' : 'surplus-text' }}">
                                    ({{ $item->shortageOrSurplus > 0 ? '+'.$item->shortageOrSurplus : $item->shortageOrSurplus }})
                                </div>
                            @endif
                        </td>
                        <td>
                            @foreach($item->breakdowns as $b)
                                <div class="breakdown-line">・{{ $b['label'] }}: {{ $b['quantity'] }}{{ $b['unit'] }}</div>
                            @endforeach
                            @if($item->editionNotes)
                                <div class="spec-text">メモ: {{ $item->editionNotes }}</div>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</body>
</html>
