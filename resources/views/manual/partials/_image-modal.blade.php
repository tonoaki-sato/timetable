<!-- 画像拡大プレビューモーダル -->
<div id="imageModal"
    class="hidden fixed inset-0 z-50 bg-slate-950/85 backdrop-blur-xs flex items-center justify-center p-4 sm:p-6 print:hidden"
    role="dialog"
    aria-modal="true"
    aria-labelledby="modalCaption">
    <div class="relative max-w-6xl w-full bg-slate-900 border border-slate-700 rounded-2xl overflow-hidden shadow-2xl">
        <div class="flex items-center justify-between gap-3 px-4 py-2.5 border-b border-slate-800 text-xs">
            <div id="modalCaption" class="font-bold text-slate-100 truncate">🖼️ 画像プレビュー</div>
            <button type="button"
                data-action="close-modal"
                aria-label="拡大プレビューを閉じる"
                class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-600 font-bold transition cursor-pointer shrink-0">
                ✕ 閉じる (Esc)
            </button>
        </div>
        <div class="p-2 sm:p-4 max-h-[82vh] overflow-auto bg-slate-950/60 flex items-center justify-center">
            <img id="modalImage" src="" alt="拡大画像プレビュー" class="max-w-full h-auto rounded-lg border border-slate-800">
        </div>
    </div>
</div>
