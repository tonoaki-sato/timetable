<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>{{ $title }}</title>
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
        @font-face {
            font-family: 'JapaneseFont';
            src: url('{{ $japaneseFontPath }}') format('truetype');
            font-weight: 700;
            font-style: normal;
        }
        @page {
            size: A4 portrait;
            margin: 10mm 12mm;
        }
        body, table, th, td, h1, h2, h3, div, span, strong, b, p {
            font-family: 'JapaneseFont', sans-serif !important;
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            font-family: 'JapaneseFont', sans-serif;
            color: #0f172a;
            font-size: 9.5px;
            line-height: 1.35;
        }
        .section-page {
            page-break-after: always;
        }
        .section-page.last-page {
            page-break-after: auto;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 2px solid #0f172a;
            margin-bottom: 8px;
        }
        .header-left {
            vertical-align: bottom;
            padding-bottom: 5px;
        }
        .header-right {
            text-align: right;
            vertical-align: bottom;
            padding-bottom: 5px;
            font-size: 8.5px;
            color: #475569;
        }
        .header-title {
            font-size: 14px;
            font-weight: bold;
            color: #0f172a;
        }
        .header-sub {
            font-size: 8.5px;
            color: #475569;
            margin-top: 2px;
        }
        .meta-box {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
            background-color: #f8fafc;
            border: 1px solid #cbd5e1;
        }
        .meta-box td {
            padding: 5px 8px;
            border-right: 1px solid #cbd5e1;
            font-size: 8.8px;
            vertical-align: middle;
        }
        .meta-box td.meta-last {
            border-right: none;
        }
        .meta-label {
            color: #475569;
            font-size: 8px;
        }
        .meta-value {
            font-weight: bold;
            color: #0f172a;
            margin-top: 1px;
        }
        .write-box-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 9px;
            border: 1px solid #94a3b8;
        }
        .write-box-table td {
            padding: 5px 8px;
            border-right: 1px solid #cbd5e1;
            font-size: 8.8px;
            color: #1e293b;
        }
        .write-box-table td.write-last {
            border-right: none;
        }
        .roll-call-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        .roll-call-table th {
            background-color: #1e293b;
            color: #ffffff;
            font-weight: bold;
            font-size: 8.3px;
            padding: 5px 4px;
            border: 1px solid #334155;
            text-align: left;
            vertical-align: middle;
        }
        .roll-call-table th.col-no {
            width: 5%;
            text-align: center;
        }
        .roll-call-table th.col-role {
            width: 9%;
            text-align: center;
        }
        .roll-call-table th.col-name {
            width: 22%;
        }
        .roll-call-table th.col-affiliation {
            width: 14%;
        }
        .roll-call-table th.col-attribute {
            width: 8%;
            text-align: center;
        }
        .roll-call-table th.col-check {
            width: 18%;
        }
        .roll-call-table th.col-time {
            width: 9%;
            text-align: center;
        }
        .roll-call-table th.col-notes {
            width: 15%;
        }
        .roll-call-table td {
            padding: 6px 4px;
            border: 1px solid #94a3b8;
            font-size: 8.8px;
            vertical-align: middle;
        }
        .roll-call-table tr.lead-row td {
            background-color: #fefce8;
        }
        .td-center {
            text-align: center;
        }
        .role-badge-lead {
            display: inline-block;
            padding: 1px 4px;
            background-color: #fef08a;
            border: 1px solid #ca8a04;
            color: #854d0e;
            font-size: 7.8px;
            font-weight: bold;
        }
        .role-badge-fixed {
            display: inline-block;
            padding: 1px 4px;
            background-color: #f1f5f9;
            border: 1px solid #cbd5e1;
            color: #334155;
            font-size: 7.8px;
        }
        .staff-name {
            font-weight: bold;
            font-size: 9.5px;
            color: #0f172a;
        }
        .staff-kana {
            font-size: 7.5px;
            color: #64748b;
        }
        .check-cell {
            font-size: 8.2px;
            color: #1e293b;
            white-space: nowrap;
        }
        .time-cell {
            text-align: center;
            color: #64748b;
            font-size: 8.5px;
        }
        .section-heading {
            font-size: 9.2px;
            font-weight: bold;
            color: #0f172a;
            margin-bottom: 4px;
            margin-top: 6px;
        }
        .blank-row td {
            height: 22px;
        }
        .empty-notice {
            text-align: center;
            color: #64748b;
            padding: 12px;
            font-size: 9px;
        }
        .footer-note {
            margin-top: 6px;
            font-size: 7.8px;
            color: #64748b;
            text-align: right;
        }
    </style>
