<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>当日受付・現金集金チェック台帳</title>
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
            margin-bottom: 6pt;
        }
        .header-table th.col-left { width: 65%; text-align: left; }
        .header-table th.col-right { width: 35%; text-align: right; font-weight: normal; font-size: 7.5pt; color: #334155; }
        .title { font-size: 12pt; font-weight: bold; }
        .subtitle { font-size: 8pt; color: #475569; }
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
        .data-table th.col-code { width: 7%; }
        .data-table th.col-vendor { width: 19%; }
        .data-table th.col-member { width: 9%; }
        .data-table th.col-fee { width: 11%; text-align: right; }
        .data-table th.col-equip { width: 22%; }
        .data-table th.col-ext { width: 8%; }
        .data-table th.col-check { width: 12%; }
        .data-table th.col-notes { width: 12%; }
        .text-right { text-align: right; }
        .paid-tag { color: #047857; font-weight: bold; }
        .due-tag { color: #b91c1c; font-weight: bold; }
        .footer-note {
            margin-top: 6pt;
            font-size: 7.2pt;
            color: #475569;
        }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <th class="col-left">
                <div class="title">ござ市 当日受付・現金集金チェック台帳</div>
                <div class="subtitle">{{ $edition?->name ?? 'ござ市' }} ／ 運行日: {{ $timetable->target_date?->format('Y年m月d日') ?? $timetable->name }}（全{{ count($rows) }}件）</div>
            </th>
            <th class="col-right">
                <div>出力日時: {{ $generatedAt }}</div>
                <div>※ 消火器は9時受付渡しではなく10:00〜11:00設営確認時に実行委員がブースへ持参配布</div>
            </th>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th class="col-code">コマ / ID</th>
                <th class="col-vendor">屋号・連絡先</th>
                <th class="col-member">区分</th>
                <th class="col-fee">請求額(2日分)</th>
                <th class="col-equip">貸出備品（毎夕返却）</th>
                <th class="col-ext">消火器</th>
                <th class="col-check">受付・集金・支給</th>
                <th class="col-notes">特記・備考</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $row)
                @php
                    /** @var App\Models\GozaApplication $app */
                    $app = $row['application'];
                    $extCodes = $app->layoutItems->map(fn ($i) => $i->extinguisherAllocation?->extinguisher_code)->filter()->unique()->values()->implode(', ');
                @endphp
                <tr>
                    <td>
                        <strong>{{ implode(', ', $row['booth_codes']) ?: '未配置' }}</strong>
                        <div>{{ $app->application_code }}</div>
                    </td>
                    <td>
                        <strong>{{ $app->vendor?->name ?? '(名称未設定)' }}</strong>
                        @if($includeSensitive && ($app->vendor?->contact_person || $app->vendor?->contact))
                            <div>{{ $app->vendor?->contact_person }} {{ $app->vendor?->contact }}</div>
                        @endif
                    </td>
                    <td>{{ $app->member_type_enum->shortLabel() }}</td>
                    <td class="text-right">
                        @if($row['paid_other_day'])
                            <div class="paid-tag">¥0 ({{ $row['paid_other_day_label'] }}済)</div>
                        @elseif($row['paid_today'])
                            <div class="paid-tag">済 ¥{{ number_format($row['checkin']->collected_amount) }}</div>
                        @else
                            <div class="due-tag">要 ¥{{ number_format($app->total_fee) }}</div>
                        @endif
                        <div>契約 ¥{{ number_format($app->total_fee) }}</div>
                    </td>
                    <td>
                        @forelse($row['handovers'] as $h)
                            <div>・{{ $h['name'] }} ×{{ $h['requested_qty'] }}{{ $h['unit_label'] }} [引{{ $h['delivered_qty'] }}/返{{ $h['returned_qty'] }}]</div>
                        @empty
                            —
                        @endforelse
                    </td>
                    <td>{{ $extCodes ?: '対象外' }}</td>
                    <td>
                        <div>[{{ $row['attendance_status'] === 'checked_in' ? '済' : ' ' }}] {{ $row['attendance_enum']->label() }}</div>
                        <div>[{{ $row['permit_anywhere'] ? '済' : ' ' }}] 許可証 / [{{ $row['bags_anywhere'] ? '済' : ' ' }}] 袋×2</div>
                    </td>
                    <td>{{ $row['checkin']?->notes ?: ($app->adjustment_reason ?: '') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8">確定申込データがありません。</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer-note">
        1日目に集金済・交付済の場合は他日へ自動引き継ぎ済みと表示されます。1日目キャンセル時は2日目欄に請求額が表示されます。
    </div>
</body>
</html>
