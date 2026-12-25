<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>ござ市 申込一覧表（ブース・設備登録用）</title>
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
            font-size: 7.4pt;
            line-height: 1.3;
        }
        .header-table {
            width: 100%;
            border-bottom: 1.5pt solid #0f172a;
            padding-bottom: 4pt;
            margin-bottom: 6pt;
        }
        .header-table th.col-left { width: 66%; text-align: left; vertical-align: top; }
        .header-table th.col-right { width: 34%; text-align: right; font-weight: normal; font-size: 7.2pt; color: #334155; vertical-align: top; }
        .title { font-size: 11.5pt; font-weight: bold; color: #0f172a; }
        .subtitle { font-size: 7.8pt; color: #475569; margin-top: 1.5pt; }
        .filter-bar {
            background-color: #f8fafc;
            border: 0.75pt solid #cbd5e1;
            padding: 4pt 6pt;
            margin-bottom: 6pt;
            font-size: 7.3pt;
            color: #334155;
        }
        .section-title {
            font-size: 9pt;
            font-weight: bold;
            color: #0f172a;
            margin-top: 8pt;
            margin-bottom: 4pt;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8pt;
        }
        .data-table th,
        .data-table td {
            border: 0.75pt solid #94a3b8;
            padding: 3pt 4pt;
            vertical-align: top;
            text-align: left;
        }
        .data-table th {
            background-color: #e2e8f0;
            font-weight: bold;
            font-size: 7pt;
            color: #0f172a;
        }
        .data-table th.col-code { width: 9%; }
        .data-table th.col-vendor { width: 15%; }
        .data-table th.col-category { width: 13%; }
        .data-table th.col-items { width: 13%; }
        .data-table th.col-safety { width: 12%; }
        .data-table th.col-equip { width: 16%; }
        .data-table th.col-status { width: 10%; }
        .data-table th.col-memo { width: 12%; }

        .summary-table {
            width: 100%;
            border-collapse: collapse;
            page-break-inside: avoid;
        }
        .summary-table th,
        .summary-table td {
            border: 0.75pt solid #94a3b8;
            padding: 3.5pt 5pt;
            vertical-align: middle;
        }
        .summary-table th {
            background-color: #e0e7ff;
            font-weight: bold;
            font-size: 7.3pt;
            color: #1e3a8a;
            text-align: left;
        }
        .summary-table th.col-sum-name { width: 28%; }
        .summary-table th.col-sum-role { width: 14%; }
        .summary-table th.col-sum-apps { width: 12%; text-align: right; }
        .summary-table th.col-sum-req { width: 16%; text-align: right; }
        .summary-table th.col-sum-phys { width: 16%; text-align: right; }
        .summary-table th.col-sum-bundled { width: 14%; text-align: right; }

        .text-right { text-align: right; }
        .muted { color: #64748b; font-size: 6.8pt; }
        .badge {
            display: inline-block;
            padding: 0.5pt 3pt;
            border: 0.5pt solid #cbd5e1;
            background-color: #f8fafc;
            font-size: 6.6pt;
            font-weight: bold;
        }
        .badge-approved {
            border-color: #10b981;
            background-color: #ecfdf5;
            color: #047857;
        }
        .badge-fire {
            border-color: #f43f5e;
            background-color: #fff1f2;
            color: #be123c;
        }
        .footer-note {
            margin-top: 6pt;
            font-size: 7pt;
            color: #475569;
        }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <th class="col-left">
                <div class="title">ござ市 申込一覧表（ブース・設備登録用）</div>
                <div class="subtitle">
                    対象回次: {{ $edition?->name ?? '全回次' }} ／
                    出力件数: {{ number_format($summary['total_count']) }}件（うち出店決定 {{ number_format($summary['approved_count']) }}件）／
                    合計区画数: {{ number_format($summary['total_booth_units'], 1) }}区画 ／
                    請求合計額: ¥{{ number_format($summary['total_fee_sum']) }}
                </div>
            </th>
            <th class="col-right">
                <div>出力日時: {{ $generatedAt }}</div>
                <div>用途: 審査結果確認・ブース・設備マスター手動登録用</div>
            </th>
        </tr>
    </table>

    <div class="filter-bar">
        <strong>適用中の絞り込み条件:</strong>
        {{ $filterLabels !== [] ? implode(' ／ ', $filterLabels) : '絞り込みなし（全件）' }}
    </div>

    <table class="data-table">
        <thead>
            <tr>
                <th class="col-code">申込番号 / 経路</th>
                <th class="col-vendor">屋号 / 出店者・区分</th>
                <th class="col-category">店舗種類 / 区画数</th>
                <th class="col-items">販売品目 / 詳細</th>
                <th class="col-safety">火気・衛生・条件</th>
                <th class="col-equip">希望貸出機材</th>
                <th class="col-status">審査 / 確認・通知</th>
                <th class="col-memo">ご相談メモ・配置希望</th>
            </tr>
        </thead>
        <tbody>
            @forelse($applications as $app)
                @php
                    /** @var App\Models\GozaApplication $app */
                    $presenter = $app->presenter();
                @endphp
                <tr>
                    <td>
                        <strong>{{ $app->application_code }}</strong>
                        <div class="muted">
                            {{ $app->source_enum->shortLabel() }}
                            @if($app->external_csv_id)
                                (#{{ $app->external_csv_id }})
                            @endif
                        </div>
                        @if($app->applied_at)
                            <div class="muted">{{ $app->applied_at->format('m/d H:i') }}</div>
                        @endif
                    </td>
                    <td>
                        <strong>{{ $app->vendor?->name ?? '（未紐づけ）' }}</strong>
                        <div><span class="badge">{{ $app->member_type_enum->shortLabel() }}</span></div>
                        @if($includeSensitive && ($app->vendor?->contact_person || $app->vendor?->contact))
                            <div class="muted">{{ $app->vendor?->contact_person }} {{ $app->vendor?->contact }}</div>
                        @endif
                    </td>
                    <td>
                        <div>{{ $presenter->boothSummaryText() }}</div>
                        <div class="muted">計 {{ number_format((float) $app->total_booth_units, 1) }}区画 / {{ ($app->hygieneProfile?->food_hygiene_type_enum ?? \App\Enums\Goza\GozaFoodHygieneType::None)->label() }}</div>
                    </td>
                    <td>
                        <div>{{ $app->items_summary ?: '—' }}</div>
                        @if($app->item_details)
                            <div class="muted">{{ $app->item_details }}</div>
                        @endif
                    </td>
                    <td>
                        <div>
                            <span class="badge {{ $app->hygieneProfile?->fire_usage_type === 'fire' ? 'badge-fire' : '' }}">{{ ($app->hygieneProfile?->fire_usage_type_enum ?? \App\Enums\Goza\GozaFireUsageType::None)->shortLabel() }}</span>
                            @if($app->hygieneProfile?->is_own_storefront)
                                <span class="badge">自店前</span>
                            @endif
                            @if($app->hygieneProfile?->has_in_store_handwash)
                                <span class="badge">店内手洗い</span>
                            @endif
                        </div>
                        @if($app->hygieneProfile?->heating_equipment_details)
                            <div class="muted">{{ $app->hygieneProfile->heating_equipment_details }}</div>
                        @endif
                        @if($app->hygieneProfile?->needs_three_side_screen)
                            <div class="muted">三方幕: {{ $app->hygieneProfile->brings_own_screen ? '自前持込' : '要確保' }}</div>
                        @endif
                    </td>
                    <td>
                        @php
                            $requestedEquipments = $app->equipments->filter(static fn ($eq): bool => (int) $eq->requested_qty > 0);
                        @endphp
                        @forelse($requestedEquipments as $eq)
                            @php
                                $packSize = max(1, (int) ($eq->unit_pack_size ?: ($eq->rentalItem?->unit_pack_size ?? 1)));
                                $physQty = (int) $eq->requested_qty * $packSize;
                                $bundled = (int) $eq->bundled_qty;
                            @endphp
                            <div>
                                ・{{ $eq->rentalItem?->name ?? '備品' }} ×{{ $eq->requested_qty }}{{ $eq->unit_label }}
                                @if($packSize > 1)
                                    <span class="muted">(実数{{ $physQty }})</span>
                                @endif
                                @if($bundled > 0)
                                    <span class="muted">[セット込{{ $bundled }}]</span>
                                @endif
                            </div>
                        @empty
                            <span class="muted">なし</span>
                        @endforelse
                    </td>
                    <td>
                        <div>
                            <span class="badge {{ $app->status === 'approved' ? 'badge-approved' : '' }}">{{ $app->status_enum->label() }}</span>
                            @if($app->priority_rank)
                                <span class="badge">優先{{ $app->priority_rank }}</span>
                            @endif
                        </div>
                        <div class="muted">
                            {{ $app->is_confirmed ? '確認済' : '未確認' }} ／ 通知:{{ $app->notification_status_enum->label() }}
                        </div>
                        <div><strong>¥{{ number_format($app->total_fee) }}</strong></div>
                    </td>
                    <td>
                        @if($includeSensitive)
                            {{ $app->consultation_memo ?: '—' }}
                        @else
                            <span class="muted">—</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8">条件に一致するござ市申込データがありません。</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="section-title">希望貸出機材 合計サマリー（抽出対象 {{ number_format($summary['total_count']) }}件）</div>
    <table class="summary-table">
        <thead>
            <tr>
                <th class="col-sum-name">貸出品名</th>
                <th class="col-sum-role">品目役割</th>
                <th class="col-sum-apps">申込件数</th>
                <th class="col-sum-req">申込数量合計</th>
                <th class="col-sum-phys">実数換算合計</th>
                <th class="col-sum-bundled">うちセット込数</th>
            </tr>
        </thead>
        <tbody>
            @forelse($equipmentSummaries as $eqSum)
                <tr>
                    <td><strong>{{ $eqSum['name'] }}</strong></td>
                    <td>{{ $eqSum['role_label'] }}</td>
                    <td class="text-right">{{ number_format($eqSum['application_count']) }}件</td>
                    <td class="text-right">{{ number_format($eqSum['total_requested_qty']) }} {{ $eqSum['unit_label'] }}</td>
                    <td class="text-right"><strong>{{ number_format($eqSum['total_physical_qty']) }}</strong>（{{ $eqSum['unit_pack_size'] }}換算）</td>
                    <td class="text-right">{{ number_format($eqSum['total_bundled_qty']) }} {{ $eqSum['unit_label'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6">抽出対象の申込に希望貸出機材はありません。</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer-note">
        ※ ござ市申込の希望機材はブース・設備マスターへ自動連携されません。本一覧を参照のうえ、ブース・設備マスターで使用資機材を手動登録してください。
    </div>
</body>
</html>
