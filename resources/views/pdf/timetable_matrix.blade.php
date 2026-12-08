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
        @page {
            size: A4 landscape;
            margin: 18mm 12mm 10mm 12mm;
        }
        body, table, th, td, h1, div, span, strong, b, p {
            font-family: 'JapaneseFont', sans-serif !important;
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            color: #0f172a;
            font-size: 7.5pt;
            line-height: 1.2;
            background-color: #ffffff;
        }
        .header-area {
            position: fixed;
            top: -13mm;
            left: 0;
            right: 0;
            height: 10mm;
            margin-bottom: 0;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
        }
        .header-title {
            font-size: 13pt;
            font-weight: bold;
            color: #0f172a;
            letter-spacing: 0.5px;
        }
        .header-meta {
            font-size: 8pt;
            color: #475569;
            text-align: right;
            vertical-align: bottom;
        }

        /* テーブルコンテナ */
        .matrix-wrapper {
            width: 100%;
            background-color: #ffffff;
        }

        table.matrix-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            border: 1.5px solid #1e293b;
        }

        table.matrix-table thead {
            display: table-header-group;
        }

        table.matrix-table tbody {
            display: table-row-group;
        }

        table.matrix-table tr {
            page-break-inside: avoid;
        }

        /* 共通ヘッダー・セル罫線 */
        table.matrix-table th,
        table.matrix-table td {
            border-right: 1px solid #334155;
            border-bottom: 1px solid #334155;
            padding: 4px 5px;
            overflow: hidden;
            word-wrap: break-word;
            word-break: break-all;
        }

        /* テーブルヘッダー */
        table.matrix-table thead tr {
            border-top: 1.5px solid #1e293b;
            border-bottom: 2px solid #1e293b;
        }
        table.matrix-table th {
            border-top: 1.5px solid #1e293b;
            font-weight: bold;
            font-size: 7.5pt;
            vertical-align: middle;
            height: 24px;
            padding: 4px 6px;
        }

        /* 管理系列ヘッダー（時間・道路・まつり: スレートグレー） */
        .th-control {
            background-color: #f1f5f9;
            color: #0f172a;
            text-align: center;
            padding-left: 1px;
            padding-right: 1px;
            white-space: nowrap;
        }

        /* 担当班列ヘッダー（オフホワイト・左寄せ） */
        .th-lane {
            background-color: #f8fafc;
            text-align: left;
            padding-left: 6px;
            padding-right: 6px;
        }
        .th-group {
            background-color: #eef2ff;
            text-align: center;
            padding: 3px 6px;
            border-bottom: 1px solid #334155 !important;
        }
        .th-aggregate {
            background-color: #fffbeb;
        }
        .task-source-lane-badge {
            display: inline-block;
            font-size: 6.3pt;
            font-weight: bold;
            color: #1e293b;
            background-color: #fef3c7;
            border: 0.6px solid #fcd34d;
            padding: 0.5px 3.5px;
            border-radius: 2.5px;
            margin-bottom: 2px;
        }
        .lane-header-title {
            font-size: 7.8pt;
            font-weight: bold;
            color: #0f172a;
        }
        .lane-header-lead {
            font-size: 7.2pt;
            color: #4338ca;
            font-weight: bold;
            margin-left: 2px;
        }
        .lane-header-icon {
            display: inline-block;
            margin-right: 2px;
            font-size: 8pt;
        }

        /* 列幅（固定％指定によりDomPDFのtable-layout: fixed環境下でも最小幅を維持し、担当班列を最大化） */
        .col-time {
            width: 5.0%;
        }
        .col-road {
            width: 5.5%;
        }
        .col-festival {
            width: 5.0%;
        }
        .col-boundary {
            border-right: 2px solid #1e293b !important;
        }

        /* 時間セル */
        .cell-time {
            text-align: center;
            vertical-align: middle;
            font-weight: bold;
            font-size: 7.8pt;
            color: #0f172a;
            background-color: #ffffff;
            padding-left: 1px;
            padding-right: 1px;
            white-space: nowrap;
        }

        /* 空セル */
        .cell-empty {
            text-align: center;
            vertical-align: middle;
            color: #cbd5e1;
            font-size: 8pt;
            background-color: #ffffff;
        }

        /* 道路・まつりステータス */
        .cell-road-closed {
            text-align: center;
            vertical-align: middle;
            color: #dc2626;
            background-color: #fee2e2;
            font-weight: bold;
            font-size: 7pt;
            padding-left: 1px;
            padding-right: 1px;
            white-space: nowrap;
        }
        .cell-festival-active {
            text-align: center;
            vertical-align: middle;
            color: #16a34a;
            background-color: #dcfce7;
            font-weight: bold;
            font-size: 7pt;
            padding-left: 1px;
            padding-right: 1px;
            white-space: nowrap;
        }

        /* タスクセル（添付画像のカードデザイン） */
        .cell-task {
            vertical-align: top;
            text-align: left;
            background-color: #ffffff;
            padding: 5px 6px;
        }
        .cell-task-continue {
            vertical-align: top;
            background-color: #ffffff;
            border-top: none !important;
            padding: 0;
        }
        .cell-task-has-next {
            border-bottom: none !important;
        }
        .task-card {
            width: 100%;
        }

        /* タイトル ＋ 人員規模 */
        .task-header {
            margin-bottom: 3px;
        }
        .task-title {
            font-weight: bold;
            color: #0f172a;
            font-size: 7.5pt;
            line-height: 1.2;
        }
        .task-people {
            font-weight: bold;
            color: #4338ca;
            font-size: 7.2pt;
            margin-left: 2px;
        }

        /* 作業内容・箇条書き */
        .task-content {
            margin-top: 3px;
            margin-bottom: 3px;
            padding-left: 5px;
            border-left: 2px solid #cbd5e1;
            color: #334155;
            white-space: pre-line;
            font-size: 6.5pt;
            line-height: 1.2;
        }

        /* 場所情報（赤ピン付き） */
        .task-location-row {
            margin-top: 3px;
            margin-bottom: 3px;
            font-size: 6.8pt;
            color: #64748b;
        }
        .location-pin-icon {
            display: inline-block;
            vertical-align: -1px;
            margin-right: 1px;
        }

        /* ステータスバッジ（充足・不足） */
        .status-badge-satisfied {
            display: inline-block;
            background-color: #dcfce7;
            border: 0.6px solid #86efac;
            color: #15803d;
            font-weight: bold;
            font-size: 6.5pt;
            padding: 0.5px 3.5px;
            border-radius: 3px;
        }
        .status-badge-shortage {
            display: inline-block;
            background-color: #fef3c7;
            border: 0.6px solid #fcd34d;
            color: #92400e;
            font-weight: bold;
            font-size: 6.5pt;
            padding: 0.5px 3.5px;
            border-radius: 3px;
        }

        /* スタッフ名バッジ */
        .staff-badges-container {
            margin-top: 3px;
        }
        .staff-pill {
            display: inline-block;
            background-color: #f1f5f9;
            border: 0.6px solid #e2e8f0;
            color: #334155;
            font-size: 6.5pt;
            padding: 0.5px 3.5px;
            border-radius: 3px;
            margin-right: 2px;
            margin-bottom: 2px;
        }

        /* 最終行の下枠線消去 */
        table.matrix-table tr:last-child > td {
            border-bottom: none;
        }

        /* 並行タスク横並びテーブル（DomPDF用） */
        table.matrix-table td.cell-task table.parallel-tasks-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            border: none;
            margin: 0;
            padding: 0;
        }
        table.matrix-table td.cell-task table.parallel-tasks-table td.parallel-task-col {
            vertical-align: top;
            border: none;
            border-left: 1px dashed #94a3b8;
            padding: 0 0 0 4px;
        }
        table.matrix-table td.cell-task table.parallel-tasks-table td.parallel-task-col-first {
            vertical-align: top;
            border: none;
            padding: 0 4px 0 0;
        }
        .task-time-badge {
            display: inline-block;
            font-size: 6.2pt;
            font-weight: bold;
            color: #4338ca;
            background-color: #eef2ff;
            border: 0.5px solid #c7d2fe;
            padding: 0.5px 3px;
            border-radius: 2px;
            margin-bottom: 2px;
        }
    </style>
