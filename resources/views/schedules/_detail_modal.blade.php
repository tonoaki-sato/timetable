<!-- スケジュール閲覧専用 詳細モーダル -->
<div id="modal-schedule-detail"
    role="dialog"
    aria-modal="true"
    aria-labelledby="scheduleDetailTitle"
    class="hidden fixed inset-0 z-50 overflow-y-auto">
    <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs transition-opacity" data-action="close-schedule-detail-modal"></div>

    <div class="flex min-h-full items-center justify-center p-4">
        <div class="relative flex flex-col max-h-[calc(100vh-2rem)] sm:max-h-[calc(100vh-4rem)] w-full max-w-2xl transform overflow-hidden rounded-2xl bg-white text-left shadow-xl transition-all border border-slate-200 z-10">
            <!-- ヘッダー -->
            <div class="p-4 sm:p-5 border-b border-slate-100 flex items-start justify-between gap-3 bg-slate-50/70 shrink-0">
                <div class="min-w-0 space-y-1.5">
                    <div class="flex items-center space-x-2">
                        <span id="detailCategoryIcon" class="text-xl shrink-0">📅</span>
                        <h3 class="text-sm sm:text-base font-bold text-slate-900 break-words" id="scheduleDetailTitle">スケジュール詳細</h3>
                    </div>
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span id="detailCategoryBadge" class="px-2 py-0.5 rounded text-[11px] font-bold border inline-flex items-center space-x-1 bg-slate-100 text-slate-700 border-slate-200 whitespace-nowrap"></span>
                        <span id="detailStatusBadge" class="px-2 py-0.5 rounded text-[11px] font-bold border inline-flex items-center space-x-1 bg-slate-100 text-slate-700 border-slate-200 whitespace-nowrap"></span>
                        <span id="detailTodayBadge" class="hidden px-2 py-0.5 rounded text-[11px] font-bold bg-red-50 text-red-700 border border-red-200 whitespace-nowrap">本日開催</span>
                        <span id="detailScheduleId" class="text-[11px] text-slate-400 font-mono whitespace-nowrap"></span>
                    </div>
                </div>
                <button type="button" data-action="close-schedule-detail-modal" class="text-slate-400 hover:text-slate-600 transition cursor-pointer p-1 shrink-0">
                    ✕
                </button>
            </div>

            <!-- ボディ -->
            <div class="p-4 sm:p-5 space-y-4 text-xs flex-1 min-h-0 overflow-y-auto">
                <!-- タイムテーブル連動バナー -->
                <div id="detailTimetableBanner" class="hidden bg-gradient-to-r from-red-50 to-indigo-50 border border-red-200/80 rounded-xl p-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                    <div class="flex items-center space-x-2.5">
                        <span class="text-lg p-1 bg-white rounded-lg shadow-2xs border border-red-200 shrink-0">🏮</span>
                        <div>
                            <div class="flex items-center space-x-2">
                                <h4 class="text-xs font-bold text-slate-900 whitespace-nowrap">タイムテーブル連動</h4>
                                <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-red-100 text-red-800 whitespace-nowrap">公式運行枠</span>
                            </div>
                            <p class="text-[11px] text-slate-600 mt-0.5">
                                運行表と自動同期されています。班編成や削除は運行管理から行えます。
                            </p>
                        </div>
                    </div>
                    <div class="flex items-center space-x-1.5 shrink-0">
                        <a id="detailTimetableShowLink" href="#"
                            class="px-2.5 py-1 bg-white hover:bg-slate-50 text-indigo-700 border border-indigo-200 rounded-lg text-xs font-bold transition shadow-2xs inline-flex items-center space-x-1 whitespace-nowrap">
                            <span>⏱️</span>
                            <span>運行表</span>
                        </a>
                        <a id="detailTimetableMatrixLink" href="#"
                            class="px-2.5 py-1 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-xs font-bold transition shadow-2xs inline-flex items-center space-x-1 whitespace-nowrap">
                            <span>📊</span>
                            <span>進行マトリクス</span>
                        </a>
                    </div>
                </div>

                <!-- 基本情報（折り返しを防ぐ1行1項目の定義リスト形式） -->
                <dl class="bg-slate-50 rounded-xl border border-slate-200/80 divide-y divide-slate-200/70">
                    <div class="px-3.5 py-2.5 flex flex-col sm:flex-row sm:items-center gap-1 sm:gap-4">
                        <dt class="text-[11px] font-bold text-slate-500 sm:w-36 shrink-0 whitespace-nowrap">📅 開催日時・期間</dt>
                        <dd id="detailFormattedDatetime" class="text-xs font-bold text-slate-900 font-mono sm:whitespace-nowrap">—</dd>
                    </div>

                    <div class="px-3.5 py-2.5 flex flex-col sm:flex-row sm:items-center gap-1 sm:gap-4">
                        <dt class="text-[11px] font-bold text-slate-500 sm:w-36 shrink-0 whitespace-nowrap">📍 開催場所</dt>
                        <dd id="detailLocationFull" class="text-xs font-bold text-slate-900 min-w-0 break-words">—</dd>
                    </div>

                    <div class="px-3.5 py-2.5 flex flex-col sm:flex-row sm:items-center gap-1 sm:gap-4">
                        <dt class="text-[11px] font-bold text-slate-500 sm:w-36 shrink-0 whitespace-nowrap">👤 担当</dt>
                        <dd class="flex flex-wrap items-center gap-x-2 gap-y-1 min-w-0">
                            <span id="detailAssigneeName" class="text-xs font-bold text-slate-900 whitespace-nowrap">—</span>
                            <span id="detailAssigneeAffiliation" class="hidden px-1.5 py-0.5 rounded bg-white border border-slate-200 text-[11px] text-slate-500 whitespace-nowrap"></span>
                        </dd>
                    </div>
                </dl>

                <!-- 詳細説明・議題 -->
                <div>
                    <h4 class="text-xs font-bold text-slate-700 mb-1">📝 詳細説明・議題・アジェンダ</h4>
                    <div id="detailDescription" class="px-3 py-2.5 bg-slate-50/80 border border-slate-200 rounded-xl text-xs text-slate-800 leading-relaxed whitespace-pre-wrap break-words">
                        詳細説明の登録はありません。
                    </div>
                </div>

                <!-- メタ情報 -->
                <div class="pt-2.5 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-400">
                    <div class="whitespace-nowrap">
                        <span>登録ユーザー: </span>
                        <span id="detailCreatorName" class="font-medium text-slate-600">システム</span>
                    </div>
                    <div class="whitespace-nowrap">
                        <span>登録日時: </span>
                        <span id="detailCreatedAt" class="font-mono text-slate-600">-</span>
                    </div>
                </div>
            </div>

            <!-- フッター（閲覧専用：編集・削除は置かず共有告知とiCalのみ） -->
            <div class="px-4 sm:px-5 py-3 bg-slate-50 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 shrink-0">
                <div class="flex items-center space-x-2">
                    <a id="detailIcsLink" href="#"
                        class="inline-flex items-center space-x-1 px-3 py-1.5 bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 rounded-lg text-xs font-bold transition shadow-2xs whitespace-nowrap">
                        <span>📅</span>
                        <span>カレンダー追加 (.ics)</span>
                    </a>
                    <button type="button" id="detailOpenShareBtn" data-action="open-share-from-detail"
                        class="hidden items-center space-x-1 px-3 py-1.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 rounded-lg text-xs font-bold transition cursor-pointer shadow-2xs whitespace-nowrap">
                        <span>💬</span>
                        <span>共有告知テキスト</span>
                    </button>
                </div>

                <button type="button" data-action="close-schedule-detail-modal"
                    class="px-3.5 py-1.5 bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 rounded-lg text-xs font-bold transition cursor-pointer shadow-2xs whitespace-nowrap">
                    閉じる
                </button>
            </div>
        </div>
    </div>
</div>
