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
            font-weight: 500;
            font-style: normal;
        }
        @font-face {
            font-family: 'JapaneseFont';
            src: url('{{ $japaneseFontPath }}') format('truetype');
            font-weight: 600;
            font-style: normal;
        }
        @font-face {
            font-family: 'JapaneseFont';
            src: url('{{ $japaneseFontPath }}') format('truetype');
            font-weight: 700;
            font-style: normal;
        }
        @font-face {
            font-family: 'JapaneseFont';
            src: url('{{ $japaneseFontPath }}') format('truetype');
            font-weight: 800;
            font-style: normal;
        }
        @font-face {
            font-family: 'JapaneseFont';
            src: url('{{ $japaneseFontPath }}') format('truetype');
            font-weight: 900;
            font-style: normal;
        }
        @page {
            size: A4 landscape;
            margin: 8mm 10mm;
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
        .header-table {
            width: 100%;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 5px;
            margin-bottom: 8px;
        }
        .header-title {
            font-size: 14px;
            font-weight: bold;
            color: #0f172a;
        }
        .header-meta {
            font-size: 8.5px;
            color: #475569;
            margin-top: 2px;
        }
        .header-stats {
            text-align: right;
            font-size: 9px;
            color: #334155;
            vertical-align: bottom;
        }
        .stat-badge {
            display: inline-block;
            background-color: #f1f5f9;
            border: 1px solid #cbd5e1;
            padding: 2px 6px;
            border-radius: 3px;
            font-weight: bold;
            margin-left: 4px;
        }
        .assignment-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.5px;
        }
        .assignment-table th {
            background-color: #f1f5f9;
            border: 1px solid #cbd5e1;
            padding: 4px 6px;
            text-align: left;
            font-weight: bold;
            color: #1e293b;
        }
        .assignment-table td {
            border: 1px solid #cbd5e1;
            padding: 4px 6px;
            vertical-align: top;
        }
        .row-child {
            background-color: #fafafa;
        }
        .col-no {
            width: 6%;
            text-align: center;
            font-weight: bold;
            white-space: nowrap;
        }
        .col-section {
            width: 22%;
        }
        .col-lead {
            width: 13%;
        }
        .col-fixed {
            width: 31%;
        }
        .col-dispatch {
            width: 16%;
        }
        .col-notes {
            width: 12%;
            color: #475569;
            font-size: 8px;
        }
        .section-name {
            font-weight: bold;
            font-size: 9.5px;
            color: #0f172a;
        }
        .child-prefix {
            color: #64748b;
            margin-right: 3px;
        }
        .badge-hq {
            display: inline-block;
            background-color: #4f46e5;
            color: #ffffff;
            font-size: 7.5px;
            font-weight: bold;
            padding: 0.5px 4px;
            border-radius: 3px;
            margin-left: 3px;
        }
        .badge-type {
            display: inline-block;
            background-color: #f1f5f9;
            border: 0.6px solid #cbd5e1;
            color: #334155;
            font-size: 7.5px;
            padding: 0.5px 4px;
            border-radius: 3px;
            margin-top: 2px;
        }
        .staff-tag {
            display: inline-block;
            background-color: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 3px;
            padding: 1px 4px;
            margin: 1px 2px 1px 0;
            font-size: 8px;
            white-space: nowrap;
        }
        .staff-tag-away {
            background-color: #fffbeb;
            border-color: #fcd34d;
            color: #92400e;
        }
        .dispatch-tag {
            display: inline-block;
            background-color: #eef2ff;
            border: 1px solid #c7d2fe;
            color: #3730a3;
            border-radius: 3px;
            padding: 1px 4px;
            margin: 1px 2px 1px 0;
            font-size: 8px;
        }
        .muted-note {
            color: #94a3b8;
            font-size: 8px;
        }
        .empty-notice {
            text-align: center;
            padding: 28px;
            color: #64748b;
        }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <td>
                <div class="header-title">まつり運行 班別人員配置・応援一覧表</div>
                <div class="header-meta">
                    開催回次: <strong>{{ $edition->name }}</strong> ｜
                    @if($targetDate)
                        対象日: <strong>{{ $targetDate->format('Y年m月d日') }}</strong> ｜
                    @endif
                    出力日時: {{ now()->format('Y/m/d H:i') }}
                </div>
            </td>
            <td class="header-stats">
                <span class="stat-badge">担当班: {{ $totalSectionsCount }}班</span>
                <span class="stat-badge">固定配置: {{ $totalUniqueStaffCount }}名</span>
                <span class="stat-badge">本部応援中: {{ $activeDispatchesCount }}名</span>
            </td>
        </tr>
    </table>

    @if(empty($rows))
        <div class="empty-notice">
            担当班が未登録です。「担当班設定」より担当班を登録してください。
        </div>
    @else
        <table class="assignment-table">
            <thead>
                <tr>
                    <th class="col-no">No.</th>
                    <th class="col-section">担当班・区分</th>
                    <th class="col-lead">班長 / 主担当</th>
                    <th class="col-fixed">メンバー（出欠 [ ] / 区分）</th>
                    <th class="col-dispatch">一時応援・派遣</th>
                    <th class="col-notes">運用メモ</th>
                </tr>
            </thead>
            <tbody>
                @foreach($rows as $row)
                    @php
                        /** @var \App\Models\EditionSection $section */
                        $section = $row['section'];
                        $isChild = $row['is_child'];
                        $memberAssignments = $row['member_assignments'];
                        $incomingDispatches = $row['incoming_dispatches'];
                        $outgoingDispatches = $row['outgoing_dispatches'];
                    @endphp
                    <tr class="{{ $isChild ? 'row-child' : '' }}">
                        <td class="col-no">{{ $row['order_label'] }}</td>
                        <td class="col-section">
                            <div class="section-name">
                                @if($isChild)
                                    <span class="child-prefix">└</span>
                                @endif
                                {{ $section->section?->name ?? $section->name }}
                                @if($section->isHeadquarters())
                                    <span class="badge-hq">本部</span>
                                @endif
                            </div>
                            <div>
                                <span class="badge-type">{{ $section->isTimeSlot() ? '時間割班' : '終日班' }}</span>
                            </div>
                        </td>
                        <td class="col-lead">
                            <div style="font-size: 7.5px; color: #64748b;">{{ $section->leadRoleLabel() }}</div>
                            <strong>{{ $section->leadStaff?->name ?: '未設定' }}</strong>
                        </td>
                        <td class="col-fixed">
                            @if($memberAssignments->isEmpty())
                                <span class="muted-note">（メンバー未配置）</span>
                            @else
                                @foreach($memberAssignments as $assignment)
                                    @php
                                        $member = $assignment->staff;
                                        if (! $member) {
                                            continue;
                                        }
                                        $isDispatchedOut = in_array($member->id, $activeDispatchedStaffIds, true);
                                        $roleTags = [];
                                        if ($assignment->isDayOf()) {
                                            $roleTags[] = '当日';
                                        }
                                        if (! $section->isHeadquarters() && $assignment->isFixed()) {
                                            $roleTags[] = '固定';
                                        }
                                        $roleSuffix = $roleTags !== [] ? ' ['.implode('/', $roleTags).']' : '';
                                    @endphp
                                    <span class="staff-tag {{ $isDispatchedOut ? 'staff-tag-away' : '' }}">
                                        [ ] {{ $member->name }}{{ $roleSuffix }}{{ $isDispatchedOut ? ' (応援中)' : '' }}
                                    </span>
                                @endforeach
                            @endif
                        </td>
                        <td class="col-dispatch">
                            @if($incomingDispatches->isNotEmpty())
                                <div style="font-size: 7.5px; color: #4338ca; font-weight: bold; margin-bottom: 1px;">受入応援:</div>
                                @foreach($incomingDispatches as $dispatch)
                                    <span class="dispatch-tag">
                                        [ ] {{ $dispatch->staff?->name }}（{{ $dispatch->sourceSection?->name ?? '本部' }}）
                                        @if($dispatch->targetTaskGroup)
                                            /{{ $dispatch->targetTaskGroup->name }}
                                        @endif
                                    </span>
                                @endforeach
                            @endif
                            @if($outgoingDispatches->isNotEmpty())
                                <div style="font-size: 7.5px; color: #92400e; font-weight: bold; margin-top: 2px;">派遣中:</div>
                                @foreach($outgoingDispatches as $dispatch)
                                    <div style="font-size: 7.5px; color: #92400e;">
                                        ・{{ $dispatch->staff?->name }} → {{ $dispatch->targetSection?->name }}
                                    </div>
                                @endforeach
                            @endif
                            @if($incomingDispatches->isEmpty() && $outgoingDispatches->isEmpty())
                                <span class="muted-note">-</span>
                            @endif
                        </td>
                        <td class="col-notes">
                            {{ $section->notes ?: 'ー' }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</body>
</html>
