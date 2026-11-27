<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>ござ市 出店許可証 一括出力</title>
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
        body, table, th, td, h1, h2, h3, div, span, strong, b, p, ul, li {
            font-family: 'JapaneseFont', sans-serif !important;
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            color: #0f172a;
            font-size: 9pt;
            line-height: 1.45;
        }
        .permit-card {
            border: 1.5pt solid #1e293b;
            padding: 12pt 14pt;
            margin-bottom: 14pt;
            page-break-inside: avoid;
            background-color: #ffffff;
        }
        .permit-header {
            width: 100%;
            border-bottom: 1pt solid #94a3b8;
            padding-bottom: 6pt;
            margin-bottom: 8pt;
        }
        .permit-header th.col-title { width: 70%; text-align: left; vertical-align: middle; }
        .permit-header th.col-code { width: 30%; text-align: right; vertical-align: middle; }
        .permit-title {
            font-size: 13pt;
            font-weight: bold;
            color: #0f172a;
        }
        .permit-edition {
            font-size: 8.5pt;
            color: #475569;
        }
        .booth-code-box {
            display: inline-block;
            border: 2pt solid #b91c1c;
            background-color: #fef2f2;
            color: #991b1b;
            font-size: 18pt;
            font-weight: bold;
            padding: 2pt 10pt;
        }
        .detail-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8pt;
        }
        .detail-table th,
        .detail-table td {
            border: 0.75pt solid #cbd5e1;
            padding: 5pt 7pt;
            text-align: left;
            font-size: 9pt;
        }
        .detail-table th.col-label {
            width: 22%;
            background-color: #f1f5f9;
            font-weight: bold;
            color: #334155;
        }
        .detail-table td.col-value {
            width: 78%;
        }
        .vendor-name {
            font-size: 12pt;
            font-weight: bold;
            color: #0f172a;
        }
        .rules-box {
            background-color: #f8fafc;
            border: 0.75pt solid #cbd5e1;
            padding: 6pt 8pt;
            font-size: 7.5pt;
            color: #334155;
        }
        .issuer-line {
            margin-top: 6pt;
            text-align: right;
            font-size: 8pt;
            color: #475569;
        }
    </style>
</head>
<body>
    @forelse($boothItems as $item)
        @php
            $app = $item->gozaApplication;
            $vendorName = $item->presenter()->displayName();
        @endphp
        <div class="permit-card">
            <table class="permit-header">
                <tr>
                    <th class="col-title">
                        <div class="permit-title">保土ヶ谷宿場まつり ござ市 出店許可証</div>
                        <div class="permit-edition">{{ $edition?->name ?? 'ござ市' }} ／ 対象運行日: {{ $timetable->target_date?->format('Y年m月d日') ?? $timetable->name }}</div>
                    </th>
                    <th class="col-code">
                        <span class="booth-code-box">{{ $item->code }}</span>
                    </th>
                </tr>
            </table>

            <table class="detail-table">
                <tr>
                    <th class="col-label">屋号・出店者名</th>
                    <td class="col-value"><span class="vendor-name">{{ $vendorName }}</span></td>
                </tr>
                <tr>
                    <th class="col-label">申込番号 / 区分</th>
                    <td class="col-value">{{ $app?->application_code ?? '—' }} ／ {{ $app?->presenter()->boothSummaryText() ?? $item->presenter()->typeLabel() }}</td>
                </tr>
                <tr>
                    <th class="col-label">配置エリア・場所</th>
                    <td class="col-value">{{ $item->area?->name ?? '通り' }}{{ $item->location_description ? '（' . $item->location_description . '）' : '' }}</td>
                </tr>
                <tr>
                    <th class="col-label">販売・出展品目</th>
                    <td class="col-value">{{ $app?->items_summary ?: ($item->notes ?: '申込内容の通り') }}</td>
                </tr>
                <tr>
                    <th class="col-label">火気・安全設定</th>
                    <td class="col-value">
                        {{ $app?->fire_usage_type_enum->shortLabel() ?? '—' }}
                        @if($item->extinguisherAllocation)
                            ／ 消火器番号: <strong>{{ $item->extinguisherAllocation->extinguisher_code }}</strong>（10:00〜11:00巡回時に持参配布）
                        @endif
                    </td>
                </tr>
            </table>

            <div class="rules-box">
                <strong>【会場遵守事項（当日見やすい位置に必ず掲示してください）】</strong>
                (1) 指定コマ枠線内を厳守し、通行路への商品・看板ハミ出し禁止 ／
                (2) テント設営時はウエイト固定必須・終了時の貸出資機材は1日目17:00以降に一旦本陣へ返却 ／
                (3) 発生したゴミは原則持ち帰り、拡声器・無断荷置きを禁止します。
            </div>
            <div class="issuer-line">発行日: {{ $generatedAt }} ／ 宿場まつり実行委員会 ござ市担当</div>
        </div>
    @empty
        <div class="permit-card">
            <div class="permit-title">保土ヶ谷宿場まつり ござ市 出店許可証</div>
            <p>現在、確定申込（approved）に紐づくブース配置がありません。</p>
        </div>
    @endforelse
</body>
</html>
