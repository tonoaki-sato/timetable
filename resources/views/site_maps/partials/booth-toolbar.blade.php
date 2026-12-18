<!-- 上部ドローツール・アクションバー（ブース・設備配置図） -->
<div class="bg-white border border-slate-200 rounded-xl px-2.5 py-2 shadow-2xs flex flex-wrap items-center justify-between gap-2 text-xs">
    <div class="flex flex-wrap items-center gap-1.5">
        <div class="inline-flex flex-wrap rounded-lg border border-slate-300 bg-slate-50 p-0.5 gap-0.5">
            <button type="button" id="btn-booth-mode-select"
                class="booth-mode-btn px-2 py-1 rounded-md font-bold bg-indigo-600 text-white transition cursor-pointer"
                data-mode="select"
                title="選択・移動モード (Vキー / 空白ドラッグで地図移動)">
                ↖ 選択
            </button>
            <button type="button" id="btn-booth-mode-callout"
                class="booth-mode-btn px-2 py-1 rounded-md font-bold text-slate-700 hover:bg-slate-200 transition cursor-pointer"
                data-mode="place_callout"
                title="クリックした位置に吹き出し（引出線あり）を配置 (Nキー)">
                💬 吹き出し
            </button>
            <button type="button" id="btn-booth-mode-note"
                class="booth-mode-btn px-2 py-1 rounded-md font-bold text-slate-700 hover:bg-slate-200 transition cursor-pointer"
                data-mode="place_note"
                title="クリックした位置に独立メモ（引出線なし）を配置 (Mキー)">
                📝 メモ
            </button>
        </div>

        <div class="h-4 w-px bg-slate-300"></div>

        <button type="button" id="btn-undo" disabled
            class="px-2 py-1 bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 rounded-lg font-bold disabled:opacity-40 disabled:cursor-not-allowed transition cursor-pointer"
            title="元に戻す (Ctrl+Z)">
            ↩ 戻す
        </button>
        <button type="button" id="btn-redo" disabled
            class="px-2 py-1 bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 rounded-lg font-bold disabled:opacity-40 disabled:cursor-not-allowed transition cursor-pointer"
            title="やり直し (Ctrl+Y)">
            ↪ やり直し
        </button>

        <div class="h-4 w-px bg-slate-300"></div>

        <button type="button" id="btn-place-next-adjacent" disabled
            class="px-2 py-1 bg-white border border-slate-300 hover:bg-indigo-50 text-slate-700 rounded-lg font-bold disabled:opacity-40 disabled:cursor-not-allowed transition cursor-pointer"
            title="次の未配置連番マスターを隣接配置 または 選択吹き出し・メモを複製 (Ctrl+D)">
            ⏭️ 次を隣接配置 / 複製
        </button>
        <button type="button" id="btn-rotate-selected" disabled
            class="px-2 py-1 bg-white border border-slate-300 hover:bg-indigo-50 text-slate-700 rounded-lg font-bold disabled:opacity-40 disabled:cursor-not-allowed transition cursor-pointer"
            title="45°回転 (Rキー)">
            ↻ 45°
        </button>
        <button type="button" id="btn-delete-selected" disabled
            class="px-2 py-1 bg-red-50 border border-red-200 hover:bg-red-600 hover:text-white text-red-700 rounded-lg font-bold disabled:opacity-40 disabled:cursor-not-allowed transition cursor-pointer"
            title="図面から配置解除・吹き出し削除 (Deleteキー)">
            🗑️ 配置解除
        </button>

        <div class="h-4 w-px bg-slate-300"></div>

        <div class="inline-flex items-center space-x-1" title="2個以上選択時に一括整列">
            <button type="button" id="btn-align-left" disabled
                class="px-2 py-1 bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 rounded-lg font-bold disabled:opacity-40 disabled:cursor-not-allowed transition cursor-pointer"
                title="左揃え">
                ⫷ 左揃
            </button>
            <button type="button" id="btn-align-top" disabled
                class="px-2 py-1 bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 rounded-lg font-bold disabled:opacity-40 disabled:cursor-not-allowed transition cursor-pointer"
                title="上揃え">
                ⊤ 上揃
            </button>
            <button type="button" id="btn-pack-vert" disabled
                class="px-2 py-1 bg-white border border-slate-300 hover:bg-indigo-50 text-slate-700 rounded-lg font-bold disabled:opacity-40 disabled:cursor-not-allowed transition cursor-pointer"
                title="縦に隙間なく密着連結">
                ⇕ 縦密着
            </button>
            <button type="button" id="btn-pack-horiz" disabled
                class="px-2 py-1 bg-white border border-slate-300 hover:bg-indigo-50 text-slate-700 rounded-lg font-bold disabled:opacity-40 disabled:cursor-not-allowed transition cursor-pointer"
                title="横に隙間なく密着連結">
                ⇔ 横密着
            </button>
        </div>
    </div>

    <div class="flex flex-wrap items-center gap-1.5">
        <button type="button" id="btn-toggle-hygiene"
            class="px-2.5 py-1 bg-sky-600 text-white border border-sky-600 rounded-lg font-bold shadow-2xs transition cursor-pointer"
            title="給水設備の半径20m衛生チェック円を表示/非表示">
            💧 20m衛生圏 ON
        </button>
        <button type="button" id="btn-toggle-snap"
            class="px-2.5 py-1 bg-emerald-600 text-white border border-emerald-600 rounded-lg font-bold shadow-2xs transition cursor-pointer"
            title="歩道レール・隣接ブースへの自動吸着ON/OFF">
            🧲 吸着 ON
        </button>

        <div class="h-4 w-px bg-slate-300"></div>

        <button type="button" id="btn-zoom-out" class="px-2 py-1 bg-white border border-slate-300 hover:bg-slate-100 rounded-lg font-bold cursor-pointer" title="縮小">－</button>
        <span id="zoom-level-text" class="px-2 py-1 font-mono font-bold text-slate-700 bg-slate-50 border border-slate-200 rounded-lg min-w-[50px] text-center">100%</span>
        <button type="button" id="btn-zoom-in" class="px-2 py-1 bg-white border border-slate-300 hover:bg-slate-100 rounded-lg font-bold cursor-pointer" title="拡大">＋</button>
        <button type="button" id="btn-zoom-100" class="px-2 py-1 bg-white border border-slate-300 hover:bg-slate-100 rounded-lg font-bold cursor-pointer" title="等倍">1:1</button>
        <button type="button" id="btn-zoom-fit" class="px-2 py-1 bg-white border border-slate-300 hover:bg-indigo-600 hover:text-white rounded-lg font-bold cursor-pointer" title="全体表示">🔲 全体</button>

        @can('update', $siteMap)
            <button type="button" id="btn-clear-all-placements"
                class="px-2 py-1 bg-white border border-red-200 hover:bg-red-50 text-red-600 rounded-lg font-bold transition cursor-pointer"
                title="この図面上の配置をすべて解除（マスターデータは残ります）">
                🧹 全解除
            </button>
        @endcan

        <span id="save-status-badge" class="px-2 py-1 bg-emerald-50 text-emerald-700 border border-emerald-200 rounded-lg font-bold text-[11px]">
            ✓ 保存済
        </span>
    </div>
</div>
