<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>① 当日受付・現金集金チェックシート（両日統合）</title>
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
            font-size: 7.4pt;
            line-height: 1.3;
        }
        .header-table {
            width: 100%;
            border-bottom: 1.5pt solid #0f172a;
            padding-bottom: 4pt;
            margin-bottom: 6pt;
        }
        .header-table th.col-left { width: 66%; text-align: left; }
        .header-table th.col-right { width: 34%; text-align: right; font-weight: normal; font-size: 7.2pt; color: #334155; }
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
            font-size: 7pt;
        }
        .data-table th.col-code { width: 9%; }
        .data-table th.col-vendor { width: 17%; }
        .data-table th.col-member { width: 7%; }
        .data-table th.col-fee { width: 13%; text-align: right; }
        .data-table th.col-equip { width: 13%; }
        .data-table th.col-check { width: 30%; }
        .data-table th.col-notes { width: 11%; }
        .chk-box {
            display: inline-block;
            width: 9.5pt;
            height: 9.5pt;
            line-height: 9.5pt;
            border: 0.9pt solid #334155;
            background-color: #ffffff;
            vertical-align: middle;
            margin-right: 4pt;
        }
        .chk-box-done {
            display: inline-block;
            width: 11pt;
            height: 9.5pt;
            line-height: 9pt;
            text-align: center;
            font-size: 6.2pt;
            font-weight: bold;
            border: 0.9pt solid #047857;
            color: #047857;
            background-color: #ecfdf5;
            vertical-align: middle;
            margin-right: 4pt;
        }
        .chk-label {
            display: inline-block;
            vertical-align: middle;
            line-height: 1.1;
        }
        .chk-label-text {
            vertical-align: baseline;
        }
        .check-line {
            margin-bottom: 2.2pt;
            line-height: 1.4;
        }
        .check-sep {
            display: inline-block;
            width: 7pt;
            vertical-align: middle;
        }
        .day-tag {
            display: inline-block;
            font-weight: bold;
            color: #1e293b;
            margin-right: 3pt;
            vertical-align: middle;
        }
        .text-right { text-align: right; }
        .paid-tag { color: #047857; font-weight: bold; }
        .due-tag { color: #b91c1c; font-weight: bold; }
        .sub-note { font-size: 6.4pt; color: #475569; }
        .muted { color: #64748b; font-size: 6.8pt; }
        .badge-day {
            display: inline-block;
            border: 0.6pt solid #64748b;
            background-color: #f1f5f9;
            padding: 0.5pt 3pt;
            font-size: 6.2pt;
            font-weight: bold;
            color: #0f172a;
            margin-top: 1pt;
        }
        .reconcile-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8pt;
            page-break-inside: avoid;
        }
        .reconcile-table th,
        .reconcile-table td {
            border: 0.9pt solid #0f172a;
            padding: 4pt 6pt;
            font-size: 7.4pt;
        }
        .reconcile-table th {
            background-color: #e2e8f0;
            font-weight: bold;
            text-align: center;
        }
        .reconcile-table th.col-r0 { width: 14%; }
        .reconcile-table th.col-r1 { width: 21%; }
        .reconcile-table th.col-r2 { width: 22%; }
        .reconcile-table th.col-r3 { width: 21%; }
        .reconcile-table th.col-r4 { width: 22%; }
        .reconcile-val { font-size: 9pt; font-weight: bold; text-align: right; }
        .reconcile-total td { background-color: #f8fafc; font-weight: bold; }
        .footer-note {
            margin-top: 5pt;
            font-size: 6.8pt;
            color: #475569;
        }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <th class="col-left">
                <div class="title">① ござ市 当日受付・現金集金チェックシート（両日統合）</div>
                <div class="subtitle">{{ $edition?->name ?? 'ござ市' }} ／ 開催期間: {{ $periodLabel }}（対象 {{ count($rows) }} 件）</div>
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
                <th class="col-code">コマ / 参加日</th>
                <th class="col-vendor">屋号（よみ）・連絡先</th>
                <th class="col-member">区分</th>
                <th class="col-fee">料金内訳 ＆ 契約額</th>
                <th class="col-equip">貸出備品概要</th>
                <th class="col-check">当日チェック（1日目・2日目・集金・交付）</th>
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
                        <span class="badge-day">{{ $row->participationDays->label() }}</span>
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
                        @if($row->paymentCompleted)
                            <div class="paid-tag">済 ¥{{ number_format($row->collectedAmount) }}{{ $row->collectedDay ? " ({$row->collectedDay}日目)" : '' }}</div>
                        @else
                            <div class="due-tag">要 ¥{{ number_format($app->total_fee) }}</div>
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
                            <span class="day-tag">[1日]</span>
                            @if($row->participatesDay1)
                                @if($row->day1AttendanceStatus === 'checked_in')
                                    <span class="chk-box-done">済</span><span class="chk-label"><span class="chk-label-text">出席</span></span>
                                @else
                                    <span class="chk-box"></span><span class="chk-label"><span class="chk-label-text">出席</span></span>
                                @endif
                                <span class="check-sep"></span><span class="chk-box"></span><span class="chk-label"><span class="chk-label-text">欠席</span></span>
                            @else
                                <span class="muted">対象外</span>
                            @endif
                        </div>
                        <div class="check-line">
                            <span class="day-tag">[2日]</span>
                            @if($row->participatesDay2)
                                @if($row->day2AttendanceStatus === 'checked_in')
                                    <span class="chk-box-done">済</span><span class="chk-label"><span class="chk-label-text">出席</span></span>
                                @else
                                    <span class="chk-box"></span><span class="chk-label"><span class="chk-label-text">出席</span></span>
                                @endif
                                <span class="check-sep"></span><span class="chk-box"></span><span class="chk-label"><span class="chk-label-text">欠席</span></span>
                            @else
                                <span class="muted">対象外</span>
                            @endif
                        </div>
                        <div class="check-line">
                            @if($row->paymentCompleted)
                                <span class="chk-box-done">済</span><span class="chk-label"><span class="chk-label-text">集金済({{ $row->collectedDay ? $row->collectedDay.'日' : '済' }})</span></span>
                            @else
                                <span class="chk-box"></span><span class="chk-label"><span class="chk-label-text">集金済(1日 / 2日)</span></span>
                            @endif
                        </div>
                        <div class="check-line">
                            <span class="chk-box"></span><span class="chk-label"><span class="chk-label-text">許可証</span></span><span class="check-sep"></span><span class="chk-box"></span><span class="chk-label"><span class="chk-label-text">基本袋(45L×2)</span></span>
                        </div>
                    </td>
                    <td class="sub-note">{{ $row->checkin?->notes ?: ($app->adjustment_reason ?: '') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7">確定申込データがありません。</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="reconcile-table">
        <thead>
            <tr>
                <th class="col-r0">区分（レジ突合）</th>
                <th class="col-r1">① 受付集金実績（手書き）</th>
                <th class="col-r2">② 当日追加販売（別紙④転記）</th>
                <th class="col-r3">①＋② 現金合計</th>
                <th class="col-r4">確認担当者 ／ 時刻</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><strong>{{ $dayLabels[1] ?? '1日目' }}</strong></td>
                <td class="reconcile-val">¥ ________________</td>
                <td class="reconcile-val">¥ ________________</td>
                <td class="reconcile-val">¥ ________________</td>
                <td>担当: __________ ／ ____:____</td>
            </tr>
            <tr>
                <td><strong>{{ $dayLabels[2] ?? '2日目' }}</strong></td>
                <td class="reconcile-val">¥ ________________</td>
                <td class="reconcile-val">¥ ________________</td>
                <td class="reconcile-val">¥ ________________</td>
                <td>担当: __________ ／ ____:____</td>
            </tr>
            <tr class="reconcile-total">
                <td>2日合計（予定 ¥{{ number_format($summary->contractTotalAmount) }}）</td>
                <td class="reconcile-val">¥ ________________</td>
                <td class="reconcile-val">¥ ________________</td>
                <td class="reconcile-val">¥ ________________</td>
                <td>担当: __________ ／ ____:____</td>
            </tr>
        </tbody>
    </table>

    <div class="footer-note">
        ※ 料金は2日分込み一括です。1日目に集金済みの店舗は、2日目もこのシートのまま確認してください。終了後は日別①＋②の現金とシステム「当日受付・集金」の「現金合計」を突合してください。
    </div>
</body>
</html>
