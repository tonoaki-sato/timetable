<x-layouts.app title="ござ市 事後収支集計・年度評価確定">
    @php
        $canViewSensitive = $canViewSensitive ?? false;
    @endphp
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3.5 space-y-4">

        <!-- ページヘッダー -->
        <x-page-header
            title="事後収支サマリー ＆ 次回評価確定"
            icon="📊"
            description="開催回次別の出店料・備品料・当日追加販売（ゴミ袋等）の実収支、日別出欠、インシデントを集計し、次回募集向けの年度評価(○/●/★)を確定します。">
            <x-slot:breadcrumbs>
                <a href="{{ route('goza.applications.index') }}" class="hover:text-indigo-600 transition flex items-center space-x-1 shrink-0">
                    <span>📝</span>
                    <span>ござ市申込台帳</span>
                </a>
                <span class="text-slate-300">/</span>
                <span class="text-slate-700 font-bold truncate">📊 事後精算・評価確定</span>
            </x-slot:breadcrumbs>

            @if($selectedEdition)
            <x-slot:badges>
                <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-orange-50 text-orange-800 border border-orange-200 whitespace-nowrap">
                    🗓️ {{ $selectedEdition->name }}
                </span>
            </x-slot:badges>
            @endif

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

        <div class="bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 shadow-2xs text-[11px] text-slate-600">
            ※ 上部グローバルバーで選択中の開催回次を集計中 ／ ○良好・●普通・★要注意の評価はそのまま次回募集時の審査リストへ引き継がれます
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
                <div class="text-[11px] font-bold text-slate-500">現金総収入（本体＋当日販売）</div>
                <div class="mt-1 font-mono text-2xl font-bold text-emerald-700">¥{{ number_format($summary['total_cash_revenue']) }}</div>
                <div class="mt-1 text-[10px] text-slate-500">
                    本体集金 ¥{{ number_format($summary['collected_total']) }} ＋ 当日販売 ¥{{ number_format($summary['item_sales_total']) }}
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
                <div class="text-[11px] font-bold text-slate-500">インシデント記録件数</div>
                <div class="mt-1 font-mono text-2xl font-bold {{ $summary['incident_total'] > 0 ? 'text-amber-700' : 'text-emerald-700' }}">
                    {{ $summary['incident_total'] }}件
                </div>
                <div class="mt-1 text-[10px] text-slate-500">確定出店 {{ $summary['approved_count'] }} 件対象</div>
            </div>
        </div>

        <!-- 日別実績カード -->
        @if(!empty($dayStats))
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                @foreach($dayStats as $ds)
                    <div class="bg-white border border-slate-200 rounded-xl p-3.5 shadow-xs flex items-center justify-between gap-3 text-xs">
                        <div>
                            <div class="font-bold text-slate-900">{{ $ds['day_label'] }}</div>
                            <div class="text-[11px] text-slate-500 mt-0.5">
                                出席受付 <strong class="font-mono text-emerald-700">{{ $ds['checked_in_count'] }}</strong>件 ／
                                欠席・キャンセル <strong class="font-mono text-amber-700">{{ $ds['absent_count'] }}</strong>件
                            </div>
                            <a href="{{ route('goza.checkin.index', ['festival_edition_id' => $selectedEdition->id]) }}"
                                class="inline-flex items-center gap-1 mt-1 text-[11px] font-bold text-indigo-600 hover:text-indigo-800 hover:underline">
                                <span>🧾</span>
                                <span>受付・集金転記へ →</span>
                            </a>
                        </div>
                        <div class="text-right font-mono shrink-0">
                            <div class="font-bold text-indigo-700">¥{{ number_format($ds['collected_amount']) }}</div>
                            <div class="text-[10px] text-orange-700">当日販売 +¥{{ number_format($ds['item_sales_amount']) }}</div>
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
                                <th class="py-2.5 px-3 text-right">契約額 / 集金 / 当日販売</th>
                                @if($canViewSensitive)
                                    <th class="py-2.5 px-3">インシデント・事象</th>
                                    <th class="py-2.5 px-3">年度評価ランク</th>
                                    <th class="py-2.5 px-3">悪い点タグ・評価メモ</th>
                                @endif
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
                                        @foreach($dayStats as $ds)
                                            @php
                                                /** @var App\Enums\Goza\GozaAttendanceStatus $attEnum */
                                                $attEnum = $row['day_statuses'][$ds['day_number']] ?? App\Enums\Goza\GozaAttendanceStatus::Expected;
                                            @endphp
                                            <div class="flex items-center space-x-1 text-[10px]">
                                                <span class="text-slate-500">{{ $ds['day_label'] }}:</span>
                                                <span class="px-1.5 py-0.2 rounded font-bold border {{ $attEnum->badgeClasses() }}">{{ $attEnum->label() }}</span>
                                            </div>
                                        @endforeach
                                    </td>

                                    <td class="py-2.5 px-3 text-right font-mono whitespace-nowrap">
                                        <div>契約: ¥{{ number_format($app->total_fee) }}</div>
                                        <div class="{{ $row['payment_completed'] ? 'text-emerald-700 font-bold' : 'text-red-700 font-bold' }}">
                                            集金: ¥{{ number_format($row['collected_total']) }}
                                        </div>
                                        @if($row['item_sales_amount'] > 0)
                                            <div class="text-[10px] text-orange-700">当日販売: +¥{{ number_format($row['item_sales_amount']) }}</div>
                                        @endif
                                    </td>

                                    @if($canViewSensitive)
                                        <td class="py-2.5 px-3 text-[11px]">
                                            @if($row['incident_count'] > 0)
                                                <div class="text-red-700 font-bold">🚨 違反/事象 {{ $row['incident_count'] }}件</div>
                                                @foreach($row['incidents'] as $inc)
                                                    <div class="text-[10px] text-slate-600 truncate max-w-[180px]">・{{ $inc->category_enum->label() }}</div>
                                                @endforeach
                                            @else
                                                <span class="text-emerald-700">事象なし</span>
                                            @endif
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
                                    @endif
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $canViewSensitive ? 6 : 3 }}" class="py-8 text-center text-slate-400">確定出店申込データがありません。</td>
                                </tr>
                            @endforelse

                            @if(($unassignedItemSales['total_amount'] ?? 0) > 0)
                                <tr class="bg-orange-50/60">
                                    <td class="py-2.5 px-3">
                                        <div class="font-bold text-orange-950">🛍️ 店舗未指定（日計まとめ）当日販売</div>
                                        <div class="text-[10px] text-orange-800">{{ $unassignedItemSales['count'] }}件（現金総収入に合算済）</div>
                                    </td>
                                    <td class="py-2.5 px-3 text-[10px] text-orange-900 space-y-0.5">
                                        @foreach($unassignedItemSales['items'] as $uItem)
                                            <div>{{ $uItem['day_label'] }}: {{ $uItem['item_name'] }} ×{{ $uItem['quantity'] }}{{ $uItem['unit_label'] }}</div>
                                        @endforeach
                                    </td>
                                    <td class="py-2.5 px-3 text-right font-mono font-bold text-orange-800 whitespace-nowrap">
                                        当日販売: +¥{{ number_format($unassignedItemSales['total_amount']) }}
                                    </td>
                                    @if($canViewSensitive)
                                        <td colspan="3" class="py-2.5 px-3 text-[10px] text-orange-900">
                                            @foreach($unassignedItemSales['items'] as $uItem)
                                                @if($uItem['notes'] !== '')
                                                    <div>・{{ $uItem['notes'] }}</div>
                                                @endif
                                            @endforeach
                                        </td>
                                    @endif
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </form>
        @endif
    </div>
</x-layouts.app>
