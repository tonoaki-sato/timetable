<x-layouts.app title="ござ市 事後収支集計・年度評価確定">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3.5 space-y-4">

        <!-- ページヘッダー -->
        <x-page-header
            title="事後収支サマリー ＆ 次回評価確定"
            icon="📊"
            description="開催回次別の出店料・備品料・ゴミ袋売上の実収支、日別出欠、インシデントを集計し、次回募集向けの年度評価(○/●/★)を確定します。">
            <x-slot:breadcrumbs>
                <a href="{{ route('goza.applications.index') }}" class="hover:text-indigo-600 transition flex items-center space-x-1 shrink-0">
                    <span>📝</span>
                    <span>ござ市申込台帳</span>
                </a>
                <span class="text-slate-300">/</span>
                <span class="text-slate-700 font-bold truncate">📊 事後精算・評価確定</span>
            </x-slot:breadcrumbs>

            <x-slot:actions>
                @if($selectedEdition)
                    <x-ui.button variant="header-action" :href="route('goza.settlement.export-csv', ['festival_edition_id' => $selectedEdition->id])">
                        <span>📄</span>
                        <span>事後収支サマリーCSV</span>
                    </x-ui.button>
                @endif
                <x-ui.button variant="header-action" :href="route('vendors.index')">
                    <span>🏪</span>
                    <span>出店者台帳へ</span>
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
            active="settlement"
            :tabs="[
                ['key' => 'equipments-summary', 'label' => '貸出備品集計・発注', 'icon' => '🧮', 'url' => route('goza.equipments.summary', $tabEditionQuery)],
                ['key' => 'settlement', 'label' => '事後精算・年度評価', 'icon' => '💹', 'url' => route('goza.settlement.index', $tabEditionQuery)],
            ]" />

        <!-- 開催回次切替バー -->
        <div class="bg-slate-50 border border-slate-200 rounded-xl p-3 shadow-2xs flex flex-wrap items-center justify-between gap-2 text-xs">
            <form method="GET" action="{{ route('goza.settlement.index') }}" id="settlementEditionForm" class="flex flex-wrap items-center gap-2">
                <label for="selectSettlementEdition" class="font-bold text-slate-700">📅 対象開催回次:</label>
                <select id="selectSettlementEdition" name="festival_edition_id" class="bg-white border border-slate-300 rounded-lg py-1.5 px-3 font-bold text-slate-800">
                    @forelse($editions as $edition)
                        <option value="{{ $edition->id }}" {{ $selectedEdition && $selectedEdition->id === $edition->id ? 'selected' : '' }}>
                            {{ $edition->name }} ({{ $edition->year }}年)
                        </option>
                    @empty
                        <option value="">開催回次未登録</option>
                    @endforelse
                </select>
                <button type="submit" class="px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg font-bold cursor-pointer">表示</button>
            </form>
            <div class="text-[11px] text-slate-500">
                ※ ○良好・●普通・★要注意の評価はそのまま次回募集時の審査リストへ引き継がれます
            </div>
        </div>

        <x-ui.validation-errors title="入力内容をご確認ください" />

        <!-- 収支 KPI カード -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <div class="text-[11px] font-bold text-slate-500">契約確定額 合計</div>
                <div class="mt-1 font-mono text-2xl font-bold text-slate-900">¥{{ number_format($summary['contract_total_fee']) }}</div>
                <div class="mt-1 text-[10px] text-slate-500">
                    出店 ¥{{ number_format($summary['contract_booth_fee_total']) }} ＋ 備品 ¥{{ number_format($summary['contract_rental_fee_total']) }}
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <div class="text-[11px] font-bold text-slate-500">現金総収入（集金＋ゴミ袋）</div>
                <div class="mt-1 font-mono text-2xl font-bold text-emerald-700">¥{{ number_format($summary['total_cash_revenue']) }}</div>
                <div class="mt-1 text-[10px] text-slate-500">
                    本体集金 ¥{{ number_format($summary['collected_total']) }} ＋ 袋 ¥{{ number_format($summary['extra_bag_sales_total']) }}
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <div class="text-[11px] font-bold text-slate-500">未収金（出席）／ 全日欠席</div>
                <div class="mt-1 font-mono text-2xl font-bold {{ $summary['unpaid_attending_amount'] > 0 ? 'text-red-700' : 'text-slate-800' }}">
                    ¥{{ number_format($summary['unpaid_attending_amount']) }}
                </div>
                <div class="mt-1 text-[10px] text-slate-500">
                    全日欠席未集金: {{ $summary['all_days_cancelled_count'] }}件 (¥{{ number_format($summary['all_days_cancelled_amount']) }})
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <div class="text-[11px] font-bold text-slate-500">インシデント ／ 未返却備品</div>
                <div class="mt-1 font-mono text-2xl font-bold {{ ($summary['incident_total'] + $summary['unreturned_total']) > 0 ? 'text-amber-700' : 'text-emerald-700' }}">
                    {{ $summary['incident_total'] }}件 / {{ $summary['unreturned_total'] }}点
                </div>
                <div class="mt-1 text-[10px] text-slate-500">確定出店 {{ $summary['approved_count'] }} 件対象</div>
            </div>
        </div>

        <!-- 日別実績カード -->
        @if(!empty($dayStats))
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                @foreach($dayStats as $ds)
                    <div class="bg-white border border-slate-200 rounded-xl p-3.5 shadow-xs flex items-center justify-between text-xs">
                        <div>
                            <div class="font-bold text-slate-900">{{ $ds['target_date'] ? $ds['target_date'] . ' ' : '' }}{{ $ds['name'] }}</div>
                            <div class="text-[11px] text-slate-500 mt-0.5">
                                出席受付 <strong class="font-mono text-emerald-700">{{ $ds['checked_in_count'] }}</strong>件 ／
                                欠席・キャンセル <strong class="font-mono text-amber-700">{{ $ds['absent_count'] }}</strong>件
                            </div>
                        </div>
                        <div class="text-right font-mono">
                            <div class="font-bold text-indigo-700">¥{{ number_format($ds['collected_amount']) }}</div>
                            <div class="text-[10px] text-slate-500">袋 +¥{{ number_format($ds['extra_bag_sales_amount']) }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        <!-- 出店者別精算・年度評価一括確定テーブル -->
        @if($selectedEdition)
            <form method="POST" action="{{ route('goza.settlement.evaluations.bulk-save') }}" class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
                @csrf
                <input type="hidden" name="festival_edition_id" value="{{ $selectedEdition->id }}">

                <div class="px-4 py-3 border-b border-slate-200 bg-slate-50 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                    <span class="font-bold text-slate-800">🏅 精算実績 ＆ 次回評価一括入力（全{{ count($rows) }}件）</span>
                    @can('manageEvaluations', App\Models\Vendor::class)
                        <button type="submit" class="px-4 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg font-bold shadow-2xs transition cursor-pointer">
                            💾 表示中の全年度評価を一括保存
                        </button>
                    @endcan
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="bg-slate-50/80 border-b border-slate-200 text-slate-600 font-semibold">
                                <th class="py-2.5 px-3">申込 / 出店者</th>
                                <th class="py-2.5 px-3">日別出欠</th>
                                <th class="py-2.5 px-3 text-right">契約額 / 集金 / 袋</th>
                                <th class="py-2.5 px-3">違反・返却状況</th>
                                <th class="py-2.5 px-3">年度評価ランク</th>
                                <th class="py-2.5 px-3">悪い点タグ・評価メモ</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($rows as $index => $row)
                                @php
                                    /** @var App\Models\GozaApplication $app */
                                    $app = $row['application'];
                                    $vendor = $row['vendor'];
                                    $eval = $row['evaluation'];
                                    $currentGrade = $eval?->grade ?? $row['suggested_grade'];
                                    $currentTags = $eval && is_array($eval->issue_tags) ? implode(', ', $eval->issue_tags) : '';
                                    $currentNotes = $eval?->notes ?? '';
                                @endphp
                                <tr class="hover:bg-slate-50/50 transition">
                                    <td class="py-2.5 px-3">
                                        <div class="font-mono text-[10px] text-slate-500">{{ $app->application_code }}</div>
                                        <div class="font-bold text-slate-900">{{ $vendor?->name ?? '(名称未設定)' }}</div>
                                    </td>

                                    <td class="py-2.5 px-3 space-y-1">
                                        @foreach($timetables as $tt)
                                            @php
                                                /** @var App\Enums\Goza\GozaAttendanceStatus $attEnum */
                                                $attEnum = $row['day_statuses'][$tt->id] ?? App\Enums\Goza\GozaAttendanceStatus::Expected;
                                            @endphp
                                            <div class="flex items-center space-x-1 text-[10px]">
                                                <span class="text-slate-500">{{ $tt->target_date?->format('m/d') ?? $tt->name }}:</span>
                                                <span class="px-1.5 py-0.2 rounded font-bold border {{ $attEnum->badgeClasses() }}">{{ $attEnum->label() }}</span>
                                            </div>
                                        @endforeach
                                    </td>

                                    <td class="py-2.5 px-3 text-right font-mono whitespace-nowrap">
                                        <div>契約: ¥{{ number_format($app->total_fee) }}</div>
                                        <div class="{{ $row['payment_completed'] ? 'text-emerald-700 font-bold' : 'text-red-700 font-bold' }}">
                                            集金: ¥{{ number_format($row['collected_total']) }}
                                        </div>
                                        @if($row['extra_bag_sales'] > 0)
                                            <div class="text-[10px] text-orange-700">袋: +¥{{ number_format($row['extra_bag_sales']) }}</div>
                                        @endif
                                    </td>

                                    <td class="py-2.5 px-3 text-[11px]">
                                        @if($row['incident_count'] > 0)
                                            <div class="text-red-700 font-bold">🚨 違反/事象 {{ $row['incident_count'] }}件</div>
                                            @foreach($row['incidents'] as $inc)
                                                <div class="text-[10px] text-slate-600 truncate max-w-[180px]">・{{ $inc->category_enum->label() }}</div>
                                            @endforeach
                                        @else
                                            <span class="text-emerald-700">違反なし</span>
                                        @endif
                                        @if($row['unreturned_qty'] > 0)
                                            <div class="text-red-700 font-bold mt-0.5">⚠️ 未返却 {{ $row['unreturned_qty'] }}点</div>
                                        @endif
                                        @foreach($row['handover_issue_notes'] as $note)
                                            <div class="text-[10px] text-amber-800">・{{ $note }}</div>
                                        @endforeach
                                    </td>

                                    @if($vendor)
                                        <td class="py-2.5 px-3 whitespace-nowrap">
                                            <input type="hidden" name="evaluations[{{ $index }}][vendor_id]" value="{{ $vendor->id }}">
                                            <select name="evaluations[{{ $index }}][grade]" class="bg-slate-50 border border-slate-300 rounded-lg py-1 px-2 text-xs font-bold text-slate-800">
                                                @foreach($evaluationGrades as $grade)
                                                    <option value="{{ $grade->value }}" {{ $currentGrade === $grade->value ? 'selected' : '' }}>
                                                        {{ $grade->label() }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td class="py-2.5 px-3 space-y-1">
                                            <input type="text" name="evaluations[{{ $index }}][issue_tags]" value="{{ $currentTags }}"
                                                placeholder="タグ(カンマ区切り: 遅刻, 越境等)" maxlength="500"
                                                class="w-full bg-slate-50 border border-slate-300 rounded py-1 px-2 text-[11px]">
                                            <input type="text" name="evaluations[{{ $index }}][notes]" value="{{ $currentNotes }}"
                                                placeholder="次回審査向け引き継ぎメモ" maxlength="2000"
                                                class="w-full bg-slate-50 border border-slate-300 rounded py-1 px-2 text-[11px]">
                                        </td>
                                    @else
                                        <td colspan="2" class="py-2.5 px-3 text-slate-400">出店者マスター未紐づけ</td>
                                    @endif
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="py-8 text-center text-slate-400">確定出店申込データがありません。</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </form>
        @endif
    </div>

    @vite(['resources/js/goza-settlement.js'])
</x-layouts.app>
