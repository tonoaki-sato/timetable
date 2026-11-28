<x-layouts.app title="ござ市 貸出備品集計・レンタル発注・搬出連携">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3.5 space-y-4">

        <!-- ページヘッダー -->
        <x-page-header
            title="貸出備品確定集計・発注・搬出連携"
            icon="📦"
            description="確定申込から委員会在庫過不足の購入判定、レンタル発注リスト出力、搬出入計画連携を行います。">
            <x-slot:breadcrumbs>
                <a href="{{ route('goza.applications.index') }}" class="hover:text-indigo-600 transition flex items-center space-x-1 shrink-0">
                    <span>📝</span>
                    <span>ござ市申込台帳</span>
                </a>
                <span class="text-slate-300">/</span>
                <span class="text-slate-700 font-bold truncate">📦 貸出備品集計・発注・搬出</span>
            </x-slot:breadcrumbs>

            <x-slot:actions>
                @if($selectedEdition)
                    <x-ui.button variant="header-action" :href="route('goza.equipments.rental-order.csv', ['festival_edition_id' => $selectedEdition->id])">
                        <span>📄</span>
                        <span>レンタル発注CSV</span>
                    </x-ui.button>
                    <x-ui.button variant="header-action" :href="route('goza.equipments.rental-order.pdf', ['festival_edition_id' => $selectedEdition->id])" target="_blank">
                        <span>🖨️</span>
                        <span>レンタル発注PDF</span>
                    </x-ui.button>
                @endif
                <x-ui.button variant="header-action" :href="route('equipments.index')">
                    <span>🔧</span>
                    <span>資機材マスター</span>
                </x-ui.button>
            </x-slot:actions>
        </x-page-header>

        @php
            $tabEditionQuery = isset($selectedEdition) && $selectedEdition
                ? ['festival_edition_id' => $selectedEdition->id]
                : (request('festival_edition_id') ? ['festival_edition_id' => request('festival_edition_id')] : []);
        @endphp
        <x-section-tabs
            label="ござ市備品・精算セクション"
            active="equipments-summary"
            :tabs="[
                ['key' => 'equipments-summary', 'label' => '貸出備品集計・発注', 'icon' => '🧮', 'url' => route('goza.equipments.summary', $tabEditionQuery)],
                ['key' => 'settlement', 'label' => '事後精算・年度評価', 'icon' => '💹', 'url' => route('goza.settlement.index', $tabEditionQuery)],
            ]" />

        <!-- 開催回次選択バー -->
        <div class="bg-slate-50 border border-slate-200 rounded-xl p-3 shadow-2xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <form method="GET" action="{{ route('goza.equipments.summary') }}" id="gozaEquipmentFilterForm" class="flex flex-wrap items-center gap-2 text-xs">
                <label for="selectSummaryEdition" class="font-bold text-slate-700 whitespace-nowrap">📅 集計対象の開催回次:</label>
                <select id="selectSummaryEdition" name="festival_edition_id"
                    class="bg-white border border-slate-300 rounded-lg py-1.5 px-3 font-bold text-slate-800 focus:ring-1 focus:ring-indigo-500">
                    @forelse($editions as $edition)
                        <option value="{{ $edition->id }}" {{ $selectedEdition && $selectedEdition->id === $edition->id ? 'selected' : '' }}>
                            {{ $edition->name }} ({{ $edition->year }}年)
                        </option>
                    @empty
                        <option value="">開催回次が未登録です</option>
                    @endforelse
                </select>
                <button type="submit" class="px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg font-bold transition cursor-pointer">
                    再表示
                </button>
            </form>
            <div class="text-[11px] text-slate-500">
                ※ 集計対象はステータスが「出店決定（approved）」の申込のみ ／ パイプテント・パイプテント用三方幕は全体設備管理のため完全除外
            </div>
        </div>

        <x-ui.validation-errors title="入力・連携エラーをご確認ください" />

        <!-- KPI サマリーカード -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <div class="text-[11px] font-bold text-slate-500 flex items-center justify-between">
                    <span>出店決定 申込数</span>
                    <span class="text-base">✅</span>
                </div>
                <div class="mt-1 flex items-baseline space-x-1">
                    <span class="text-2xl font-bold font-mono text-indigo-700">{{ $summary['approved_application_count'] }}</span>
                    <span class="text-xs text-slate-500">件</span>
                </div>
                <div class="mt-1 text-[10px] text-slate-500">2日分込み単価での確定集計ベース</div>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <div class="text-[11px] font-bold text-slate-500 flex items-center justify-between">
                    <span>委員会用意 実数 ／ 不足</span>
                    <span class="text-base">🏛️</span>
                </div>
                <div class="mt-1 flex items-baseline space-x-1.5">
                    <span class="text-2xl font-bold font-mono text-slate-800">{{ $summary['committee_total_physical_qty'] }}</span>
                    <span class="text-xs {{ $summary['committee_shortage_item_count'] > 0 ? 'font-bold text-red-700' : 'text-emerald-700 font-bold' }}">
                        / {{ $summary['committee_shortage_item_count'] > 0 ? "不足 {$summary['committee_shortage_item_count']}品目" : '在庫充足' }}
                    </span>
                </div>
                <div class="mt-1 text-[10px] text-slate-500">番所地下倉庫保有在庫と比較</div>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <div class="text-[11px] font-bold text-slate-500 flex items-center justify-between">
                    <span>レンタル発注 合計数量</span>
                    <span class="text-base">🚚</span>
                </div>
                <div class="mt-1 flex items-baseline space-x-1">
                    <span class="text-2xl font-bold font-mono text-orange-700">{{ $summary['rental_total_physical_qty'] }}</span>
                    <span class="text-xs text-slate-500">点</span>
                </div>
                <div class="mt-1 text-[10px] text-slate-500">オーバーカム発注対象（確定後発注）</div>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <div class="text-[11px] font-bold text-slate-500 flex items-center justify-between">
                    <span>消火器 算定必要本数</span>
                    <span class="text-base">🧯</span>
                </div>
                <div class="mt-1 flex items-baseline space-x-1">
                    <span class="text-2xl font-bold font-mono text-red-700">{{ $summary['max_extinguisher_count'] }}</span>
                    <span class="text-xs text-slate-500">本（最大日）</span>
                </div>
                <div class="mt-1 text-[10px] text-slate-500">10:00〜11:00設営巡回持参配布対象</div>
            </div>
        </div>

        <!-- 搬出入計画 自動反映パネル -->
        @if($selectedEdition && $timetables->isNotEmpty())
            @can('create', App\Models\Equipment::class)
                <div class="bg-indigo-50/70 border border-indigo-200 rounded-xl px-4 py-3 flex flex-col lg:flex-row lg:items-center justify-between gap-3 text-xs">
                    <div class="space-y-0.5">
                        <div class="font-bold text-indigo-950 flex items-center space-x-1.5">
                            <span>🔄</span>
                            <span>既存「搬出入計画」へ委員会資機材・消火器の確定数量を自動反映</span>
                        </div>
                        <p class="text-[11px] text-indigo-800">
                            前日倉庫出し（番所地下倉庫→一次集積）→1日目朝受渡→1日目夕方返却回収→2日目朝再貸出→2日目終了倉庫格納の5ステップを自動更新します。
                        </p>
                    </div>
                    <form method="POST" action="{{ route('goza.equipments.sync-logistics') }}" class="flex flex-wrap items-center gap-2 shrink-0"
                        data-confirm="選択した運行日程の搬出入計画へ、ござ市確定集計の数量（自動連携分）を反映・上書きしますか？">
                        @csrf
                        <input type="hidden" name="festival_edition_id" value="{{ $selectedEdition->id }}">
                        <select name="timetable_id" class="bg-white border border-indigo-300 rounded-lg py-1.5 px-2.5 text-slate-800 font-bold">
                            @foreach($timetables as $tt)
                                <option value="{{ $tt->id }}">
                                    {{ $tt->target_date ? $tt->target_date->format('m/d') . ' ' : '' }}{{ $tt->name }}
                                </option>
                            @endforeach
                        </select>
                        <button type="submit" class="px-4 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg font-bold shadow-2xs transition cursor-pointer">
                            🚚 搬出入計画に数量反映
                        </button>
                    </form>
                </div>
            @endcan
        @endif

        <!-- セクション1: 実行委員会用意資機材（在庫過不足・購入アラート） -->
        <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-200 bg-slate-50 flex flex-col sm:flex-row sm:items-center justify-between gap-1 text-xs">
                <span class="font-bold text-slate-800 flex items-center space-x-1.5">
                    <span>🏛️</span>
                    <span>実行委員会用意資機材（在庫比較・新規購入要否判定）</span>
                </span>
                <span class="text-[11px] text-slate-500">
                    必要実数 = ∑(申込数 × 換算実数 unit_pack_size) ／ 不足数 = max(0, 必要実数 - 保有在庫)
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="bg-slate-50/80 border-b border-slate-200 text-slate-600 font-semibold">
                            <th class="py-2.5 px-3">資材コード / 品目名</th>
                            <th class="py-2.5 px-3">保管場所</th>
                            <th class="py-2.5 px-3 text-right">保有在庫</th>
                            <th class="py-2.5 px-3 text-right">確定必要実数</th>
                            <th class="py-2.5 px-3 text-right">不足 / 購入判定</th>
                            <th class="py-2.5 px-3">貸出プラン別内訳</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($committeeItems as $item)
                            <tr class="hover:bg-slate-50/60 transition {{ $item['needs_purchase_alert'] ? 'bg-red-50/30' : '' }}">
                                <td class="py-2.5 px-3">
                                    <div class="flex items-center space-x-1.5">
                                        @if($item['code'])
                                            <span class="font-mono text-[10px] px-1.5 py-0.2 rounded bg-slate-100 border border-slate-300 text-slate-700">{{ $item['code'] }}</span>
                                        @endif
                                        <span class="font-bold text-slate-900">{{ $item['name'] }}</span>
                                    </div>
                                    @if($item['specification'])
                                        <div class="text-[10px] text-slate-500 mt-0.5">{{ $item['specification'] }}</div>
                                    @endif
                                </td>
                                <td class="py-2.5 px-3 text-[11px] text-slate-600 whitespace-nowrap">
                                    {{ $item['storage_location_name'] }}
                                </td>
                                <td class="py-2.5 px-3 text-right font-mono text-slate-700 whitespace-nowrap">
                                    {{ $item['stock_qty'] }} {{ $item['stock_unit'] }}
                                    @if($item['is_approximate_quantity'])
                                        <span class="text-[10px] text-slate-400">(概算)</span>
                                    @endif
                                </td>
                                <td class="py-2.5 px-3 text-right font-mono font-bold text-slate-900 whitespace-nowrap">
                                    {{ $item['total_physical_qty'] }} {{ $item['stock_unit'] }}
                                </td>
                                <td class="py-2.5 px-3 text-right whitespace-nowrap">
                                    @if($item['needs_purchase_alert'])
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold bg-red-50 text-red-800 border border-red-300">
                                            ⚠️ 不足 {{ $item['shortage_qty'] }}{{ $item['stock_unit'] }}（要購入検討）
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                            ✓ 充足（残 {{ $item['excess_qty'] }}{{ $item['stock_unit'] }}）
                                        </span>
                                    @endif
                                </td>
                                <td class="py-2.5 px-3 text-[11px] text-slate-600">
                                    @forelse($item['breakdowns'] as $b)
                                        <div>
                                            • {{ $b['name'] }}: <strong class="font-mono">{{ $b['requested_qty'] }}{{ $b['unit_label'] }}</strong>
                                            @if($b['unit_pack_size'] > 1)
                                                <span class="text-[10px] text-slate-400">({{ $b['unit_pack_size'] }}換算 → {{ $b['physical_qty'] }}{{ $item['stock_unit'] }})</span>
                                            @endif
                                        </div>
                                    @empty
                                        <span class="text-slate-400">申込実績なし</span>
                                    @endforelse
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-6 text-center text-slate-400">実行委員会用意の貸出品は登録されていません。</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- セクション2: レンタル会社発注リスト（オーバーカム向け） -->
        <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-200 bg-slate-50 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                <span class="font-bold text-slate-800 flex items-center space-x-1.5">
                    <span>🚚</span>
                    <span>レンタル会社発注用 確定数量リスト（株式会社オーバーカム）</span>
                </span>
                <span class="text-[11px] text-slate-500">
                    ※ 確定後の発注用途に絞った直線出力です（パイプテント類は全体管理のため除外）
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="bg-slate-50/80 border-b border-slate-200 text-slate-600 font-semibold">
                            <th class="py-2.5 px-3">資材コード / 品目名</th>
                            <th class="py-2.5 px-3">規格・サイズ</th>
                            <th class="py-2.5 px-3 text-right">確定発注数量</th>
                            <th class="py-2.5 px-3 text-right">貸出料集計</th>
                            <th class="py-2.5 px-3">貸出プラン別内訳</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($rentalItems as $item)
                            <tr class="hover:bg-slate-50/60 transition">
                                <td class="py-2.5 px-3">
                                    <div class="flex items-center space-x-1.5">
                                        @if($item['code'])
                                            <span class="font-mono text-[10px] px-1.5 py-0.2 rounded bg-slate-100 border border-slate-300 text-slate-700">{{ $item['code'] }}</span>
                                        @endif
                                        <span class="font-bold text-slate-900">{{ $item['name'] }}</span>
                                    </div>
                                </td>
                                <td class="py-2.5 px-3 text-[11px] text-slate-600">
                                    {{ $item['specification'] ?: '標準' }}
                                </td>
                                <td class="py-2.5 px-3 text-right font-mono font-bold text-indigo-800 whitespace-nowrap">
                                    {{ $item['total_physical_qty'] }} {{ $item['stock_unit'] }}
                                </td>
                                <td class="py-2.5 px-3 text-right font-mono text-slate-700 whitespace-nowrap">
                                    ¥{{ number_format($item['total_fee']) }}
                                </td>
                                <td class="py-2.5 px-3 text-[11px] text-slate-600">
                                    @forelse($item['breakdowns'] as $b)
                                        <div>• {{ $b['name'] }}: <strong class="font-mono">{{ $b['requested_qty'] }}{{ $b['unit_label'] }}</strong></div>
                                    @empty
                                        <span class="text-slate-400">申込実績なし</span>
                                    @endforelse
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-6 text-center text-slate-400">レンタル会社発注対象の貸出品はありません。</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- 日別 消火器算定サマリー -->
        @if(!empty($extinguisherByTimetable))
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs space-y-2 text-xs">
                <div class="font-bold text-slate-800 flex items-center space-x-1.5">
                    <span>🧯</span>
                    <span>開催日別 消火器算定本数（設営確認時持参配布対象）</span>
                </div>
                <div class="flex flex-wrap gap-2">
                    @foreach($extinguisherByTimetable as $row)
                        <a href="{{ route('timetables.goza.extinguishers.index', $row['timetable_id']) }}"
                            class="px-3 py-1.5 rounded-lg border border-slate-200 bg-slate-50 hover:bg-indigo-50 hover:border-indigo-300 transition flex items-center space-x-2">
                            <span class="font-bold text-slate-700">{{ $row['target_date'] ? substr($row['target_date'], 5) . ' ' : '' }}{{ $row['name'] }}</span>
                            <span class="font-mono font-bold text-red-700">{{ $row['count'] }} 本</span>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

    </div>

    @vite(['resources/js/goza-equipments.js'])
</x-layouts.app>
