<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>④ 追加ゴミ袋販売・現金受領チェックシート</title>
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
            margin: 10mm;
        }
        body, table, th, td, h1, h2, h3, div, span, strong, b, p, ul, li {
            font-family: 'JapaneseFont', sans-serif !important;
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            color: #0f172a;
            font-size: 7.8pt;
            line-height: 1.3;
        }
        .header-table {
            width: 100%;
            border-bottom: 1.5pt solid #0f172a;
            padding-bottom: 4pt;
            margin-bottom: 5pt;
        }
        .header-table th.col-left { width: 65%; text-align: left; }
        .header-table th.col-right { width: 35%; text-align: right; font-weight: normal; font-size: 7.2pt; color: #334155; }
        .title { font-size: 11.5pt; font-weight: bold; }
        .subtitle { font-size: 7.6pt; color: #475569; margin-top: 1pt; }
        .price-box {
            border: 1pt solid #c2410c;
            background-color: #fff7ed;
            padding: 4pt 7pt;
            margin-bottom: 4pt;
            font-size: 8.5pt;
        }
        .price-item {
            margin-right: 14pt;
            font-weight: bold;
            color: #9a3412;
        }
        .guide-box {
            border: 0.75pt solid #94a3b8;
            background-color: #f8fafc;
            padding: 3.5pt 6pt;
            font-size: 7pt;
            margin-bottom: 6pt;
            color: #1e293b;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
        }
        .data-table th,
        .data-table td {
            border: 0.75pt solid #64748b;
            padding: 2pt 4pt;
            vertical-align: middle;
            text-align: left;
        }
        .data-table th {
            background-color: #e2e8f0;
            font-weight: bold;
            font-size: 7.1pt;
            padding: 4pt 3pt;
            text-align: center;
        }
        .data-table td {
            height: 20pt;
            font-size: 7.5pt;
        }
        .data-table th.col-no { width: 5%; }
        .data-table th.col-time { width: 8%; }
        .data-table th.col-code { width: 9%; }
        .data-table th.col-vendor { width: 18%; }
        .data-table th.col-item { width: 20%; }
        .data-table th.col-qty { width: 7%; }
        .data-table th.col-amount { width: 11%; }
        .data-table th.col-cash { width: 9%; }
        .data-table th.col-notes { width: 13%; }
        .chk-box {
            display: inline-block;
            width: 10pt;
            height: 10pt;
            line-height: 10pt;
            border: 0.9pt solid #334155;
            background-color: #ffffff;
            vertical-align: middle;
            margin-right: 4.5pt;
        }
        .chk-box-done {
            display: inline-block;
            width: 11pt;
            height: 10pt;
            line-height: 9.5pt;
            text-align: center;
            font-size: 6.4pt;
            font-weight: bold;
            border: 0.9pt solid #047857;
            color: #047857;
            background-color: #ecfdf5;
            vertical-align: middle;
            margin-right: 4.5pt;
        }
        .chk-label {
            display: inline-block;
            vertical-align: middle;
            line-height: 1.1;
        }
        .chk-label-text {
            vertical-align: baseline;
        }
        .chk-box-muted {
            border-color: #94a3b8;
        }
        .chk-box-solo {
            width: 11pt;
            height: 11pt;
            margin-right: 0;
            vertical-align: middle;
        }
        .check-line {
            margin-bottom: 2.5pt;
            line-height: 1.5;
        }
        .check-sep {
            display: inline-block;
            width: 8pt;
            vertical-align: middle;
        }
        .text-center { text-align: center; }
        .muted { color: #64748b; font-size: 6.8pt; }
        .summary-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 7pt;
        }
        .summary-table td {
            border: 1pt solid #0f172a;
            padding: 5pt 6pt;
            font-size: 8pt;
            vertical-align: middle;
        }
        .summary-table th.col-s1 { width: 42%; }
        .summary-table th.col-s2 { width: 32%; }
        .summary-table th.col-s3 { width: 26%; }
        .summary-label { font-size: 6.8pt; color: #475569; font-weight: bold; margin-bottom: 2pt; }
        .summary-value { font-size: 10pt; font-weight: bold; }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <th class="col-left">
                <div class="title">④ ござ市 追加ゴミ袋販売・現金受領チェックシート（開催中随時記入）</div>
                <div class="subtitle">{{ $edition?->name ?? 'ござ市' }} ／ 実施日: ____月____日（<span class="chk-box"></span><span class="chk-label"><span class="chk-label-text">1日目</span></span><span class="check-sep"></span><span class="chk-box"></span><span class="chk-label"><span class="chk-label-text">2日目</span></span>）／ シート ____ 枚目</div>
            </th>
            <th class="col-right">
                <div>出力日時: {{ $generatedAt }}</div>
                <div>販売担当: ____________________</div>
            </th>
        </tr>
    </table>

    <div class="price-box">
        <span>【現行販売単価】 </span>
        @forelse($consumableItems as $item)
            <span class="price-item">{{ $item->name }}: ¥{{ number_format($item->unit_price) }} / {{ $item->unit_label }}</span>
        @empty
            <span class="muted">※ 当日販売消耗品マスター未登録</span>
        @endforelse
    </div>

    <div class="guide-box">
        <strong>現場3ステップ:</strong> ①購入に来た出店者の「コマ番号・屋号」を確認 → ②下表へ記入し、その場で<strong>現金受領・商品手渡し</strong>して「現金受領 □」にレ点 → ③終了後に手元現金と本シート合計を突合し、システム「当日受付・集金」画面 下段の<strong>「当日追加販売 事後転記カード」</strong>へ発生分だけ入力・一括保存してください。<br>
        ※ 同一店舗の複数回購入は都度新しい行に追記してください。店名控え忘れ等もシステム側で「店舗未指定（日計まとめ）」として計上可能です。
    </div>

    <table class="data-table">
        <thead>
            <tr>
                <th class="col-no">No.</th>
                <th class="col-time">時刻</th>
                <th class="col-code">コマ番号</th>
                <th class="col-vendor">屋号・出店者名</th>
                <th class="col-item">品目</th>
                <th class="col-qty">数量</th>
                <th class="col-amount">受領金額(円)</th>
                <th class="col-cash">現金受領</th>
                <th class="col-notes">備考・転記□</th>
            </tr>
        </thead>
        <tbody>
            @for($i = 1; $i <= $blankRowCount; $i++)
                <tr>
                    <td class="text-center">{{ $i }}</td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td class="muted">
                        @if($consumableItems->count() === 2)
                            <span class="chk-box chk-box-muted"></span><span class="chk-label"><span class="chk-label-text">{{ str_replace(['追加ゴミ袋（', '）'], '', $consumableItems[0]->name) }}</span></span><span class="check-sep"></span><span class="chk-box chk-box-muted"></span><span class="chk-label"><span class="chk-label-text">{{ str_replace(['追加ゴミ袋（', '）'], '', $consumableItems[1]->name) }}</span></span>
                        @endif
                    </td>
                    <td></td>
                    <td></td>
                    <td class="text-center"><span class="chk-box chk-box-solo"></span></td>
                    <td class="muted"><span class="chk-box chk-box-muted"></span><span class="chk-label"><span class="chk-label-text">転記</span></span></td>
                </tr>
            @endfor
        </tbody>
    </table>

    <table class="summary-table">
        <tr>
            <th class="col-s1"></th>
            <th class="col-s2"></th>
            <th class="col-s3"></th>
        </tr>
        <tr>
            <td>
                <div class="summary-label">品目別 合計数量</div>
                @forelse($consumableItems as $item)
                    <div>{{ $item->name }}: ________ {{ $item->unit_label }}</div>
                @empty
                    <div class="muted">品目なし</div>
                @endforelse
            </td>
            <td>
                <div class="summary-label">当日追加販売 現金受領合計（①受付シートへ転記）</div>
                <div class="summary-value">¥ ____________________</div>
            </td>
            <td>
                <div class="summary-label">現金突合・確認欄</div>
                <div>確認者: ________________</div>
                <div>時刻: ______ : ______</div>
            </td>
        </tr>
    </table>
</body>
</html>
