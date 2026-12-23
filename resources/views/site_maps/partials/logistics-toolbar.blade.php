<!-- 上部ツールバー（搬入・搬出経路図） -->
<div class="bg-white border border-slate-200 rounded-xl px-2.5 py-2 shadow-2xs flex flex-wrap items-center justify-between gap-2 text-xs">
    <div class="flex flex-wrap items-center gap-1.5">
        <div class="inline-flex flex-wrap rounded-lg border border-slate-300 bg-slate-50 p-0.5 gap-0.5">
            <button type="button" id="btn-logistics-mode-select"
                class="logistics-mode-btn px-2 py-1 rounded-md font-bold bg-indigo-600 text-white transition cursor-pointer"
                data-mode="select"
                title="選択・頂点移動・ラベル移動モード (Vキー / 空白ドラッグで地図移動)">
                ↖ 選択
            </button>
            <button type="button" id="btn-logistics-mode-draw-route"
                class="logistics-mode-btn px-2 py-1 rounded-md font-bold text-slate-700 hover:bg-slate-200 transition cursor-pointer"
                data-mode="draw_route"
                title="地図上を連続クリックして移動経路を描画 (Rキー / Shift押下で45°・90°拘束)">
                〰️ 経路描画
            </button>
            <button type="button" id="btn-logistics-mode-place-point"
                class="logistics-mode-btn px-2 py-1 rounded-md font-bold text-slate-700 hover:bg-slate-200 transition cursor-pointer"
                data-mode="place_point"
                title="クリックした位置に倉庫・荷捌き・会場拠点ポイントを配置 (Pキー)">
                📍 ポイント配置
            </button>
            <button type="button" id="btn-logistics-mode-place-callout"
                class="logistics-mode-btn px-2 py-1 rounded-md font-bold text-slate-700 hover:bg-slate-200 transition cursor-pointer"
                data-mode="place_callout"
                title="クリックした位置に注意事項吹き出しを配置 (Nキー)">
                💬 吹き出し
            </button>
            <button type="button" id="btn-logistics-mode-place-note"
                class="logistics-mode-btn px-2 py-1 rounded-md font-bold text-slate-700 hover:bg-slate-200 transition cursor-pointer"
                data-mode="place_note"
                title="クリックした位置に独立メモ（引出線なし）を配置 (Mキー)">
                📝 メモ
            </button>
        </div>

        <button type="button" id="btn-logistics-undo-vertex"
            class="hidden px-2 py-1 bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 rounded-lg font-bold transition cursor-pointer"
            title="描画中の直前1点を取り消します (Backspace)">
            ↩ 1点戻す
        </button>
        <button type="button" id="btn-logistics-finish-route"
            class="hidden px-2.5 py-1 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg font-bold shadow-2xs transition cursor-pointer"
            title="現在のクリック点を繋いで経路を確定します (Enter / ダブルクリック)">
            ✓ 経路を確定
        </button>
        <button type="button" id="btn-logistics-cancel-route"
            class="hidden px-2.5 py-1 bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 rounded-lg font-bold transition cursor-pointer"
            title="描画中の経路をキャンセルします (Esc)">
            ✕ 描画中止
        </button>

        <div class="h-4 w-px bg-slate-300"></div>

        <button type="button" id="btn-logistics-undo" disabled
            class="px-2 py-1 bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 rounded-lg font-bold disabled:opacity-40 disabled:cursor-not-allowed transition cursor-pointer"
            title="元に戻す (Ctrl+Z)">
            ↩ 戻す
        </button>
        <button type="button" id="btn-logistics-redo" disabled
            class="px-2 py-1 bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 rounded-lg font-bold disabled:opacity-40 disabled:cursor-not-allowed transition cursor-pointer"
            title="やり直す (Ctrl+Y / Ctrl+Shift+Z)">
            ↪ やり直す
        </button>

        <button type="button" id="btn-logistics-delete-selected" disabled
            class="px-2 py-1 bg-red-50 border border-red-200 hover:bg-red-600 hover:text-white text-red-700 rounded-lg font-bold disabled:opacity-40 disabled:cursor-not-allowed transition cursor-pointer"
            title="選択中の経路・ポイント・吹き出しを削除 (Deleteキー)">
            🗑️ 削除
        </button>
    </div>

    <div class="flex flex-wrap items-center gap-1.5">
        <button type="button" id="btn-logistics-toggle-snap"
            class="px-2.5 py-1 bg-cyan-600 text-white border border-cyan-600 rounded-lg font-bold shadow-2xs transition cursor-pointer"
            title="拠点ポイントへの自動吸着スナップを切替 (ON時は始点・終点を自動で拠点へ紐づけ)">
            🧲 スナップ ON
        </button>
        <button type="button" id="btn-logistics-toggle-booths"
            class="px-2.5 py-1 bg-white text-slate-600 border border-slate-300 rounded-lg font-bold shadow-2xs transition cursor-pointer"
            title="同年次のブース配置図を半透明参考レイヤーとして重ね表示 (PDF出力にも反映)">
            🎪 ブース参考 OFF
        </button>
        <button type="button" id="btn-logistics-toggle-eq-badges"
            class="px-2.5 py-1 bg-indigo-600 text-white border border-indigo-600 rounded-lg font-bold shadow-2xs transition cursor-pointer"
            title="地図上の各経路に積載機材の簡易バッジを表示/非表示 (PDF出力にも反映)">
            📦 機材バッジ ON
        </button>

        <label for="select-logistics-pdf-scope" class="sr-only">PDF出力範囲</label>
        <select id="select-logistics-pdf-scope"
            class="px-2 py-1 bg-white border border-slate-300 rounded-lg font-bold text-slate-700 text-[11px] cursor-pointer"
            title="PDFダウンロードボタンの出力対象フェーズを切替">
            <option value="all">📄 PDF: 全工程</option>
            <option value="filtered">📄 PDF: 表示中フェーズ</option>
        </select>

        <div class="h-4 w-px bg-slate-300"></div>

        <button type="button" id="btn-zoom-out" class="px-2 py-1 bg-white border border-slate-300 hover:bg-slate-100 rounded-lg font-bold cursor-pointer" title="縮小">－</button>
        <span id="zoom-level-text" class="px-2 py-1 font-mono font-bold text-slate-700 bg-slate-50 border border-slate-200 rounded-lg min-w-[50px] text-center">100%</span>
        <button type="button" id="btn-zoom-in" class="px-2 py-1 bg-white border border-slate-300 hover:bg-slate-100 rounded-lg font-bold cursor-pointer" title="拡大">＋</button>
        <button type="button" id="btn-zoom-100" class="px-2 py-1 bg-white border border-slate-300 hover:bg-slate-100 rounded-lg font-bold cursor-pointer" title="等倍">1:1</button>
        <button type="button" id="btn-zoom-fit" class="px-2 py-1 bg-white border border-slate-300 hover:bg-indigo-600 hover:text-white rounded-lg font-bold cursor-pointer" title="全体表示">🔲 全体</button>

        @can('update', $siteMap)
            <button type="button" id="btn-logistics-clear-all"
                class="px-2 py-1 bg-white border border-red-200 hover:bg-red-50 text-red-600 rounded-lg font-bold transition cursor-pointer"
                title="この図面上のすべての経路・ポイント・吹き出しを削除します">
                🧹 全解除
            </button>
        @endcan

        <span id="save-status-badge" class="px-2 py-1 bg-emerald-50 text-emerald-700 border border-emerald-200 rounded-lg font-bold text-[11px]">
            ✓ 保存済
        </span>
    </div>
</div>
