<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>③ 設営確認巡回チェックシート</title>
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
            margin-bottom: 5pt;
        }
        .header-table th.col-left { width: 68%; text-align: left; }
        .header-table th.col-right { width: 32%; text-align: right; font-weight: normal; font-size: 7.3pt; color: #334155; }
        .title { font-size: 12pt; font-weight: bold; }
        .subtitle { font-size: 7.8pt; color: #475569; margin-top: 1pt; }
        .guide-box {
            border: 0.75pt solid #94a3b8;
            background-color: #f8fafc;
            padding: 3.5pt 6pt;
            font-size: 7.2pt;
            margin-bottom: 6pt;
            color: #1e293b;
        }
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
        .data-table th.col-code { width: 10%; }
        .data-table th.col-vendor { width: 24%; }
        .data-table th.col-weight { width: 11%; text-align: center; }
        .data-table th.col-screen { width: 12%; text-align: center; }
        .data-table th.col-permit { width: 11%; text-align: center; }
        .data-table th.col-notes { width: 32%; }
        .chk-box {
            display: inline-block;
            width: 10pt;
            height: 10pt;
            line-height: 10pt;
            border: 0.9pt solid #334155;
            background-color: #ffffff;
            vertical-align: middle;
            margin-right: 4.5pt;
        }
        .chk-box-done {
            display: inline-block;
            width: 11pt;
            height: 10pt;
            line-height: 9.5pt;
            text-align: center;
            font-size: 6.4pt;
            font-weight: bold;
            border: 0.9pt solid #047857;
            color: #047857;
            background-color: #ecfdf5;
            vertical-align: middle;
            margin-right: 4.5pt;
        }
        .chk-label {
            display: inline-block;
            vertical-align: middle;
            line-height: 1.1;
        }
        .chk-label-text {
            vertical-align: baseline;
        }
        .chk-box-muted {
            border-color: #94a3b8;
        }
        .chk-box-solo {
            width: 11pt;
            height: 11pt;
            margin-right: 0;
            vertical-align: middle;
        }
        .check-line {
            margin-bottom: 2.5pt;
            line-height: 1.5;
        }
        .check-sep {
            display: inline-block;
            width: 8pt;
            vertical-align: middle;
        }
        .text-center { text-align: center; }
        .required-tag { color: #b91c1c; font-weight: bold; font-size: 6.8pt; display: block; }
        .muted { color: #94a3b8; font-size: 7pt; }
        .sub-note { font-size: 6.6pt; color: #475569; }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <th class="col-left">
                <div class="title">③ ござ市 設営確認巡回チェックシート</div>
                <div class="subtitle">{{ $edition?->name ?? 'ござ市' }} ／ 運行日: {{ $timetable->target_date?->format('Y年m月d日') ?? $timetable->name }}（対象 {{ count($rows) }} ブース ／ 目安: 10:00〜11:00）</div>
            </th>
            <th class="col-right">
                <div>出力日時: {{ $generatedAt }}</div>
                <div>巡回担当: ____________________</div>
            </th>
        </tr>
    </table>

    <div class="guide-box">
        <strong>運用ガイド:</strong> 設営完了後にウエイト養生・三方幕（★必須店舗）・出店許可証掲示を確認してください。問題のない店舗のシステム入力は不要です。<strong>違反・未設置・指導があった店舗のみ</strong>、事後にシステムの「現場インシデント記録」へ転記してください。
    </div>

    <table class="data-table">
        <thead>
            <tr>
                <th class="col-code">コマ / エリア</th>
                <th class="col-vendor">屋号・出店者 / 区分</th>
                <th class="col-weight">ウエイト養生</th>
                <th class="col-screen">三方幕</th>
                <th class="col-permit">許可証掲示</th>
                <th class="col-notes">指摘・指導・備考（転記□）</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $row)
                @php
                    /** @var App\DTOs\Goza\GozaSetupPatrolSheetRowDTO $row */
                    $app = $row->application;
                @endphp
                <tr>
                    <td>
                        <strong>{{ implode(', ', $row->boothCodes) ?: '未配置' }}</strong>
                        <div class="sub-note">{{ $row->areaName }}</div>
                    </td>
                    <td>
                        <strong>{{ $app->vendor?->name ?? '(名称未設定)' }}</strong>
                        <div class="sub-note">
                            {{ $app->application_code }}
                            @if($app->fire_usage_type_enum->value !== 'none')
                                ／ 火気: {{ $app->fire_usage_type_enum->label() }}
                            @endif
                        </div>
                    </td>
                    <td class="text-center"><span class="chk-box"></span><span class="chk-label"><span class="chk-label-text">OK</span></span></td>
                    <td class="text-center">
                        @if($row->needsScreen)
                            <span class="required-tag">★必須</span>
                            <span><span class="chk-box"></span><span class="chk-label"><span class="chk-label-text">OK</span></span></span>
                        @else
                            <span class="muted">対象外</span>
                        @endif
                    </td>
                    <td class="text-center"><span class="chk-box"></span><span class="chk-label"><span class="chk-label-text">OK</span></span></td>
                    <td><span class="muted"><span class="chk-box chk-box-muted"></span><span class="chk-label"><span class="chk-label-text">転記</span></span></span></td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center">本日の巡回対象ブースはありません。</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
