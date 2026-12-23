<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }}</title>
    <link rel="stylesheet" href="{{ asset('css/print-assignments.css') }}">
    <script src="{{ asset('js/print-helper.js') }}" defer></script>
</head>
<body>
    <div class="no-print">
        <div>
            <a href="{{ route('assignments.index', array_filter(['festival_edition_id' => $edition->id, 'date' => $targetDate?->toDateString()])) }}" class="btn-back">← 班別配置・応援一覧に戻る</a>
            <h2 class="page-title">{{ $title }}</h2>
        </div>
        <div class="action-buttons">
            <a href="{{ route('assignments.print', array_filter(['festival_edition_id' => $edition->id, 'date' => $targetDate?->toDateString()])) }}" class="btn-print btn-download">
                📄 PDFをダウンロード (A4横)
            </a>
            <button type="button" data-action="print" class="btn-print btn-browser-print">
                🖨️ ブラウザ印刷
            </button>
        </div>
    </div>

    <div class="sheet">
        <div class="sheet-header">
            <div class="header-title-area">
                <h1>まつり運行 班別人員配置・応援一覧表</h1>
                <div class="header-meta">
                    開催回次: <strong>{{ $edition->name }}</strong> ｜
                    @if($targetDate)
                        対象日: <strong>{{ $targetDate->format('Y年m月d日') }}</strong> ｜
                    @endif
                    出力日時: {{ now()->format('Y/m/d H:i') }}
                </div>
            </div>
            <div class="header-stats">
                <span class="stat-badge">担当班: <strong>{{ $totalSectionsCount }}班</strong></span>
                <span class="stat-badge">固定配置: <strong>{{ $totalUniqueStaffCount }}名</strong></span>
                <span class="stat-badge">応援派遣中: <strong>{{ $activeDispatchesCount }}名</strong></span>
            </div>
        </div>

        @if(empty($rows))
            <div class="empty-notice">
                担当班が登録されていません。
            </div>
        @else
            <table class="assignment-table">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>担当班・区分</th>
                        <th>班長 / 主担当</th>
                        <th>メンバー（出欠 [ ] / 区分）</th>
                        <th>一時応援・派遣</th>
                        <th>運用メモ</th>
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
                        <tr>
                            <td>{{ $row['order_label'] }}</td>
                            <td>
                                <strong>{{ $isChild ? '└ ' : '' }}{{ $section->section?->name ?? $section->name }}</strong>
                                @if($section->isHeadquarters())
                                    <span>[本部]</span>
                                @endif
                                <div>{{ $section->isTimeSlot() ? '時間割班' : '終日班' }}</div>
                            </td>
                            <td>
                                <div>{{ $section->leadRoleLabel() }}: <strong>{{ $section->leadStaff?->name ?: '未設定' }}</strong></div>
                            </td>
                            <td>
                                @forelse($memberAssignments as $assignment)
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
                                    <span class="staff-chip">
                                        <span class="check-box"></span>
                                        <strong>{{ $member->name }}</strong>{{ $roleSuffix }}{{ $isDispatchedOut ? '（応援中）' : '' }}
                                    </span>
                                @empty
                                    <span>（メンバー未配置）</span>
                                @endforelse
                            </td>
                            <td>
                                @foreach($incomingDispatches as $dispatch)
                                    <span class="staff-chip">
                                        [応援受入] <strong>{{ $dispatch->staff?->name }}</strong>（{{ $dispatch->sourceSection?->name ?? '本部' }}）
                                        @if($dispatch->targetTaskGroup)
                                            / {{ $dispatch->targetTaskGroup->name }}
                                        @endif
                                    </span>
                                @endforeach
                                @foreach($outgoingDispatches as $dispatch)
                                    <div>
                                        [応援派遣] {{ $dispatch->staff?->name }} → {{ $dispatch->targetSection?->name }}
                                    </div>
                                @endforeach
                                @if($incomingDispatches->isEmpty() && $outgoingDispatches->isEmpty())
                                    <span>-</span>
                                @endif
                            </td>
                            <td class="col-notes">
                                {{ $section->notes ?: '-' }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</body>
</html>
