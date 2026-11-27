<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>消防署共有用 火気使用ブース・消火器配置一覧</title>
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
            font-size: 8pt;
            line-height: 1.35;
        }
        .header-table {
            width: 100%;
            border-bottom: 1.5pt solid #991b1b;
            padding-bottom: 4pt;
            margin-bottom: 8pt;
        }
        .header-table th.col-left { width: 68%; text-align: left; }
        .header-table th.col-right { width: 32%; text-align: right; font-weight: normal; font-size: 7.5pt; color: #334155; }
        .title { font-size: 12pt; font-weight: bold; color: #7f1d1d; }
        .subtitle { font-size: 8pt; color: #475569; }
        .section-title {
            font-size: 9.5pt;
            font-weight: bold;
            background-color: #fef2f2;
            border-left: 3pt solid #b91c1c;
            padding: 3pt 6pt;
            margin: 8pt 0 4pt;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8pt;
        }
        .data-table th,
        .data-table td {
            border: 0.75pt solid #94a3b8;
            padding: 4pt 5pt;
            vertical-align: top;
            text-align: left;
        }
        .data-table th {
            background-color: #e2e8f0;
            font-weight: bold;
            font-size: 7.5pt;
        }
        .data-table th.col-ex-code { width: 10%; }
        .data-table th.col-ex-type { width: 18%; }
        .data-table th.col-ex-booths { width: 34%; }
        .data-table th.col-ex-equip { width: 22%; }
        .data-table th.col-ex-notes { width: 16%; }
        .data-table th.col-excl-code { width: 10%; }
        .data-table th.col-excl-vendor { width: 24%; }
        .data-table th.col-excl-area { width: 18%; }
        .data-table th.col-excl-reason { width: 48%; }
        .policy-box {
            border: 0.75pt solid #cbd5e1;
            background-color: #f8fafc;
            padding: 5pt 8pt;
            font-size: 7.5pt;
            margin-bottom: 6pt;
        }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <th class="col-left">
                <div class="title">消防署共有用 火気使用ブース・消火器配布計画一覧（ござ市）</div>
                <div class="subtitle">{{ $edition?->name ?? 'ござ市' }} ／ 対象運行日: {{ $timetable->target_date?->format('Y年m月d日') ?? $timetable->name }}（必要消火器: {{ $summary['total_extinguishers'] }}本）</div>
            </th>
            <th class="col-right">
                <div>出力日時: {{ $generatedAt }}</div>
                <div>単独: {{ $summary['single_count'] }}本 ／ 隣接共用: {{ $summary['shared_pair_count'] }}組</div>
            </th>
        </tr>
    </table>

    <div class="policy-box">
        <strong>配布・設置運用方針:</strong>
        実行委員が <strong>10:00〜11:00の設営安全確認巡回時</strong> に対象ブースへ消火器を直接持参し設置確認のうえ配布します（終了後 17:00以降に回収）。
        商店街自店前出店は店舗備え付け消火器を使用し、電気調理機器のみ（かき氷等）のブースは対象外として管理しています。
    </div>

    <div class="section-title">1. 消火器配置計画一覧（全 {{ $allocations->count() }} 本）</div>
    <table class="data-table">
        <thead>
            <tr>
                <th class="col-ex-code">消火器番号</th>
                <th class="col-ex-type">配置方式</th>
                <th class="col-ex-booths">対象ブース・エリア・屋号</th>
                <th class="col-ex-equip">使用熱源・加熱機器詳細</th>
                <th class="col-ex-notes">設置場所メモ</th>
            </tr>
        </thead>
        <tbody>
            @forelse($allocations as $alloc)
                <tr>
                    <td><strong>{{ $alloc->extinguisher_code }}</strong></td>
                    <td>{{ $alloc->allocation_type_enum->label() }}</td>
                    <td>
                        @foreach($alloc->layoutItems as $item)
                            <div>[{{ $item->code }}] {{ $item->presenter()->displayName() }} ({{ $item->area?->name ?? '通り' }})</div>
                        @endforeach
                    </td>
                    <td>
                        @foreach($alloc->layoutItems as $item)
                            <div>{{ $item->code }}: {{ $item->gozaApplication?->heating_equipment_details ?: '火気機器使用（詳細メモ通り）' }}</div>
                        @endforeach
                    </td>
                    <td>{{ $alloc->notes ?: '各ブース前見やすい位置' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5">消火器配布計画データがありません。</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="section-title">2. 配布対象外ブース参考一覧（電気調理のみ・自店前消火器保有等）</div>
    <table class="data-table">
        <thead>
            <tr>
                <th class="col-excl-code">コマ番号</th>
                <th class="col-excl-vendor">屋号・出店者</th>
                <th class="col-excl-area">エリア</th>
                <th class="col-excl-reason">対象外理由</th>
            </tr>
        </thead>
        <tbody>
            @forelse($excludedItems as $ex)
                <tr>
                    <td><strong>{{ $ex['item']->code }}</strong></td>
                    <td>{{ $ex['item']->presenter()->displayName() }}</td>
                    <td>{{ $ex['item']->area?->name ?? '通り' }}</td>
                    <td>{{ $ex['reason'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4">該当データはありません。</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
