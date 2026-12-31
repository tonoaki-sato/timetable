<!-- ========================================== -->
<!-- 第8章: 帳票・PDF・CSV・iCal 出力総覧 -->
<!-- ========================================== -->
<section id="sec-reports" class="manual-section bg-white border border-slate-200 rounded-2xl p-6 sm:p-8 shadow-xs space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
        <div>
            <div class="flex items-center space-x-2 text-indigo-600 font-bold text-xs uppercase tracking-wider mb-1">
                <span>Chapter 08</span>
                <span>•</span>
                <span>Reports, Snapshots, CSV &amp; iCal Catalog</span>
            </div>
            <h2 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">第8章 帳票・PDF・CSV・iCal 出力総覧（全{{ $totalPdfReportTypes }}種PDF）</h2>
            <p class="text-xs sm:text-sm text-slate-600 mt-2 leading-relaxed">
                以下のPDF一覧はシステムの帳票定義から自動生成されています。すべてのPDFは<a href="{{ route('pdf-reports.index') }}" class="text-indigo-600 font-bold hover:underline">帳票センター（/pdf-reports）</a>から開催回次ごとに一括確認・出力・確定スナップショット保存できます。
            </p>
        </div>
        <span class="inline-flex items-center self-start sm:self-auto px-2.5 py-1 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200 text-xs font-bold font-mono shrink-0">
            全 {{ $totalPdfReportTypes }} 種PDF
        </span>
    </div>

    <!-- 5カテゴリ・全{{ $totalPdfReportTypes }}種PDF一覧（Enum自動連動） -->
    <div class="space-y-5">
        @foreach($pdfReportGroups as $group)
            @php
                $category = $group['category'];
                $reports = $group['reports'];
            @endphp
            <div class="border border-slate-200 rounded-2xl overflow-hidden">
                <div class="bg-slate-900 text-white px-4 py-2.5 flex items-center justify-between text-xs font-bold">
                    <span class="flex items-center space-x-2">
                        <span>{{ $category->icon() }}</span>
                        <span>{{ $category->label() }}</span>
                    </span>
                    <span class="text-[10px] font-mono text-indigo-200 bg-indigo-500/20 px-2 py-0.5 rounded">{{ count($reports) }} 種</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold">
                            <tr>
                                <th class="py-2 px-3 w-56">帳票名 / 特性</th>
                                <th class="py-2 px-3 w-28">用紙</th>
                                <th class="py-2 px-3 w-36">対象範囲</th>
                                <th class="py-2 px-3">用途・仕様要約</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($reports as $report)
                                <tr class="hover:bg-slate-50/70 align-top">
                                    <td class="py-2.5 px-3 space-y-1">
                                        <div class="font-bold text-slate-900">{{ $report['label'] }}</div>
                                        <div class="flex flex-wrap gap-1">
                                            @if($report['supportsSensitive'])
                                                <span class="px-1.5 py-0.2 rounded bg-rose-50 text-rose-700 border border-rose-200 text-[10px] font-bold">🔐 個人情報制御</span>
                                            @endif
                                            @if($report['supportsPreview'])
                                                <span class="px-1.5 py-0.2 rounded bg-sky-50 text-sky-700 border border-sky-200 text-[10px] font-bold">👁️ HTMLプレビュー</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="py-2.5 px-3 font-mono text-[11px] text-slate-700 whitespace-nowrap">{{ $report['paperLabel'] }}</td>
                                    <td class="py-2.5 px-3">
                                        <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold border whitespace-nowrap {{ $report['scopeBadgeClasses'] }}">
                                            {{ $report['scopeLabel'] }}
                                        </span>
                                    </td>
                                    <td class="py-2.5 px-3 space-y-0.5 text-[11px]">
                                        <div class="font-semibold text-slate-800">{{ $report['purpose'] }}</div>
                                        <div class="text-slate-500 leading-relaxed">{{ $report['specSummary'] }}</div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endforeach
    </div>

    <!-- CSV・iCal 出力 & スナップショット運用ガイド -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
        <div class="p-4 bg-slate-50 border border-slate-200 rounded-xl space-y-2">
            <h3 class="font-bold text-slate-900 text-sm">📥 CSV / iCal (.ics) データ出力一覧</h3>
            <ul class="list-disc list-inside text-[11px] text-slate-700 space-y-1 leading-relaxed">
                <li><strong>スタッフ名簿 CSV出力</strong>（/staff/export-csv）</li>
                <li><strong>機材台帳 CSV入出力</strong>（/equipments/export-csv・import-csv）</li>
                <li><strong>年次 資機材必要数 CSV出力</strong>（/equipments/requirements/export-csv）</li>
                <li><strong>レンタル数量・料金 CSV出力</strong>（/equipments/rentals/export-csv）</li>
                <li><strong>出展・出店者マスター CSV入出力</strong>（/vendors/export-csv・import-csv）</li>
                <li><strong>ござ市 28項目Web申込 CSV取込</strong>（/goza/applications/import）</li>
                <li><strong>ござ市 受付台帳／事後精算 CSV出力</strong>（/goza/reports/reception-ledger-csv・/goza/settlement/export-csv）</li>
                <li><strong>iCal (.ics):</strong> 年間スケジュール（個別／一括）および現場マイシフト</li>
            </ul>
        </div>
        <div class="p-4 bg-indigo-50/70 border border-indigo-200 rounded-xl space-y-2">
            <h3 class="font-bold text-indigo-950 text-sm">🗄️ 確定版スナップショット運用ガイド</h3>
            <ul class="list-disc list-inside text-[11px] text-indigo-900 space-y-1 leading-relaxed">
                <li><strong>いつ保存する？:</strong> 幹事会承認時・保健所提出前・当日印刷直前・開催終了後の精算完了時など、重要な節目に「確定保存」を推奨します。</li>
                <li><strong>一括保存の活用:</strong> 帳票センターで複数の帳票にチェックを入れて「選択帳票を一括確定保存」を実行すると、同じバッチとして履歴管理できます。</li>
                <li><strong>セキュリティ:</strong> 確定版PDFは非公開ストレージに保存され、ログイン認証が必須です。また個人情報を含む帳票・履歴は閲覧者ロールでは閲覧・取得できません。</li>
                <li><strong>誤削除防止:</strong> 管理者は重要スナップショットを「🔒 ロック保護」できます（ロック中は削除不可）。</li>
            </ul>
        </div>
    </div>
</section>
