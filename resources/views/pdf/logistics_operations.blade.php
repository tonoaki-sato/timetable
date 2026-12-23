<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>搬入出指示書兼現場チェックリスト</title>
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
        body, table, th, td, h1, h2, h3, div, span, strong, b, p {
            font-family: 'JapaneseFont', sans-serif !important;
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            font-family: 'JapaneseFont', sans-serif;
            color: #0f172a;
            font-size: 9pt;
            line-height: 1.35;
        }
        .header-table {
            width: 100%;
            border-bottom: 1.5pt solid #0f172a;
            padding-bottom: 4pt;
            margin-bottom: 8pt;
        }
        .header-title {
            font-size: 13pt;
            font-weight: bold;
            color: #0f172a;
        }
        .filter-tag {
            background-color: #e0e7ff;
            color: #3730a3;
            padding: 1pt 5pt;
            border-radius: 2.5pt;
            font-size: 7.5pt;
            font-weight: bold;
            margin-left: 4pt;
        }
        .header-meta {
            font-size: 7.5pt;
            color: #475569;
            margin-top: 2pt;
        }
        .header-stats {
            text-align: right;
            font-size: 7.5pt;
            color: #334155;
            padding-top: 2pt;
        }
        .stat-badge {
            display: inline-block;
            background-color: #f1f5f9;
            border: 0.75pt solid #cbd5e1;
            padding: 2pt 6pt;
            border-radius: 2.5pt;
            font-weight: bold;
            white-space: nowrap;
        }
        .op-card {
            margin-bottom: 8pt;
            border: 0.75pt solid #cbd5e1;
            page-break-inside: avoid;
        }
        .op-header-table {
            width: 100%;
            border-collapse: collapse;
            background-color: #f8fafc;
            border-bottom: 0.75pt solid #cbd5e1;
        }
        .op-header-table td {
            padding: 4pt 6pt;
            vertical-align: middle;
        }
        .op-time-cell {
            width: 17%;
            font-weight: bold;
            font-size: 8.5pt;
            color: #1e293b;
            white-space: nowrap;
        }
        .op-title-cell {
            width: 58%;
        }
        .op-actor-cell {
            width: 25%;
            text-align: right;
            font-size: 7.5pt;
            color: #334155;
        }
        .op-title {
            font-weight: bold;
            font-size: 9.5pt;
            color: #0f172a;
        }
        .phase-badge {
            display: inline-block;
            background-color: #eef2ff;
            color: #3730a3;
            border: 0.75pt solid #c7d2fe;
            border-radius: 2pt;
            padding: 0.5pt 4pt;
            font-size: 7pt;
            font-weight: bold;
            margin-right: 4pt;
        }
        .witness-badge {
            display: inline-block;
            background-color: #fef2f2;
            color: #b91c1c;
            border: 0.75pt solid #fecaca;
            border-radius: 2pt;
            padding: 0.5pt 4pt;
            font-size: 7pt;
            font-weight: bold;
            margin-left: 3pt;
        }
        .route-row {
            padding: 3.5pt 6pt;
            font-size: 8pt;
            border-bottom: 0.5pt solid #e2e8f0;
            background-color: #ffffff;
        }
        .route-from {
            color: #475569;
        }
        .route-arrow {
            color: #4338ca;
            font-weight: bold;
        }
        .route-to {
            font-weight: bold;
            color: #0f172a;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            font-size: 8pt;
        }
        .items-table th {
            background-color: #f1f5f9;
            border-bottom: 0.5pt solid #cbd5e1;
            border-right: 0.5pt solid #e2e8f0;
            padding: 2.5pt 5pt;
            text-align: left;
            font-size: 7pt;
            color: #334155;
        }
        .items-table td {
            border-bottom: 0.5pt solid #e2e8f0;
            border-right: 0.5pt solid #e2e8f0;
            padding: 2.5pt 5pt;
            vertical-align: middle;
        }
        .items-table th.col-check,
        .items-table td.col-check {
            width: 8%;
            text-align: center;
            font-weight: bold;
        }
        .items-table th.col-name,
        .items-table td.col-name {
            width: 46%;
        }
        .items-table th.col-qty,
        .items-table td.col-qty {
            width: 18%;
        }
        .items-table th.col-note,
        .items-table td.col-note {
            width: 28%;
            border-right: none;
            color: #475569;
            font-size: 7.5pt;
        }
        .notes-box {
            padding: 3pt 6pt;
            font-size: 7.5pt;
            color: #334155;
            background-color: #fffbeb;
            border-top: 0.5pt solid #fde68a;
        }
        .empty-box {
            padding: 18pt;
            text-align: center;
            color: #64748b;
            border: 0.75pt solid #cbd5e1;
        }
        .footer-table {
            width: 100%;
            border-top: 0.75pt solid #cbd5e1;
            padding-top: 4pt;
            margin-top: 8pt;
            font-size: 7.5pt;
            color: #64748b;
        }
        .footer-note {
            width: 56%;
            vertical-align: top;
        }
        .sign-area {
            width: 44%;
            text-align: right;
            color: #334155;
            vertical-align: top;
            white-space: nowrap;
        }
    </style>
