<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>保健所提出用 食品出店者明細一覧</title>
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
            border-bottom: 1.5pt solid #0f172a;
            padding-bottom: 4pt;
            margin-bottom: 8pt;
        }
        .header-table th.col-left { width: 70%; text-align: left; }
        .header-table th.col-right { width: 30%; text-align: right; font-weight: normal; font-size: 7.5pt; color: #334155; }
        .title { font-size: 12pt; font-weight: bold; }
        .subtitle { font-size: 8pt; color: #475569; }
        .data-table {
            width: 100%;
            border-collapse: collapse;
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
        .data-table th.col-code { width: 6%; }
        .data-table th.col-day { width: 6%; }
        .data-table th.col-area { width: 9%; }
        .data-table th.col-vendor { width: 13%; }
        .data-table th.col-hygiene { width: 11%; }
        .data-table th.col-items { width: 15%; }
        .data-table th.col-process { width: 14%; }
        .data-table th.col-manager { width: 11%; }
        .data-table th.col-handwash { width: 8%; }
        .data-table th.col-screen { width: 7%; }
        .mono { font-weight: bold; }
        .note-footer {
            margin-top: 6pt;
            font-size: 7.5pt;
            color: #475569;
        }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <th class="col-left">
                <div class="title">保健所提出用 食品衛生・出店者明細一覧（ござ市）</div>
                <div class="subtitle">{{ $edition?->name ?? 'ござ市' }} ／ 開催期間: {{ $periodLabel }}（全{{ count($foodItems) }}ブース）</div>
            </th>
            <th class="col-right">
                <div>出力日時: {{ $generatedAt }}</div>
                <div>※ A3 1/400 食品衛生配置図（20mサークル図面）と併せて提出</div>
            </th>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th class="col-code">コマ</th>
                <th class="col-day">出店日</th>
                <th class="col-area">エリア</th>
                <th class="col-vendor">屋号・出店者名</th>
                <th class="col-hygiene">衛生取扱区分</th>
                <th class="col-items">提供品目</th>
                <th class="col-process">現地調理・提供工程</th>
                <th class="col-manager">食品取扱責任者</th>
                <th class="col-handwash">手洗い確保</th>
                <th class="col-screen">三方幕</th>
            </tr>
        </thead>
        <tbody>
            @forelse($foodItems as $row)
                <tr>
                    <td class="mono">{{ $row['code'] }}</td>
                    <td>{{ $row['participation_label'] }}</td>
                    <td>{{ $row['area'] }}</td>
                    <td><strong>{{ $row['vendor_name'] }}</strong></td>
                    <td>{{ $row['hygiene_label'] }}</td>
                    <td>{{ $row['items_summary'] }}</td>
                    <td>{{ $row['cooking_notes'] }}</td>
                    <td>{{ $row['food_manager'] }}</td>
                    <td>{{ $row['handwash_status'] }}</td>
                    <td>{{ $row['screen_status'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="10">該当する食品取扱出店者データがありません。</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="note-footer">
        非加熱・電気調理のみ（かき氷等）の現地調理ブースも「現地調理（非火気）」として保健所報告明細に含めています。表示・アレルゲン確認済み店舗のみ掲載。
    </div>
</body>
</html>
