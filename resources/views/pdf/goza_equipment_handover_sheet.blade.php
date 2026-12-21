<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>② 備品貸出・返却チェックシート</title>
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
        .header-table th.col-left { width: 68%; text-align: left; }
        .header-table th.col-right { width: 32%; text-align: right; font-weight: normal; font-size: 7.3pt; color: #334155; }
        .title { font-size: 12pt; font-weight: bold; }
        .subtitle { font-size: 7.8pt; color: #475569; margin-top: 1pt; }
        .guide-box {
            border: 0.75pt solid #94a3b8;
            background-color: #f8fafc;
            padding: 3.5pt 6pt;
            font-size: 7.2pt;
            margin-bottom: 6pt;
            color: #1e293b;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
        }
        .data-table th,
        .data-table td {
            border: 0.75pt solid #94a3b8;
            padding: 3.5pt 4pt;
            vertical-align: top;
            text-align: left;
        }
        .data-table th {
            background-color: #e2e8f0;
            font-weight: bold;
            font-size: 7.2pt;
        }
        .data-table th.col-code { width: 9%; }
        .data-table th.col-vendor { width: 18%; }
        .data-table th.col-items { width: 28%; }
        .data-table th.col-deliver { width: 15%; }
        .data-table th.col-return { width: 15%; }
        .data-table th.col-notes { width: 15%; }
        .item-line { margin-bottom: 2.5pt; line-height: 1.45; }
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
        .sub-note { font-size: 6.7pt; color: #475569; }
        .summary-title {
            font-size: 8.5pt;
            font-weight: bold;
            margin-top: 9pt;
            margin-bottom: 3pt;
        }
        .summary-table {
            width: 100%;
            border-collapse: collapse;
        }
        .summary-table th,
        .summary-table td {
            border: 0.75pt solid #64748b;
            padding: 3.5pt 5pt;
            font-size: 7.5pt;
        }
        .summary-table th {
            background-color: #e2e8f0;
            font-weight: bold;
        }
        .summary-table th.col-sum-name { width: 28%; text-align: left; }
        .summary-table th.col-sum-count { width: 12%; text-align: right; }
        .summary-table th.col-sum-req { width: 16%; text-align: right; }
        .summary-table th.col-sum-phys { width: 16%; text-align: right; }
        .summary-table th.col-sum-out { width: 14%; text-align: center; }
        .summary-table th.col-sum-in { width: 14%; text-align: center; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <th class="col-left">
                <div class="title">② ござ市 備品貸出・返却チェックシート（朝引渡 ／ 夕回収）</div>
                <div class="subtitle">{{ $edition?->name ?? 'ござ市' }} ／ 運行日: {{ $timetable->target_date?->format('Y年m月d日') ?? $timetable->name }}（貸出対象 {{ count($rows) }} 店舗）</div>
            </th>
            <th class="col-right">
                <div>出力日時: {{ $generatedAt }}</div>
                <div>出庫担当: ________________ ／ 回収担当: ________________</div>
            </th>
        </tr>
    </table>

    <div class="guide-box">
        <strong>運用ガイド:</strong> 貸出備品は1日目夕方に一旦全量返却し、2日目朝に再貸出します。正常に引渡・返却が完了した店舗のシステム入力は不要です。<strong>破損・紛失・未返却が発生した例外のみ</strong>、事後にシステムの「現場インシデント記録（備品破損・紛失）」または「当日受付・集金」の備考欄へ転記してください。
    </div>

    <table class="data-table">
        <thead>
            <tr>
                <th class="col-code">コマ / 申込番号</th>
                <th class="col-vendor">屋号・出店者</th>
                <th class="col-items">貸出備品明細（セット換算・付属）</th>
                <th class="col-deliver">朝 引渡チェック</th>
                <th class="col-return">夕 返却チェック</th>
                <th class="col-notes">破損・未返却・備考</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $row)
                @php
                    /** @var App\DTOs\Goza\GozaEquipmentHandoverSheetRowDTO $row */
                    $app = $row->application;
                @endphp
                <tr>
                    <td>
                        <strong>{{ implode(', ', $row->boothCodes) ?: '未配置' }}</strong>
                        <div class="sub-note">{{ $app->application_code }}</div>
                    </td>
                    <td>
                        <strong>{{ $app->vendor?->name ?? '(名称未設定)' }}</strong>
                        @if($includeSensitive && $app->vendor?->contact_person)
                            <div class="sub-note">{{ $app->vendor->contact_person }}</div>
                        @endif
                    </td>
                    <td>
                        @foreach($row->items as $item)
                            <div class="item-line">
                                ・{{ $item['name'] }} ×{{ $item['requested_qty'] }}{{ $item['unit_label'] }}
                                @if($item['unit_pack_size'] > 1)
                                    <span class="sub-note">[実{{ $item['physical_qty'] }}個換算]</span>
                                @endif
                                @if($item['bundled_qty'] > 0)
                                    <span class="sub-note">[付属無料{{ $item['bundled_qty'] }}{{ $item['unit_label'] }}含む]</span>
                                @endif
                            </div>
                        @endforeach
                    </td>
                    <td>
                        @foreach($row->items as $item)
                            <div class="item-line"><span class="chk-box"></span><span class="chk-label"><span class="chk-label-text">{{ $item['requested_qty'] }}{{ $item['unit_label'] }} 引渡済</span></span></div>
                        @endforeach
                    </td>
                    <td>
                        @foreach($row->items as $item)
                            <div class="item-line"><span class="chk-box"></span><span class="chk-label"><span class="chk-label-text">{{ $item['requested_qty'] }}{{ $item['unit_label'] }} 返却済</span></span></div>
                        @endforeach
                    </td>
                    <td></td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center">本日の貸出備品対象店舗はありません。</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="summary-title">当日貸出品目別 合計表（倉庫出庫・夕方回収 総数突合用）</div>
    <table class="summary-table">
        <thead>
            <tr>
                <th class="col-sum-name">品目名</th>
                <th class="col-sum-count">対象店舗数</th>
                <th class="col-sum-req">契約単位合計</th>
                <th class="col-sum-phys">在庫実数換算合計</th>
                <th class="col-sum-out">出庫確認</th>
                <th class="col-sum-in">回収確認</th>
            </tr>
        </thead>
        <tbody>
            @forelse($itemTotals as $total)
                <tr>
                    <td>{{ $total['name'] }}</td>
                    <td class="text-right">{{ $total['vendor_count'] }} 店</td>
                    <td class="text-right">{{ number_format($total['requested_qty_total']) }} {{ $total['unit_label'] }}</td>
                    <td class="text-right">
                        @if($total['unit_pack_size'] > 1)
                            {{ number_format($total['physical_qty_total']) }} 個
                        @else
                            {{ number_format($total['requested_qty_total']) }} {{ $total['unit_label'] }}
                        @endif
                    </td>
                    <td class="text-center"><span class="chk-box"></span><span class="chk-label"><span class="chk-label-text">確認済</span></span></td>
                    <td class="text-center"><span class="chk-box"></span><span class="chk-label"><span class="chk-label-text">確認済</span></span></td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center">対象品目なし</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
