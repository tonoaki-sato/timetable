<!-- スタッフ閲覧専用 詳細モーダル -->
<div id="modal-staff-detail"
    role="dialog"
    aria-modal="true"
    aria-labelledby="staff-detail-modal-title"
    class="hidden fixed inset-0 z-50 overflow-y-auto">
    <div data-close-target="#modal-staff-detail" class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs transition-opacity cursor-pointer"></div>

    <div class="flex min-h-full items-center justify-center p-4">
        <div class="relative flex flex-col max-h-[calc(100vh-2rem)] sm:max-h-[calc(100vh-4rem)] w-full sm:max-w-lg transform overflow-hidden rounded-2xl bg-white text-left shadow-xl transition-all border border-slate-200 z-10">
            <!-- ヘッダー -->
            <div class="p-4 sm:p-5 border-b border-slate-100 flex items-start justify-between gap-3 bg-slate-50/70 shrink-0">
                <div class="min-w-0 space-y-1.5">
                    <div class="flex items-center space-x-2">
                        <span id="detail-staff-status-dot" class="inline-block w-2.5 h-2.5 rounded-full bg-emerald-500 shrink-0"></span>
                        <h3 id="staff-detail-modal-title" class="text-sm sm:text-base font-bold text-slate-900 break-words">スタッフ詳細</h3>
                    </div>
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span id="detail-staff-attribute-badge" class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold border bg-slate-100 text-slate-700 border-slate-200 whitespace-nowrap"></span>
                        <span id="detail-staff-status-badge" class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold border bg-emerald-50 text-emerald-700 border-emerald-200 whitespace-nowrap"></span>
                    </div>
                </div>
                <button type="button" data-close-target="#modal-staff-detail" aria-label="閉じる"
                    class="text-slate-400 hover:text-slate-600 transition cursor-pointer p-1 shrink-0">
                    ✕
                </button>
            </div>

            <!-- ボディ -->
            <div class="p-4 sm:p-5 space-y-4 text-xs flex-1 min-h-0 overflow-y-auto">
                <dl class="bg-slate-50 rounded-xl border border-slate-200/80 divide-y divide-slate-200/70">
                    <div class="px-3.5 py-2.5 flex flex-col sm:flex-row sm:items-center gap-1 sm:gap-4">
                        <dt class="text-[11px] font-bold text-slate-500 sm:w-36 shrink-0 whitespace-nowrap">👤 氏名</dt>
                        <dd id="detail-staff-name" class="text-xs font-bold text-slate-900 min-w-0 break-words">—</dd>
                    </div>
                    <div class="px-3.5 py-2.5 flex flex-col sm:flex-row sm:items-center gap-1 sm:gap-4">
                        <dt class="text-[11px] font-bold text-slate-500 sm:w-36 shrink-0 whitespace-nowrap">🔤 フリガナ</dt>
                        <dd id="detail-staff-kana" class="text-xs font-mono text-slate-700 min-w-0 break-words">—</dd>
                    </div>
                    <div class="px-3.5 py-2.5 flex flex-col sm:flex-row sm:items-center gap-1 sm:gap-4">
                        <dt class="text-[11px] font-bold text-slate-500 sm:w-36 shrink-0 whitespace-nowrap">🏢 所属団体・地域会等</dt>
                        <dd id="detail-staff-affiliation" class="text-xs text-slate-800 min-w-0 break-words">—</dd>
                    </div>
                    <div class="px-3.5 py-2.5 flex flex-col sm:flex-row sm:items-center gap-1 sm:gap-4">
                        <dt class="text-[11px] font-bold text-slate-500 sm:w-36 shrink-0 whitespace-nowrap">📝 登録経路</dt>
                        <dd id="detail-staff-registered-via" class="text-xs text-slate-700 whitespace-nowrap">—</dd>
                    </div>
                    <div class="px-3.5 py-2.5 flex flex-col sm:flex-row sm:items-center gap-1 sm:gap-4">
                        <dt class="text-[11px] font-bold text-slate-500 sm:w-36 shrink-0 whitespace-nowrap">🕒 最終アクセス日時</dt>
                        <dd id="detail-staff-last-accessed" class="text-xs font-mono text-slate-700 whitespace-nowrap">未アクセス</dd>
                    </div>
                    <div class="px-3.5 py-2.5 flex flex-col sm:flex-row sm:items-center gap-1 sm:gap-4">
                        <dt class="text-[11px] font-bold text-slate-500 sm:w-36 shrink-0 whitespace-nowrap">🪪 名札再発行状況</dt>
                        <dd id="detail-staff-reissue-status" class="text-xs text-slate-700 min-w-0 break-words">初回発行（未再発行）</dd>
                    </div>
                    <div class="px-3.5 py-2.5 flex flex-col sm:flex-row sm:items-center gap-1 sm:gap-4">
                        <dt class="text-[11px] font-bold text-slate-500 sm:w-36 shrink-0 whitespace-nowrap">📅 登録日時</dt>
                        <dd id="detail-staff-created-at" class="text-xs font-mono text-slate-600 whitespace-nowrap">—</dd>
                    </div>
                </dl>
            </div>

            <!-- フッター（閲覧専用：閉じるボタンのみ） -->
            <div class="px-4 sm:px-5 py-3 bg-slate-50 border-t border-slate-100 flex items-center justify-end shrink-0">
                <button type="button" data-close-target="#modal-staff-detail"
                    class="px-4 py-1.5 bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 rounded-lg text-xs font-bold transition cursor-pointer shadow-2xs whitespace-nowrap">
                    閉じる
                </button>
            </div>
        </div>
    </div>
</div>
