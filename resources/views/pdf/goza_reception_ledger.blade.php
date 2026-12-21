<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>① 当日受付・現金集金チェックシート</title>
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
            font-size: 7.6pt;
            line-height: 1.3;
        }
        .header-table {
            width: 100%;
            border-bottom: 1.5pt solid #0f172a;
            padding-bottom: 4pt;
            margin-bottom: 6pt;
        }
        .header-table th.col-left { width: 65%; text-align: left; }
        .header-table th.col-right { width: 35%; text-align: right; font-weight: normal; font-size: 7.3pt; color: #334155; }
        .title { font-size: 12pt; font-weight: bold; }
        .subtitle { font-size: 7.8pt; color: #475569; margin-top: 1pt; }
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
            font-size: 7.1pt;
        }
        .data-table th.col-code { width: 9%; }
        .data-table th.col-vendor { width: 19%; }
        .data-table th.col-member { width: 8%; }
        .data-table th.col-fee { width: 15%; text-align: right; }
        .data-table th.col-equip { width: 15%; }
        .data-table th.col-check { width: 22%; }
        .data-table th.col-notes { width: 12%; }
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
        .text-right { text-align: right; }
        .paid-tag { color: #047857; font-weight: bold; }
        .due-tag { color: #b91c1c; font-weight: bold; }
        .sub-note { font-size: 6.6pt; color: #475569; }
        .reconcile-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8pt;
        }
        .reconcile-table th,
        .reconcile-table td {
            border: 1pt solid #0f172a;
            padding: 4.5pt 6pt;
            font-size: 7.6pt;
        }
        .reconcile-table th {
            background-color: #e2e8f0;
            font-weight: bold;
            text-align: center;
        }
        .reconcile-table th.col-r1 { width: 18%; }
        .reconcile-table th.col-r2 { width: 20%; }
        .reconcile-table th.col-r3 { width: 22%; }
        .reconcile-table th.col-r4 { width: 20%; }
        .reconcile-table th.col-r5 { width: 20%; }
        .reconcile-val { font-size: 9.5pt; font-weight: bold; text-align: right; }
        .footer-note {
            margin-top: 5pt;
            font-size: 7pt;
            color: #475569;
        }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <th class="col-left">
                <div class="title">① ござ市 当日受付・現金集金チェックシート</div>
                <div class="subtitle">{{ $edition?->name ?? 'ござ市' }} ／ 運行日: {{ $timetable->target_date?->format('Y年m月d日') ?? $timetable->name }}（対象 {{ count($rows) }} 件）</div>
            </th>
            <th class="col-right">
                <div>出力日時: {{ $generatedAt }}</div>
                <div>※ 追加ゴミ袋販売は別紙④、備品引渡・返却詳細は別紙②を使用</div>
            </th>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th class="col-code">コマ / 申込番号</th>
                <th class="col-vendor">屋号（よみ）・連絡先</th>
                <th class="col-member">区分</th>
                <th class="col-fee">料金内訳 ＆ 本日要集金額</th>
                <th class="col-equip">貸出備品有無・概要</th>
                <th class="col-check">当日チェック（手書き）</th>
                <th class="col-notes">備考</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $row)
                @php
                    /** @var App\DTOs\Goza\GozaReceptionRowDTO $row */
                    $app = $row->application;
                @endphp
                <tr>
                    <td>
                        <strong>{{ implode(', ', $row->boothCodes) ?: '未配置' }}</strong>
                        <div class="sub-note">{{ $app->application_code }}</div>
                    </td>
                    <td>
                        <strong>{{ $app->vendor?->name ?? '(名称未設定)' }}</strong>
                        @if($app->vendor?->name_kana)
                            <div class="sub-note">{{ $app->vendor->name_kana }}</div>
                        @endif
                        @if($includeSensitive && ($app->vendor?->contact_person || $app->vendor?->contact))
                            <div class="sub-note">{{ $app->vendor?->contact_person }} {{ $app->vendor?->contact }}</div>
                        @endif
                    </td>
                    <td>
                        {{ $app->member_type_enum->shortLabel() }}
                        @foreach($row->applicationLines as $line)
                            <div class="sub-note">{{ $line['category_label'] }}</div>
                        @endforeach
                    </td>
                    <td class="text-right">
                        <div class="sub-note">出店 ¥{{ number_format($app->booth_fee_subtotal) }} / 備品 ¥{{ number_format($app->rental_fee_subtotal) }}</div>
                        @if($app->fee_adjustment !== 0)
                            <div class="sub-note">調整 {{ $app->fee_adjustment > 0 ? '+' : '' }}¥{{ number_format($app->fee_adjustment) }}</div>
                        @endif
                        @if($row->paidOtherDay)
                            <div class="paid-tag">¥0 ({{ $row->paidOtherDayLabel }}済)</div>
                        @elseif($row->paidToday)
                            <div class="paid-tag">済 ¥{{ number_format($row->collectedAmountToday) }}</div>
                        @else
                            <div class="due-tag">要 ¥{{ number_format($row->dueAmountToday) }}</div>
                        @endif
                    </td>
                    <td>
                        @if($row->rentalEquipments !== [])
                            @foreach($row->rentalEquipments as $eq)
                                <div class="sub-note">・{{ $eq['name'] }} ×{{ $eq['requested_qty'] }}{{ $eq['unit_label'] }}</div>
                            @endforeach
                            <div class="sub-note">※詳細は別紙②参照</div>
                        @else
                            <span class="sub-note">なし</span>
                        @endif
                    </td>
                    <td>
                        <div class="check-line">
                            @if($row->attendanceStatus === 'checked_in')
                                <span class="chk-box-done">済</span><span class="chk-label"><span class="chk-label-text">出席</span></span>
                            @else
                                <span class="chk-box"></span><span class="chk-label"><span class="chk-label-text">出席</span></span>
                            @endif
                            <span class="check-sep"></span><span class="chk-box"></span><span class="chk-label"><span class="chk-label-text">欠席</span></span>
                        </div>
                        <div class="check-line">
                            @if($row->paidAnywhere)
                                <span class="chk-box-done">済</span><span class="chk-label"><span class="chk-label-text">集金済</span></span>
                            @else
                                <span class="chk-box"></span><span class="chk-label"><span class="chk-label-text">集金済</span></span>
                            @endif
                        </div>
                        <div class="check-line"><span class="chk-box"></span><span class="chk-label"><span class="chk-label-text">許可証</span></span><span class="check-sep"></span><span class="chk-box"></span><span class="chk-label"><span class="chk-label-text">基本袋(45L×2)</span></span></div>
                    </td>
                    <td class="sub-note">{{ $row->checkin?->notes ?: ($app->adjustment_reason ?: '') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7">本日の確定申込データがありません。</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="reconcile-table">
        <thead>
            <tr>
                <th class="col-r1">当日集金予定額（要集金合計）</th>
                <th class="col-r2">① 受付集金実績（手書き）</th>
                <th class="col-r3">② 当日追加販売売上（別紙④転記）</th>
                <th class="col-r4">①＋② 本日現金合計</th>
                <th class="col-r5">確認担当者 ／ 時刻</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="reconcile-val">¥{{ number_format($summary->dueTotalAmount) }}</td>
                <td class="reconcile-val">¥ ________________</td>
                <td class="reconcile-val">¥ ________________</td>
                <td class="reconcile-val">¥ ________________</td>
                <td>担当: __________<br>時刻: ____ : ____</td>
            </tr>
        </tbody>
    </table>

    <div class="footer-note">
        ※ 2日分込みのため、1日目で集金・交付済みの店舗は2日目で「¥0 (1日目済)」と表示されます。終了後は①＋②の現金とシステム入力後の「本日 現金合計」を突合してください。
    </div>
</body>
</html>
