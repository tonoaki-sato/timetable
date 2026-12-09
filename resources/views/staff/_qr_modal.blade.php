<!-- スタッフ QRコード・URL・名札ダウンロード・再発行モーダル -->
<div id="modal-staff-qr"
    role="dialog"
    aria-modal="true"
    aria-labelledby="staff-qr-modal-title"
    class="hidden fixed inset-0 z-50 overflow-y-auto">
    <div data-close-target="#modal-staff-qr" class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs transition-opacity cursor-pointer"></div>

    <div class="flex min-h-full items-center justify-center p-4">
        <div class="relative flex flex-col max-h-[calc(100vh-2rem)] sm:max-h-[calc(100vh-4rem)] w-full sm:max-w-lg transform overflow-hidden rounded-2xl bg-white text-left shadow-xl transition-all border border-slate-200 z-10">
            <!-- ヘッダー -->
            <div class="p-4 sm:p-5 border-b border-slate-100 flex items-start justify-between gap-3 bg-slate-50/70 shrink-0">
                <div class="min-w-0 space-y-1.5">
                    <h3 id="staff-qr-modal-title" class="text-sm sm:text-base font-bold text-slate-900 flex items-center space-x-2">
                        <span>🔳</span>
                        <span>マイタイムテーブル QRコード</span>
                    </h3>
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span id="qr-modal-staff-name" class="text-xs font-bold text-slate-800">—</span>
                        <span id="qr-modal-attribute-badge" class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold border bg-slate-100 text-slate-700 border-slate-200"></span>
                        <span id="qr-modal-status-badge" class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold border bg-emerald-50 text-emerald-700 border-emerald-200"></span>
                    </div>
                </div>
                <button type="button" data-close-target="#modal-staff-qr" aria-label="閉じる"
                    class="text-slate-400 hover:text-slate-600 transition cursor-pointer p-1 shrink-0">
                    ✕
                </button>
            </div>

            <!-- ボディ -->
            <div class="p-4 sm:p-5 space-y-4 text-xs flex-1 min-h-0 overflow-y-auto">
                <!-- 再発行完了バナー -->
                <div id="qr-modal-reissue-banner" class="hidden p-3 bg-amber-50 border border-amber-300 rounded-xl text-amber-900 space-y-1">
                    <div class="font-bold flex items-center space-x-1.5">
                        <span>⚠️</span>
                        <span>名札トークンのセキュリティ再発行が完了しました</span>
                    </div>
                    <p class="text-[11px] text-amber-800 leading-relaxed">
                        以前の古いQRコード・URLはすべて無効化（404）されました。下の「名札PDFをダウンロード」から新しい名札カードを印刷してください。
                    </p>
                </div>

                <!-- 停止中スタッフ注意バナー -->
                <div id="qr-modal-inactive-notice" class="hidden p-3 bg-slate-100 border border-slate-300 rounded-xl text-slate-700 text-[11px] leading-relaxed">
                    ⚠️ このスタッフは現在「停止中」のため、本人専用マイタイムテーブルURLへアクセスしても 404（無効）となります。
                </div>

                <!-- エラー表示 -->
                <div id="qr-modal-error" class="hidden p-3 bg-red-50 border border-red-200 text-red-700 rounded-xl text-xs"></div>

                <!-- ローディング表示 -->
                <div id="qr-modal-loading" class="py-10 text-center text-slate-500 text-xs">
                    QRコードを読み込み中...
                </div>

                <!-- QRコンテンツ本体 -->
                <div id="qr-modal-content" class="hidden space-y-4">
                    <!-- QRコード画像 -->
                    <div class="bg-slate-50 p-4 rounded-xl border border-slate-200/80 text-center space-y-2">
                        <img id="qr-modal-image" src="" alt="マイタイムテーブルQRコード"
                            class="w-48 h-48 mx-auto rounded-lg bg-white p-1.5 border border-slate-200">
                        <p class="text-[11px] text-slate-500 leading-relaxed">
                            スタッフ本人のスマートフォンで読み取ると、パスワード不要で専用マイタイムテーブルページを直接開けます。
                        </p>
                    </div>

                    <!-- 本人専用URL -->
                    <div class="space-y-1.5">
                        <label for="qr-modal-shift-url" class="block text-[11px] font-bold text-slate-700">
                            📱 本人専用 マイタイムテーブル確認URL
                        </label>
                        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                            <input type="text" id="qr-modal-shift-url" readonly value=""
                                class="flex-1 px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-xs font-mono text-slate-700">
                            <div class="flex items-center space-x-2 shrink-0">
                                <button type="button" id="qr-modal-copy-url-btn"
                                    class="px-3 py-2 bg-white hover:bg-slate-50 text-indigo-700 border border-indigo-200 rounded-lg text-xs font-bold transition flex items-center space-x-1 cursor-pointer whitespace-nowrap">
                                    <span>📋</span>
                                    <span id="qr-modal-copy-url-text">URLコピー</span>
                                </button>
                                <a id="qr-modal-open-url-link" href="#" target="_blank" rel="noopener noreferrer"
                                    class="px-3 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-xs font-bold transition flex items-center space-x-1 whitespace-nowrap">
                                    <span>開く</span>
                                    <span>↗</span>
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- 再発行ステータス & 操作 -->
                    <div class="pt-3 border-t border-slate-100 space-y-3">
                        <div class="flex items-center justify-between gap-2 text-[11px]">
                            <span class="text-slate-500 font-bold">名札・トークン発行状況</span>
                            <span id="qr-modal-reissue-status" class="font-medium text-slate-700">初回発行（未再発行）</span>
                        </div>

                        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                            <a id="qr-modal-download-card-link" href="#"
                                class="flex-1 py-2.5 px-4 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold shadow-xs transition flex items-center justify-center space-x-1.5 whitespace-nowrap">
                                <span>📄</span>
                                <span>名札PDFをダウンロード</span>
                            </a>

                            <button type="button" id="qr-modal-reissue-btn"
                                class="hidden py-2.5 px-3.5 bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 rounded-xl text-xs font-bold transition items-center justify-center space-x-1 cursor-pointer whitespace-nowrap">
                                <span>⚠️</span>
                                <span>名札紛失・セキュリティ再発行</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- フッター -->
            <div class="px-4 sm:px-5 py-3 bg-slate-50 border-t border-slate-100 flex items-center justify-end shrink-0">
                <button type="button" data-close-target="#modal-staff-qr"
                    class="px-4 py-1.5 bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 rounded-lg text-xs font-bold transition cursor-pointer shadow-2xs whitespace-nowrap">
                    閉じる
                </button>
            </div>
        </div>
    </div>
</div>