</head>
<body>
    @php
        $totalOps = $operations->count();
        $totalItems = $operations->sum(fn ($op) => $op->items->count());
    @endphp

    <table class="header-table">
        <tr>
            <td>
                <div class="header-title">
                    搬入出指示書兼現場チェックリスト
                    @foreach($filterTags as $tag)
                        <span class="filter-tag">[{{ $tag }}]</span>
                    @endforeach
                </div>
                <div class="header-meta">
                    開催回次: <strong>{{ $edition->name }}</strong> ｜
                    本祭日程: <strong>{{ $editionDates['day1'] }} 〜 {{ $editionDates['day2'] }}</strong> ｜
                    出力日時: {{ now()->format('Y/m/d H:i') }}
                </div>
            </td>
        </tr>
        <tr>
            <td class="header-stats">
                <span class="stat-badge">
                    対象作業(便): <strong>{{ $totalOps }}件</strong> ／ 対象品目明細: <strong>{{ $totalItems }}件</strong>
                </span>
            </td>
        </tr>
    </table>

    @forelse($operations as $op)
        @php
            $presenter = $op->presenter();
        @endphp
        <div class="op-card">
            <table class="op-header-table">
                <tr>
                    <td class="op-time-cell">
                        <div>{{ $op->target_date?->format('m/d') ?: '日程未定' }}</div>
                        <div>{{ $presenter->formattedTimeRange() ?: '時刻未定' }}</div>
                    </td>
                    <td class="op-title-cell">
                        <span class="phase-badge">{{ $presenter->phaseShortLabel() }}</span>
                        <span class="op-title">{{ $op->title }}</span>
                        @if($op->witness_required)
                            <span class="witness-badge">[立会必須{{ $op->witnessStaff ? ': ' . $op->witnessStaff->name : '' }}]</span>
                        @endif
                    </td>
                    <td class="op-actor-cell">
                        <div>担当班: <strong>{{ $op->section?->name ?? '指定なし' }}</strong></div>
                        <div>主体: {{ $presenter->operatorShortLabel() }} / {{ $presenter->statusLabel() }}</div>
                    </td>
                </tr>
            </table>

            <div class="route-row">
                <span class="route-from">{{ $presenter->resolvedFromLocation() }}</span>
                <span class="route-arrow"> -&gt; </span>
                <span class="route-to">{{ $presenter->resolvedToLocation() }}</span>
            </div>

            @if($op->items->isNotEmpty())
                <table class="items-table">
                    <thead>
                        <tr>
                            <th class="col-check">確認</th>
                            <th class="col-name">対象機材・荷物</th>
                            <th class="col-qty">数量</th>
                            <th class="col-note">補足メモ</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($op->items as $item)
                            <tr>
                                <td class="col-check">[{{ $item->is_checked ? 'v' : ' ' }}]</td>
                                <td class="col-name"><strong>{{ $item->item_name }}</strong></td>
                                <td class="col-qty">{{ $item->formattedQuantity() ?: '-' }}</td>
                                <td class="col-note">{{ $item->quantity_note ?: '' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            @if(filled($op->notes))
                <div class="notes-box">
                    申し送り: {{ $op->notes }}
                </div>
            @endif
        </div>
    @empty
        <div class="empty-box">
            条件に該当する搬入出作業（便）はありません。
        </div>
    @endforelse

    <table class="footer-table">
        <tr>
            <td class="footer-note">
                注: 駐車場は貸切時間帯以外は一般車両優先となります。貸切開始時刻を確認のうえ搬入してください。
            </td>
            <td class="sign-area">
                総括幹事 確認印: [&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;] &nbsp; 資材担当責任者: [&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;]
            </td>
        </tr>
    </table>
</body>
</html>
