<!-- 共有告知テキスト（LINE告知用）モーダル -->
<div id="modal-schedule-share"
    role="dialog"
    aria-modal="true"
    aria-labelledby="scheduleShareModalTitle"
    class="hidden fixed inset-0 z-50 overflow-y-auto">
    <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs transition-opacity" data-action="close-schedule-share-modal"></div>

    <div class="flex min-h-full items-center justify-center p-4">
        <div class="relative flex flex-col max-h-[calc(100vh-2rem)] w-full max-w-lg transform overflow-hidden rounded-2xl bg-slate-900 text-white text-left shadow-xl transition-all border border-slate-800 z-10">
            <!-- ヘッダー -->
            <div class="px-5 py-3.5 border-b border-slate-800 flex items-center justify-between gap-3 shrink-0">
                <div class="flex items-center space-x-2 min-w-0">
                    <span class="text-lg shrink-0">💬</span>
                    <div class="min-w-0">
                        <h3 id="scheduleShareModalTitle" class="text-sm font-bold text-white flex items-center space-x-1.5">
                            <span>共有告知テキスト</span>
                            <span class="text-[10px] bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 px-1.5 py-0.5 rounded font-mono">LINE告知用</span>
                        </h3>
                        <p id="shareModalScheduleTitle" class="text-[11px] text-slate-300 truncate mt-0.5"></p>
                    </div>
                </div>
                <button type="button" data-action="close-schedule-share-modal" class="text-slate-400 hover:text-white transition cursor-pointer p-1 shrink-0">
                    ✕
                </button>
            </div>

            <!-- 本文 -->
            <div class="p-4 sm:p-5 space-y-3 flex-1 min-h-0 overflow-y-auto">
                <div class="text-[11px] text-slate-400 font-mono" id="shareModalScheduleDatetime"></div>
                <div id="shareModalTextBox"
                    class="bg-slate-950/90 px-3.5 py-3 rounded-xl border border-slate-800 font-mono text-xs text-slate-100 whitespace-pre-wrap leading-relaxed select-all break-words"></div>
                <p class="text-[11px] text-slate-400 flex items-center space-x-1">
                    <span>💡</span>
                    <span>文面をクリックで全選択、または下のボタンでクリップボードにコピーできます</span>
                </p>
            </div>

            <!-- フッター -->
            <div class="px-5 py-3 bg-slate-950/60 border-t border-slate-800 flex items-center justify-end space-x-2 shrink-0">
                <button type="button" data-action="close-schedule-share-modal"
                    class="px-3.5 py-1.5 bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 rounded-lg text-xs font-bold transition cursor-pointer">
                    閉じる
                </button>
                <button type="button" id="btn-copy-share-text" data-action="copy-share-modal-text"
                    class="px-4 py-1.5 bg-emerald-600 hover:bg-emerald-500 text-white rounded-lg text-xs font-bold shadow-xs transition inline-flex items-center space-x-1.5 cursor-pointer">
                    <span>📋</span>
                    <span id="shareCopyBtnLabel">文面をコピー</span>
                </button>
            </div>
        </div>
    </div>
</div>
