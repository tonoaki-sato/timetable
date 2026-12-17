<!-- 閲覧専用 ブース・設備詳細モーダル -->
<div id="modal-master-detail" class="hidden fixed inset-0 z-50 overflow-y-auto bg-slate-900/40 backdrop-blur-xs flex justify-center items-start sm:items-center p-3 sm:p-6 min-h-screen" role="dialog" aria-modal="true" aria-labelledby="detail-master-name">
    <div class="bg-white rounded-2xl max-w-lg w-full max-h-[90vh] flex flex-col shadow-xl border border-slate-200 my-auto overflow-hidden">
        <!-- 固定ヘッダー -->
        <div class="flex items-center justify-between border-b border-slate-200 p-4 bg-slate-50/70 shrink-0">
            <div class="flex items-center space-x-2.5 min-w-0">
                <span class="text-2xl shrink-0" id="detail-master-icon">🎪</span>
                <div class="min-w-0">
                    <div class="flex items-center space-x-1.5">
                        <span id="detail-master-code" class="px-1.5 py-0.5 rounded bg-slate-100 border border-slate-300 font-mono text-xs font-bold text-slate-800">A01</span>
                        <span id="detail-master-area" class="text-[11px] text-slate-500 font-bold">エリア</span>
                    </div>
                    <h3 id="detail-master-name" class="text-base font-bold text-slate-900 truncate mt-0.5">—</h3>
                </div>
            </div>
            <button type="button" id="detailModalCloseBtn" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg hover:bg-slate-100 transition cursor-pointer shrink-0">
                <span class="sr-only">閉じる</span>
                <span class="text-lg leading-none">✕</span>
            </button>
        </div>

        <!-- スクロール本文 -->
        <div class="p-4 sm:p-5 overflow-y-auto flex-1 space-y-3 text-xs">
            <div class="grid grid-cols-2 gap-2.5 bg-slate-50 border border-slate-200/80 rounded-xl p-3">
                <div>
                    <span class="text-[10px] text-slate-400 font-bold block">区分</span>
                    <span id="detail-master-category" class="font-bold text-slate-800">—</span>
                </div>
                <div>
                    <span class="text-[10px] text-slate-400 font-bold block">参加日程</span>
                    <span id="detail-master-participation-day" class="font-bold text-slate-800">—</span>
                </div>
                <div>
                    <span class="text-[10px] text-slate-400 font-bold block">設置形態</span>
                    <span id="detail-master-booth-type" class="font-bold text-slate-800">—</span>
                </div>
                <div>
                    <span class="text-[10px] text-slate-400 font-bold block">出店者</span>
                    <span id="detail-master-vendor" class="font-bold text-slate-800">—</span>
                </div>
                <div class="col-span-2">
                    <span class="text-[10px] text-slate-400 font-bold block">設置場所目安</span>
                    <span id="detail-master-location" class="font-bold text-slate-800">—</span>
                </div>
            </div>

            <!-- ござ市割当属性 (割当時のみ表示) -->
            <div id="detail-master-goza-box" class="hidden p-3 bg-orange-50/70 border border-orange-200 rounded-xl space-y-1.5">
                <div class="font-bold text-orange-900 flex items-center space-x-1">
                    <span>🎪</span>
                    <span>ござ市申込連動情報</span>
                    <span id="detail-master-goza-code" class="font-mono bg-white px-1.5 py-0.5 rounded border border-orange-200 text-[10px] text-orange-800"></span>
                </div>
                <div class="flex flex-wrap gap-1.5 text-[11px]">
                    <span id="detail-master-booth-units" class="px-2 py-0.5 rounded bg-white border border-orange-200 font-bold text-slate-700">1.0コマ</span>
                    <span id="detail-master-fire" class="px-2 py-0.5 rounded bg-white border border-orange-200 font-bold text-slate-700">—</span>
                    <span id="detail-master-own-storefront" class="hidden px-2 py-0.5 rounded bg-purple-100 text-purple-800 font-bold">🏪 商店街自店前</span>
                    <span id="detail-master-handwash" class="hidden px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-bold">🚰 店内手洗いあり</span>
                </div>
            </div>

            <!-- 資機材一覧 -->
            <div class="p-3 bg-sky-50/60 border border-sky-200 rounded-xl space-y-1.5">
                <div class="font-bold text-sky-900 flex items-center space-x-1">
                    <span>📦</span>
                    <span>使用資機材</span>
                </div>
                <div id="detail-master-equipments-list" class="flex flex-wrap gap-1.5 text-[11px]">
                    <span class="text-slate-400">登録なし</span>
                </div>
            </div>

            <!-- 備考 -->
            <div>
                <span class="text-[11px] font-bold text-slate-500 block mb-1">内容・特記事項・メモ</span>
                <div id="detail-master-notes" class="p-3 bg-slate-50 border border-slate-200/80 rounded-xl text-slate-700 whitespace-pre-wrap leading-relaxed max-h-36 overflow-y-auto">—</div>
            </div>
        </div>

        <!-- 固定フッター（閉じるのみ） -->
        <div class="px-4 py-3 bg-slate-50 border-t border-slate-200 flex justify-end shrink-0">
            <x-ui.button variant="secondary" size="sm" type="button" id="detailModalFooterCloseBtn">
                閉じる
            </x-ui.button>
        </div>
    </div>
</div>
