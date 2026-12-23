<x-ui.modal id="modal-staff-qr" title="マイシフトQRコード提示" icon="🔳" max-width="sm">
    <div class="space-y-4 text-center text-xs">
        <div>
            <div id="staff-qr-modal-name" class="text-base font-black text-slate-900">スタッフ名</div>
            <div class="text-[11px] text-slate-500 mt-0.5">スマホで読み取り・ブックマークをご案内ください</div>
        </div>

        <div id="staff-qr-modal-svg" class="mx-auto inline-flex items-center justify-center rounded-2xl border border-slate-200 bg-white p-3 shadow-xs min-h-[180px] min-w-[180px]">
            <span class="text-slate-400">読み込み中...</span>
        </div>

        <div class="flex items-center justify-center gap-2">
            <button type="button" id="staff-qr-copy-url-btn"
                    class="rounded-xl border border-indigo-200 bg-indigo-50 hover:bg-indigo-100 px-3 py-1.5 text-xs font-bold text-indigo-700 cursor-pointer">
                URLをコピー
            </button>
            <x-ui.button variant="secondary" data-close-target="#modal-staff-qr">閉じる</x-ui.button>
        </div>
    </div>
</x-ui.modal>
