@props([])

{{-- タスク詳細閲覧モーダル（読み取り専用） --}}
<div id="task-detail-modal"
     class="fixed inset-0 z-50 overflow-y-auto hidden"
     role="dialog"
     aria-modal="true"
     aria-labelledby="detail-modal-title">
    <div class="flex min-h-screen items-end justify-center px-4 pt-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px] transition-opacity js-modal-close"
             data-modal-target="task-detail-modal"></div>

        <span class="hidden sm:inline-block sm:h-screen sm:align-middle" aria-hidden="true">&#8203;</span>

        <div class="relative inline-block w-full max-w-xl transform overflow-hidden rounded-2xl bg-white text-left align-bottom shadow-2xl ring-1 ring-slate-200 transition-all sm:my-8 sm:align-middle">
            {{-- ヘッダー --}}
            <div class="flex items-start justify-between border-b border-slate-100 bg-slate-50/70 px-6 py-4">
                <div class="min-w-0 pr-3">
                    <div class="mb-1.5 flex flex-wrap items-center gap-1.5">
                        <span id="detail-modal-lane-badge"
                              class="inline-flex items-center gap-1 rounded-full border border-indigo-200 bg-indigo-50 px-2.5 py-0.5 text-[11px] font-bold text-indigo-700">
                            担当班
                        </span>
                        <span id="detail-modal-type-badge"
                              class="inline-flex items-center rounded-full border border-slate-200 bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-700">
                            ⚡ スポット
                        </span>
                        <span id="detail-modal-critical-badge"
                              class="hidden inline-flex items-center rounded-full border border-rose-200 bg-rose-100 px-2 py-0.5 text-[11px] font-bold text-rose-700">
                            🚨 最優先
                        </span>
                    </div>
                    <h3 id="detail-modal-title" class="text-lg font-bold text-slate-900 break-words">
                        タスク詳細
                    </h3>
                </div>
                <button type="button"
                        class="js-modal-close shrink-0 rounded-lg p-1.5 text-slate-400 hover:bg-slate-200/70 hover:text-slate-700 transition"
                        data-modal-target="task-detail-modal"
                        aria-label="閉じる">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            {{-- 本文（読み取り専用） --}}
            <div class="px-6 py-5 space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="rounded-xl border border-slate-200 bg-slate-50/60 px-3.5 py-2.5">
                        <div class="text-[11px] font-semibold text-slate-500">時間帯</div>
                        <div id="detail-modal-time" class="mt-0.5 font-mono text-sm font-bold text-slate-900">
                            --:-- 〜 --:--
                        </div>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-slate-50/60 px-3.5 py-2.5">
                        <div class="text-[11px] font-semibold text-slate-500">必要人員</div>
                        <div id="detail-modal-people" class="mt-0.5 text-sm font-bold text-slate-900">
                            -
                        </div>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-slate-50/60 px-3.5 py-2.5">
                        <div class="text-[11px] font-semibold text-slate-500">実施場所</div>
                        <div id="detail-modal-location" class="mt-0.5 text-sm font-semibold text-slate-800">
                            指定なし
                        </div>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-slate-50/60 px-3.5 py-2.5">
                        <div id="detail-modal-lead-label" class="text-[11px] font-semibold text-slate-500">班責任者</div>
                        <div id="detail-modal-lead-staff" class="mt-0.5 text-sm font-semibold text-slate-800">
                            未設定
                        </div>
                    </div>
                </div>

                <div>
                    <div class="mb-1.5 text-xs font-bold text-slate-600">作業内容・注意事項</div>
                    <div id="detail-modal-content"
                         class="min-h-[4.5rem] whitespace-pre-wrap rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-3 text-sm leading-relaxed text-slate-700">
                        （作業内容の登録はありません）
                    </div>
                </div>
            </div>

            {{-- フッター（閉じるのみ） --}}
            <div class="flex items-center justify-end border-t border-slate-100 bg-slate-50 px-6 py-4">
                <button type="button"
                        class="js-modal-close rounded-lg border border-slate-300 bg-white px-5 py-2 text-xs font-bold text-slate-700 hover:bg-slate-100 transition"
                        data-modal-target="task-detail-modal">
                    閉じる
                </button>
            </div>
        </div>
    </div>
</div>