</head>
<body>

    <!-- ヘッダー情報 -->
    <div class="header-area">
        <table class="header-table">
            <tr>
                <td class="header-title">
                    {{ $timetable->name }} 進行表
                </td>
                <td class="header-meta">
                    運行日: {{ $timetable->target_date ? $timetable->target_date->format('Y年m月d日') : '-' }}
                    ／ 出力日時: {{ now()->format('Y/m/d H:i') }}
                </td>
            </tr>
        </table>
    </div>

    <!-- テーブルコンテナ（濃紺外枠・角丸） -->
    <div class="matrix-wrapper">
        <table class="matrix-table">
            <thead>
                @if($hasTwoTierHeader)
                <tr>
                    <th rowspan="2" class="col-time th-control {{ !$hasRoad && !$hasFestival ? 'col-boundary' : '' }}">時間</th>
                    @if($hasRoad)
                        <th rowspan="2" class="col-road th-control {{ !$hasFestival ? 'col-boundary' : '' }}">道路</th>
                    @endif
                    @if($hasFestival)
                        <th rowspan="2" class="col-festival th-control col-boundary">まつり</th>
                    @endif
                    @foreach($groupHeaders as $group)
                        @if($group['has_group_span'])
                            <th colspan="{{ $group['colspan'] }}" class="th-group">
                                <span class="lane-header-icon">{{ $group['matrix_icon'] }}</span>
                                <span class="lane-header-title">{{ $group['title'] }}</span>
                                @if($group['pdf_lead_suffix'] !== '')
                                    <span class="lane-header-lead">{{ $group['pdf_lead_suffix'] }}</span>
                                @endif
                            </th>
                        @else
                            @php $singleCol = $group['columns'][0]; @endphp
                            <th rowspan="2" class="th-lane {{ $singleCol->isAggregateColumn() ? 'th-aggregate' : '' }}">
                                <span class="lane-header-icon">{{ $singleCol->matrixIcon }}</span>
                                <span class="lane-header-title">{{ $singleCol->title }}</span>
                                @if($singleCol->pdfLeadSuffix !== '')
                                    <span class="lane-header-lead">{{ $singleCol->pdfLeadSuffix }}</span>
                                @endif
                            </th>
                        @endif
                    @endforeach
                </tr>
                <tr>
                    @foreach($columns as $column)
                        @if($column->hasGroupSpan)
                            <th class="th-lane {{ $column->isAggregateColumn() ? 'th-aggregate' : '' }}">
                                <span class="lane-header-icon">{{ $column->matrixIcon }}</span>
                                <span class="lane-header-title">{{ $column->title }}</span>
                                @if($column->pdfLeadSuffix !== '')
                                    <span class="lane-header-lead">{{ $column->pdfLeadSuffix }}</span>
                                @endif
                            </th>
                        @endif
                    @endforeach
                </tr>
                @else
                <tr>
                    <th class="col-time th-control {{ !$hasRoad && !$hasFestival ? 'col-boundary' : '' }}">時間</th>
                    @if($hasRoad)
                        <th class="col-road th-control {{ !$hasFestival ? 'col-boundary' : '' }}">道路</th>
                    @endif
                    @if($hasFestival)
                        <th class="col-festival th-control col-boundary">まつり</th>
                    @endif
                    @foreach($columns as $column)
                        <th class="th-lane {{ $column->isAggregateColumn() ? 'th-aggregate' : '' }}">
                            <span class="lane-header-icon">{{ $column->matrixIcon }}</span>
                            <span class="lane-header-title">{{ $column->title }}</span>
                            @if($column->pdfLeadSuffix !== '')
                                <span class="lane-header-lead">{{ $column->pdfLeadSuffix }}</span>
                            @endif
                        </th>
                    @endforeach
                </tr>
                @endif
            </thead>
            <tbody>
                @foreach($timeSlots as $sIdx => $slot)
                <tr>
                    <td class="cell-time">
                        {{ $slot['time'] }}
                    </td>

                    @if($hasRoad)
                    @if($slot['road']['status'] === 'closed')
                        <td class="cell-road-closed">{{ $slot['road']['label'] }}</td>
                    @else
                        <td class="cell-empty">-</td>
                    @endif
                    @endif

                    @if($hasFestival)
                    @if($slot['festival']['status'] === 'active')
                        <td class="cell-festival-active col-boundary">{{ $slot['festival']['label'] }}</td>
                    @else
                        <td class="cell-empty col-boundary">-</td>
                    @endif
                    @endif

                    @foreach($columns as $column)
                        @foreach([$grid[$sIdx][$column->key] ?? ['type' => 'empty']] as $cell)
                        @if($cell['type'] === 'task')
                            @php
                                $cellTasks = $cell['tasks'] ?? collect([$cell['task']]);
                                $isParallel = $cellTasks->count() > 1;
                            @endphp
                            <td class="cell-task {{ ($cell['has_next'] ?? false) ? 'cell-task-has-next' : '' }}">
                                @if($isParallel)
                                    <table class="parallel-tasks-table">
                                        <tr>
                                            @foreach($cellTasks as $pIdx => $task)
                                                <td class="{{ $pIdx === 0 ? 'parallel-task-col-first' : 'parallel-task-col' }}">
                                                    @include('pdf.components.timetable-matrix-task-card', [
                                                        'task' => $task,
                                                        'isParallel' => true,
                                                        'showLaneBadge' => $column->showsLaneBadgeOnTask($task),
                                                    ])
                                                </td>
                                            @endforeach
                                        </tr>
                                    </table>
                                @else
                                    @foreach($cellTasks as $task)
                                        @include('pdf.components.timetable-matrix-task-card', [
                                            'task' => $task,
                                            'isParallel' => false,
                                            'showLaneBadge' => $column->showsLaneBadgeOnTask($task),
                                        ])
                                    @endforeach
                                @endif
                            </td>
                        @elseif($cell['type'] === 'task_continue')
                            <td class="cell-task-continue {{ ($cell['has_next'] ?? false) ? 'cell-task-has-next' : '' }}"></td>
                        @elseif($cell['type'] === 'empty')
                            <td class="cell-empty">-</td>
                        @elseif($cell['type'] === 'skip')
                            <td class="cell-empty">-</td>
                        @endif
                        @endforeach
                    @endforeach
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

</body>
</html>
