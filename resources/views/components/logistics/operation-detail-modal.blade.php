<!-- 搬入出作業（便）閲覧専用詳細モーダル -->
<div id="logistics-detail-modal" class="hidden fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="logistics-detail-modal-title">
    <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs transition-opacity" data-action="close-modal"></div>

    <div class="flex min-h-full items-center justify-center p-3 sm:p-4">
        <div class="relative w-full max-w-2xl bg-white rounded-2xl shadow-xl border border-slate-200/80 overflow-hidden max-h-[calc(100vh-2.5rem)] flex flex-col">

            <!-- ヘッダー -->
            <div class="shrink-0 px-5 py-3.5 bg-slate-50/70 border-b border-slate-200 flex items-center justify-between gap-2">
                <div class="flex items-center space-x-2 min-w-0">
                    <span class="text-lg shrink-0">🚚</span>
                    <h3 id="logistics-detail-modal-title" class="text-sm sm:text-base font-bold text-slate-900 truncate">
                        搬入出作業 詳細
                    </h3>
                </div>
                <button type="button" data-action="close-modal"
                    class="w-7 h-7 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 flex items-center justify-center transition text-sm cursor-pointer shrink-0"
                    title="閉じる">
                    ✕
                </button>
            </div>

            <!-- 本文（閲覧専用） -->
            <div class="overflow-y-auto flex-1 p-5 space-y-4 text-xs">
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span id="detail-op-phase" class="px-2 py-0.5 rounded-md text-[11px] font-bold border bg-slate-100 text-slate-700 border-slate-200">—</span>
                        <span id="detail-op-type" class="px-2 py-0.5 rounded-md text-[11px] font-bold border bg-slate-100 text-slate-700 border-slate-200">—</span>
                        <span id="detail-op-status" class="px-2 py-0.5 rounded-md text-[11px] font-bold border bg-slate-100 text-slate-700 border-slate-200">—</span>
                        <span id="detail-op-witness-badge" class="hidden px-2 py-0.5 rounded-md text-[11px] font-bold border bg-red-50 text-red-700 border-red-200">👁️ 立会必須</span>
                    </div>
                    <h4 id="detail-op-title" class="text-base font-bold text-slate-900">—</h4>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 bg-slate-50/80 border border-slate-200/80 rounded-xl p-3.5">
                    <div>
                        <span class="text-[11px] text-slate-400 block">実施日時</span>
                        <span id="detail-op-datetime" class="font-mono font-bold text-slate-800 block mt-0.5">—</span>
                    </div>
                    <div>
                        <span class="text-[11px] text-slate-400 block">担当班 / 作業主体</span>
                        <span id="detail-op-actor" class="font-bold text-slate-800 block mt-0.5">—</span>
                    </div>
                    <div>
                        <span class="text-[11px] text-slate-400 block">出発場所 (From)</span>
                        <span id="detail-op-from" class="font-bold text-slate-800 block mt-0.5">—</span>
                    </div>
                    <div>
                        <span class="text-[11px] text-slate-400 block">到着場所 (To)</span>
                        <span id="detail-op-to" class="font-bold text-slate-900 block mt-0.5">—</span>
                    </div>
                    <div class="sm:col-span-2">
                        <span class="text-[11px] text-slate-400 block">立会・責任者</span>
                        <span id="detail-op-witness-staff" class="font-bold text-slate-800 block mt-0.5">—</span>
                    </div>
                </div>

                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-slate-700">対象機材・荷物明細</span>
                        <span id="detail-op-items-summary" class="font-mono text-[11px] text-slate-500">0品目</span>
                    </div>
                    <div id="detail-op-items-list" class="divide-y divide-slate-100 border border-slate-200 rounded-xl overflow-hidden bg-white"></div>
                    <div id="detail-op-items-empty" class="hidden p-4 text-center text-slate-400 bg-slate-50 border border-slate-200 rounded-xl">
                        対象機材・荷物の明細は登録されていません。
                    </div>
                </div>

                <div>
                    <span class="text-[11px] font-bold text-slate-600 block mb-1">注意事項・申し送りメモ</span>
                    <div id="detail-op-notes" class="p-3 bg-slate-50 border border-slate-200/80 rounded-xl text-slate-700 whitespace-pre-wrap leading-relaxed">—</div>
                </div>
            </div>

            <!-- フッター（閲覧専用のため閉じるボタンのみ） -->
            <div class="shrink-0 px-5 py-3 bg-slate-50 border-t border-slate-200 flex justify-end">
                <x-ui.button variant="secondary" size="sm" type="button" data-action="close-modal">
                    閉じる
                </x-ui.button>
            </div>
        </div>
    </div>
</div>
