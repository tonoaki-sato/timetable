<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>ござ市 レンタル資機材 確定発注リスト</title>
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
        .order-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10pt;
        }
        .order-table th,
        .order-table td {
            border: 0.75pt solid #94a3b8;
            padding: 5pt 6pt;
            vertical-align: middle;
        }
        .order-table th {
            background-color: #e2e8f0;
            font-size: 8.5pt;
            font-weight: bold;
            text-align: left;
            color: #0f172a;
        }
        .order-table th.col-code { width: 12%; }
        .order-table th.col-name { width: 24%; }
        .order-table th.col-spec { width: 18%; }
        .order-table th.col-qty { width: 14%; text-align: right; }
        .order-table th.col-breakdown { width: 32%; }
        .text-right { text-align: right; }
        .mono { font-family: 'JapaneseFont', sans-serif; font-weight: bold; }
        .qty-cell {
            text-align: right;
            font-size: 10pt;
            font-weight: bold;
            color: #1e3a8a;
        }
        .note-box {
            border: 0.75pt solid #cbd5e1;
            background-color: #fffbeb;
            padding: 6pt 8pt;
            font-size: 8pt;
            color: #78350f;
        }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <td>
                <div class="header-title">ござ市 レンタル資機材 確定発注リスト</div>
                <div class="header-subtitle">対象回次: {{ $edition->name }}（{{ $edition->year }}年・第{{ $edition->edition_number }}回）</div>
            </td>
            <td class="header-meta">
                <div><strong>発注先:</strong> 株式会社オーバーカム 御中</div>
                <div>出力日時: {{ $generatedAt }}</div>
            </td>
        </tr>
    </table>

    <div class="info-box">
        <strong>確定出店申込件数:</strong> {{ $summary['approved_application_count'] }}件 ／
        <strong>レンタル品 発注合計実数:</strong> {{ $summary['rental_total_physical_qty'] }}点 ／
        <strong>開催日程:</strong>
        @if($edition->timetables->isNotEmpty())
            {{ $edition->timetables->map(fn ($t) => ($t->target_date?->format('m/d') ?? '') . ' ' . $t->name)->implode(' ・ ') }}
        @else
            未登録
        @endif
    </div>

    <table class="order-table">
        <thead>
            <tr>
                <th class="col-code">資材コード</th>
                <th class="col-name">品目名</th>
                <th class="col-spec">規格・サイズ</th>
                <th class="col-qty">確定発注数</th>
                <th class="col-breakdown">貸出プラン内訳</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rentalItems as $item)
                <tr>
                    <td class="mono">{{ $item['code'] ?: '—' }}</td>
                    <td><strong>{{ $item['name'] }}</strong></td>
                    <td>{{ $item['specification'] ?: '標準' }}</td>
                    <td class="qty-cell">{{ $item['total_physical_qty'] }} {{ $item['stock_unit'] }}</td>
                    <td>
                        @foreach($item['breakdowns'] as $b)
                            <div>・{{ $b['name'] }}: {{ $b['requested_qty'] }}{{ $b['unit_label'] }}（実数 {{ $b['physical_qty'] }}）</div>
                        @endforeach
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5">確定申込に含まれるレンタル会社発注対象品目はありません。</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="note-box">
        <strong>ご注意（管理区分について）:</strong>
        パイプテントおよびパイプテント用三方幕は「まつり全体運営用」のため本リストから除外されています。
        また、タープテント・タープテント用三方幕・ウエイトは実行委員会保有在庫（番所地下倉庫管理）のため別途搬出計画で管理します。
    </div>
</body>
</html>