</head>
<body>
@forelse($pages as $page)
    <div class="section-page {{ $loop->last ? 'last-page' : '' }}">
        <table class="header-table">
            <tr>
                <td class="header-left">
                    <div class="header-title">【現場点呼表】{{ $page['section_name'] }}</div>
                    <div class="header-sub">
                        @if($page['parent_section_name'])
                            統括班: {{ $page['parent_section_name'] }}@if($page['parent_lead_name'])（班長: {{ $page['parent_lead_name'] }}）@endif ／
                        @endif
                        @if(!empty($page['meeting_point']))
                            集合場所: {{ $page['meeting_point'] }} ／
                        @endif
                        {{ $edition?->name ?? '担当班点呼表' }}
                    </div>
                </td>
                <td class="header-right">
                    <div>対象日: {{ $targetDate?->format('Y年n月j日') ?? '　　年　月　日' }}</div>
                    <div>出力日時: {{ $generatedAt }}</div>
                </td>
            </tr>
        </table>

        <table class="meta-box">
            <tr>
                <td>
                    <div class="meta-label">対象班名</div>
                    <div class="meta-value">{{ $page['section_name'] }}</div>
                </td>
                <td>
                    <div class="meta-label">{{ $page['lead_role_label'] }}</div>
                    <div class="meta-value">{{ $page['lead_name'] ?? '未設定' }}</div>
                </td>
                <td>
                    <div class="meta-label">配置人数（リーダー含む）</div>
                    <div class="meta-value">{{ $page['member_count'] }} 名</div>
                </td>
                <td class="meta-last">
                    <div class="meta-label">点呼実施日（記入）</div>
                    <div class="meta-value">　　月　　日</div>
                </td>
            </tr>
        </table>

        <table class="write-box-table">
            <tr>
                <td>点呼時刻：　　 ： 　　</td>
                <td>出席：　　 名</td>
                <td>遅刻・欠席：　　 名</td>
                <td class="write-last">確認者：　　　　　　</td>
            </tr>
        </table>

        <table class="roll-call-table">
            <thead>
                <tr>
                    <th class="col-no">No.</th>
                    <th class="col-role">役割</th>
                    <th class="col-name">氏名 / フリガナ</th>
                    <th class="col-affiliation">所属</th>
                    <th class="col-attribute">属性</th>
                    <th class="col-check">点呼チェック</th>
                    <th class="col-time">到着時刻</th>
                    <th class="col-notes">備考・連絡メモ</th>
                </tr>
            </thead>
            <tbody>
                @forelse($page['members'] as $entry)
                    @php
                        /** @var \App\Models\Staff $staffMember */
                        $staffMember = $entry['staff'];
                    @endphp
                    <tr class="{{ $entry['is_lead'] ? 'lead-row' : '' }}">
                        <td class="td-center">{{ $loop->iteration }}</td>
                        <td class="td-center">
                            <span class="{{ $entry['is_lead'] ? 'role-badge-lead' : 'role-badge-fixed' }}">
                                {{ $entry['role_label'] }}
                            </span>
                        </td>
                        <td>
                            <div class="staff-name">{{ $staffMember->name }}</div>
                            @if($staffMember->kana)
                                <div class="staff-kana">{{ $staffMember->kana }}</div>
                            @endif
                        </td>
                        <td>{{ $staffMember->affiliation ?: '—' }}</td>
                        <td class="td-center">{{ $staffMember->presenter()->attributeLabel() }}</td>
                        <td class="check-cell">□ 到着　□ 遅刻　□ 欠席</td>
                        <td class="time-cell">　 ： 　</td>
                        <td></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="empty-notice">
                            メンバーが登録されていません。必要に応じて下欄に手書きで追記してください。
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="section-heading">当日追加・応援受入メンバー記入欄</div>
        <table class="roll-call-table">
            <thead>
                <tr>
                    <th class="col-no">No.</th>
                    <th class="col-role">区分</th>
                    <th class="col-name">氏名</th>
                    <th class="col-affiliation">所属 / 派遣元</th>
                    <th class="col-attribute">確認</th>
                    <th class="col-check">点呼チェック</th>
                    <th class="col-time">合流時刻</th>
                    <th class="col-notes">備考・担当メモ</th>
                </tr>
            </thead>
            <tbody>
                @for($r = 1; $r <= $page['blank_rows']; $r++)
                    <tr class="blank-row">
                        <td class="td-center">{{ $r }}</td>
                        <td class="td-center">応援/追加</td>
                        <td></td>
                        <td></td>
                        <td class="td-center">□</td>
                        <td class="check-cell">□ 到着　□ 帰任</td>
                        <td class="time-cell">　 ： 　</td>
                        <td></td>
                    </tr>
                @endfor
            </tbody>
        </table>

        <div class="footer-note">
            ※ 各班長は現場にて点呼結果を直接記入し、欠員・遅刻がある場合は本部へ要請・連絡してください。
        </div>
    </div>
@empty
    <div class="section-page last-page">
        <table class="header-table">
            <tr>
                <td class="header-left">
                    <div class="header-title">【現場点呼表】</div>
                </td>
                <td class="header-right">出力日時: {{ $generatedAt }}</td>
            </tr>
        </table>
        <p class="empty-notice">出力対象の担当班が登録されていません。</p>
    </div>
@endforelse
</body>
</html>
