<!-- 4. 🖨️ 当運行計画 専用現場帳票カード (区分B) -->
<div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs p-3.5 space-y-3">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1 pb-2 border-b border-slate-100">
        <div class="flex items-center space-x-2">
            <span class="text-base sm:text-lg shrink-0">🖨️</span>
            <div>
                <h2 class="text-xs font-bold text-slate-900">運行日別・現場帳票（PDF印刷）</h2>
                <p class="text-[10px] text-slate-500">「{{ $timetable->name }}」の現場運営・会場図面・ござ市提出帳票を出力します</p>
            </div>
        </div>
        <span class="inline-flex items-center self-start sm:self-auto text-[10px] font-mono font-bold text-indigo-700 bg-indigo-50 border border-indigo-100 px-2 py-0.5 rounded-lg shrink-0">
            区分B: 運行情報紐づき
        </span>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2">
        <!-- 1. 運行タイムテーブル (実装済み) -->
        <a href="{{ route('timetables.matrix-pdf', $timetable) }}" target="_blank"
            class="flex items-start space-x-2 p-2.5 rounded-xl border border-slate-200 hover:border-indigo-300 hover:bg-indigo-50/50 transition group">
            <span class="text-base shrink-0">⏱️</span>
            <div class="min-w-0 flex-1">
                <div class="text-xs font-bold text-slate-900 group-hover:text-indigo-600 flex items-center justify-between">
                    <span class="truncate">運行タイムテーブル</span>
                    <span class="text-[10px] text-slate-400">↗</span>
                </div>
                <p class="text-[10px] text-slate-500 mt-0.5 truncate">時間軸×班軸マトリクス (A4横)</p>
            </div>
        </a>

        <!-- 2. 担当班体制表（開催回次） -->
        <a href="{{ route('assignments.sections-pdf', array_filter(['festival_edition_id' => $timetable->festival_edition_id])) }}" target="_blank"
            class="flex items-start space-x-2 p-2.5 rounded-xl border border-slate-200 hover:border-indigo-300 hover:bg-indigo-50/50 transition group">
            <span class="text-base shrink-0">🏷️</span>
            <div class="min-w-0 flex-1">
                <div class="text-xs font-bold text-slate-900 group-hover:text-indigo-600 flex items-center justify-between">
                    <span class="truncate">担当班体制表（開催回次）</span>
                    <span class="text-[10px] text-slate-400">↗</span>
                </div>
                <p class="text-[10px] text-slate-500 mt-0.5 truncate">班長・メンバー一覧 (A4横)</p>
            </div>
        </a>

        <!-- 3. 搬入・搬出経路図 -->
        <a href="{{ route('site-maps.index', array_filter(['festival_edition_id' => $timetable->festival_edition_id, 'map_type' => 'logistics_route'])) }}"
            class="flex items-start space-x-2 p-2.5 rounded-xl border border-slate-200 hover:border-indigo-300 hover:bg-indigo-50/50 transition group">
            <span class="text-base shrink-0">🚚</span>
            <div class="min-w-0 flex-1">
                <div class="text-xs font-bold text-slate-900 group-hover:text-indigo-600 flex items-center justify-between">
                    <span class="truncate">搬入・搬出経路図（白地図）</span>
                    <span class="text-[10px] text-slate-400">→</span>
                </div>
                <p class="text-[10px] text-slate-500 mt-0.5 truncate">機材・拠点・タイミング図面 (A3)</p>
            </div>
        </a>

        <!-- 4. 班別人員配置・応援一覧表 -->
        <a href="{{ route('assignments.assignments-pdf', array_filter(['festival_edition_id' => $timetable->festival_edition_id, 'date' => $timetable->target_date?->toDateString()])) }}" target="_blank"
            class="flex items-start space-x-2 p-2.5 rounded-xl border border-slate-200 hover:border-indigo-300 hover:bg-indigo-50/50 transition group">
            <span class="text-base shrink-0">📋</span>
            <div class="min-w-0 flex-1">
                <div class="text-xs font-bold text-slate-900 group-hover:text-indigo-600 flex items-center justify-between">
                    <span class="truncate">班別人員配置・応援表</span>
                    <span class="text-[10px] text-slate-400">↗</span>
                </div>
                <p class="text-[10px] text-slate-500 mt-0.5 truncate">固定配置・当日応援一覧 (A4横)</p>
            </div>
        </a>
    </div>

    <!-- 会場図面・ござ市 各種帳票 -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-2.5 pt-2 border-t border-slate-100">
        <!-- 会場図面一覧・PDF (A3 1/400) -->
        <div class="lg:col-span-4 space-y-1.5">
            <div class="text-[11px] font-bold text-slate-600 flex items-center space-x-1">
                <span>🗺️</span>
                <span>白地図・会場図面（A3 1/400）</span>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-1 gap-1.5">
                <a href="{{ route('site-maps.index', array_filter(['festival_edition_id' => $timetable->festival_edition_id])) }}"
                    class="flex items-center justify-between p-2 rounded-xl border border-slate-200 hover:border-indigo-300 hover:bg-indigo-50/50 transition group text-xs">
                    <span class="font-bold text-slate-800 group-hover:text-indigo-700 flex items-center space-x-1.5 truncate">
                        <span>🗺️</span>
                        <span class="truncate">白地図一覧・PDFダウンロード</span>
                    </span>
                    <span class="text-[10px] text-slate-400 shrink-0 ml-1">→</span>
                </a>
            </div>
        </div>

        <!-- ござ市 各種帳票 (PDF / CSV) -->
        @php
            $gozaReportQuery = array_filter(['festival_edition_id' => $timetable->festival_edition_id]);
        @endphp
        <div class="lg:col-span-8 space-y-2">
            <div class="space-y-1">
                <div class="text-[11px] font-bold text-slate-600 flex items-center space-x-1">
                    <span>📋</span>
                    <span>当日現場チェックシート PDF（4種・開催回次統合）</span>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-1.5">
                    <a href="{{ route('goza.reports.reception-ledger-pdf', $gozaReportQuery) }}" target="_blank"
                        class="flex items-center justify-between p-2 rounded-xl border border-slate-200 hover:border-indigo-300 hover:bg-indigo-50/50 transition group text-xs">
                        <span class="font-bold text-slate-800 group-hover:text-indigo-700 flex items-center space-x-1.5 truncate">
                            <span>🖨️</span>
                            <span class="truncate">① 受付・集金シート (両日・A4横)</span>
                        </span>
                        <span class="text-[10px] text-slate-400 shrink-0 ml-1">↗</span>
                    </a>
                    <a href="{{ route('goza.reports.equipment-handover-pdf', $gozaReportQuery) }}" target="_blank"
                        class="flex items-center justify-between p-2 rounded-xl border border-slate-200 hover:border-indigo-300 hover:bg-indigo-50/50 transition group text-xs">
                        <span class="font-bold text-slate-800 group-hover:text-indigo-700 flex items-center space-x-1.5 truncate">
                            <span>📦</span>
                            <span class="truncate">② 備品貸出・返却シート (両日・A4横)</span>
                        </span>
                        <span class="text-[10px] text-slate-400 shrink-0 ml-1">↗</span>
                    </a>
                    <a href="{{ route('goza.reports.setup-patrol-pdf', $gozaReportQuery) }}" target="_blank"
                        class="flex items-center justify-between p-2 rounded-xl border border-slate-200 hover:border-indigo-300 hover:bg-indigo-50/50 transition group text-xs">
                        <span class="font-bold text-slate-800 group-hover:text-indigo-700 flex items-center space-x-1.5 truncate">
                            <span>🦺</span>
                            <span class="truncate">③ 設営確認巡回シート (両日・A4横)</span>
                        </span>
                        <span class="text-[10px] text-slate-400 shrink-0 ml-1">↗</span>
                    </a>
                    <a href="{{ route('goza.reports.extra-bag-sales-pdf', $gozaReportQuery) }}" target="_blank"
                        class="flex items-center justify-between p-2 rounded-xl border border-orange-200 bg-orange-50/40 hover:border-orange-300 hover:bg-orange-50 transition group text-xs">
                        <span class="font-bold text-orange-900 flex items-center space-x-1.5 truncate">
                            <span>🛍️</span>
                            <span class="truncate">④ 追加ゴミ袋販売シート (A4縦)</span>
                        </span>
                        <span class="text-[10px] text-orange-500 shrink-0 ml-1">↗</span>
                    </a>
                </div>
            </div>

            <div class="space-y-1">
                <div class="text-[11px] font-bold text-slate-600 flex items-center space-x-1">
                    <span>🪪</span>
                    <span>提出帳票・データ出力</span>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-1.5">
                    <a href="{{ route('goza.reports.permits-pdf', $gozaReportQuery) }}" target="_blank"
                        class="flex items-center justify-between p-2 rounded-xl border border-slate-200 hover:border-indigo-300 hover:bg-indigo-50/50 transition group text-xs">
                        <span class="font-bold text-slate-800 group-hover:text-indigo-700 flex items-center space-x-1.5 truncate">
                            <span>🪪</span>
                            <span class="truncate">出店許可証一括 PDF</span>
                        </span>
                        <span class="text-[10px] text-slate-400 shrink-0 ml-1">↗</span>
                    </a>
                    <a href="{{ route('goza.reports.health-center-pdf', $gozaReportQuery) }}" target="_blank"
                        class="flex items-center justify-between p-2 rounded-xl border border-slate-200 hover:border-indigo-300 hover:bg-indigo-50/50 transition group text-xs">
                        <span class="font-bold text-slate-800 group-hover:text-indigo-700 flex items-center space-x-1.5 truncate">
                            <span>🩺</span>
                            <span class="truncate">保健所食品明細 PDF</span>
                        </span>
                        <span class="text-[10px] text-slate-400 shrink-0 ml-1">↗</span>
                    </a>
                    <a href="{{ route('goza.reports.reception-ledger-csv', $gozaReportQuery) }}"
                        class="flex items-center justify-between p-2 rounded-xl border border-slate-200 hover:border-indigo-300 hover:bg-indigo-50/50 transition group text-xs">
                        <span class="font-bold text-slate-800 group-hover:text-indigo-700 flex items-center space-x-1.5 truncate">
                            <span>📄</span>
                            <span class="truncate">受付・集金台帳 CSV</span>
                        </span>
                        <span class="text-[10px] text-slate-400 shrink-0 ml-1">↓</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>