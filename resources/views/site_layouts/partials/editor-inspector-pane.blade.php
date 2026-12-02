<!-- 3. 右ペイン: 常時表示プロパティ・インスペクタ -->
<aside class="w-full lg:w-64 bg-white border border-slate-200 rounded-2xl p-3 shadow-2xs shrink-0 flex flex-col space-y-3 overflow-y-auto max-h-[78vh]">
    <div class="pb-2 border-b border-slate-100 flex items-center justify-between">
        <span class="text-xs font-bold text-slate-800">⚙️ プロパティ・インスペクタ</span>
        <span id="inspector-selection-badge" class="text-[10px] px-1.5 py-0.5 bg-slate-100 text-slate-600 rounded font-bold">未選択</span>
    </div>

    <!-- A. 未選択時: 全体サマリー & 衛生20mチェック -->
    <div id="inspector-empty-state" class="space-y-3 text-xs">
        <div class="p-2.5 bg-slate-50 border border-slate-200 rounded-xl space-y-1.5">
            <div class="font-bold text-slate-700">📊 図面配置サマリー</div>
            <div class="flex justify-between text-slate-600"><span>総配置オブジェクト:</span><span id="summary-total-count" class="font-bold font-mono text-slate-900">0</span></div>
            <div class="flex justify-between text-red-600"><span>🔴 赤枠 (屋外調理):</span><span id="summary-red-count" class="font-bold font-mono">0</span></div>
            <div class="flex justify-between text-emerald-600"><span>🟢 緑枠 (調理済品):</span><span id="summary-green-count" class="font-bold font-mono">0</span></div>
            <div class="flex justify-between text-blue-600"><span>💧 手洗い・洗浄設備:</span><span id="summary-water-count" class="font-bold font-mono">0</span></div>
        </div>

        <div id="hygiene-check-box" class="p-2.5 bg-sky-50 border border-sky-200 rounded-xl space-y-1">
            <div class="font-bold text-sky-900">🩺 食品衛生 20m圏チェック</div>
            <p id="hygiene-check-status" class="text-[11px] text-sky-800 leading-relaxed">検証中...</p>
            <ul id="hygiene-warning-list" class="text-[10px] text-red-700 font-mono space-y-0.5 max-h-32 overflow-y-auto"></ul>
        </div>

        <p class="text-[11px] text-slate-400 leading-relaxed">
            左の「📋 配置台帳」から未配置のブース・設備をクリックまたはドラッグして白地図へ配置できます。
        </p>
    </div>

    <!-- B. 単一選択時: インスペクタフォーム -->
    <div id="inspector-single-form" class="hidden space-y-3 text-xs">
        <!-- 台帳連動情報カード (台帳アイテム選択時のみ表示) -->
        <div id="insp-ledger-card" class="hidden p-2.5 bg-indigo-50/70 border border-indigo-200 rounded-xl space-y-1.5 text-[11px]">
            <div class="flex items-center justify-between gap-1">
                <span id="insp-ledger-code" class="font-mono font-bold px-1.5 py-0.5 bg-white border border-indigo-200 text-indigo-800 rounded">--</span>
                <span id="insp-ledger-category" class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-white border border-slate-200 text-slate-700 truncate">--</span>
            </div>
            <div id="insp-ledger-name" class="font-bold text-slate-900 text-xs leading-snug">--</div>
            <div class="text-[10px] text-slate-600 space-y-0.5">
                <div>📐 <span id="insp-ledger-area">--</span> / <span id="insp-ledger-booth-type">--</span></div>
                <div id="insp-ledger-location-row" class="hidden">📍 <span id="insp-ledger-location"></span></div>
                <div id="insp-ledger-notes-row" class="hidden text-slate-700">📝 <span id="insp-ledger-notes"></span></div>
                <div id="insp-ledger-flags" class="flex flex-wrap gap-1 pt-0.5"></div>
                <div id="insp-ledger-memo-row" class="hidden text-amber-800 bg-amber-50 border border-amber-200 rounded px-1.5 py-1 mt-1">💬 <span id="insp-ledger-memo"></span></div>
            </div>
            <div class="pt-1 border-t border-indigo-100 flex justify-end">
                <a id="insp-ledger-edit-link" href="#" class="text-[10px] font-bold text-indigo-700 hover:underline">📋 配置一覧で確認 ↗</a>
            </div>
        </div>

        <!-- シンボル種別 (台帳非ピクトグラム連動時は切替可能) -->
        <div>
            <div class="text-[10px] font-bold text-slate-400">シンボル種別</div>
            <div id="insp-shape-name" class="font-bold text-slate-800">--</div>
            <div id="insp-shape-type-wrap" class="hidden mt-1">
                <select id="insp-shape-type" class="w-full px-2 py-1 text-xs bg-slate-50 border border-slate-300 rounded-lg focus:ring-1 focus:ring-indigo-500">
                    @foreach($iconDefinitions->whereIn('icon_key', ['booth_with_tent', 'booth_standard', 'tent_2x15_horiz', 'tent_2x15_vert', 'tent_3m', 'tent_1x15_vert', 'kitchen_car']) as $def)
                        <option value="{{ $def->icon_key }}">{{ $def->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <!-- 表示テキスト -->
        <div id="insp-display-text-wrap">
            <div class="flex items-center justify-between mb-1">
                <label for="insp-display-text" class="block text-[11px] font-bold text-slate-700">表示テキスト（改行可）</label>
                <span id="insp-display-text-lock-badge" class="hidden text-[9px] px-1.5 py-0.2 bg-slate-100 text-slate-500 border border-slate-200 rounded font-bold">台帳コード連動</span>
            </div>
            <textarea id="insp-display-text" rows="2"
                class="w-full px-2.5 py-1.5 text-xs bg-slate-50 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:bg-white"></textarea>
        </div>

        <!-- カラーテーマ (補助図形のみ編集可能、台帳連動時は区分色に自動連動) -->
        <div id="insp-color-wrap">
            <div class="flex items-center justify-between mb-1">
                <span class="text-[11px] font-bold text-slate-700">カラーテーマ</span>
                <span id="insp-color-note" class="text-[10px] text-slate-400"></span>
            </div>
            <div id="insp-color-buttons" class="grid grid-cols-6 gap-1.5">
                <button type="button" data-color="red" class="insp-color-btn h-6 rounded-md bg-red-600 border-2 border-transparent cursor-pointer" title="赤"></button>
                <button type="button" data-color="green" class="insp-color-btn h-6 rounded-md bg-emerald-600 border-2 border-transparent cursor-pointer" title="緑"></button>
                <button type="button" data-color="black" class="insp-color-btn h-6 rounded-md bg-slate-900 border-2 border-transparent cursor-pointer" title="黒"></button>
                <button type="button" data-color="cyan" class="insp-color-btn h-6 rounded-md bg-cyan-500 border-2 border-transparent cursor-pointer" title="水色"></button>
                <button type="button" data-color="orange" class="insp-color-btn h-6 rounded-md bg-orange-500 border-2 border-transparent cursor-pointer" title="橙"></button>
                <button type="button" data-color="blue" class="insp-color-btn h-6 rounded-md bg-blue-600 border-2 border-transparent cursor-pointer" title="青"></button>
            </div>
        </div>

        <!-- 角度 & 通りロック -->
        <div class="grid grid-cols-2 gap-2">
            <div>
                <label for="insp-rotation" class="block text-[11px] font-bold text-slate-700 mb-1">回転角度</label>
                <select id="insp-rotation" class="w-full px-2 py-1 text-xs bg-slate-50 border border-slate-300 rounded-lg">
                    <option value="0">0°</option>
                    <option value="45">45°</option>
                    <option value="90">90°</option>
                    <option value="135">135°</option>
                    <option value="180">180°</option>
                    <option value="225">225°</option>
                    <option value="270">270°</option>
                    <option value="315">315°</option>
                </select>
            </div>
            <div>
                <label for="insp-font-size" class="block text-[11px] font-bold text-slate-700 mb-1">文字pt(空=自動)</label>
                <input type="number" id="insp-font-size" step="0.5" min="3" max="24"
                    class="w-full px-2 py-1 text-xs bg-slate-50 border border-slate-300 rounded-lg" placeholder="自動">
            </div>
        </div>

        <label class="flex items-center space-x-1.5 text-[11px] font-bold text-slate-600 cursor-pointer">
            <input type="checkbox" id="insp-rotation-locked" class="rounded border-slate-300 text-indigo-600">
            <span>通り沿い平行ロック (回転不可)</span>
        </label>

        <!-- 寸法 (pt / m) -->
        <div class="grid grid-cols-2 gap-2">
            <div>
                <label for="insp-width-m" class="block text-[11px] font-bold text-slate-700 mb-1">幅 (m)</label>
                <input type="number" id="insp-width-m" step="0.1" min="0.5"
                    class="w-full px-2 py-1 text-xs font-mono bg-slate-50 border border-slate-300 rounded-lg">
            </div>
            <div>
                <label for="insp-height-m" class="block text-[11px] font-bold text-slate-700 mb-1">奥行 (m)</label>
                <input type="number" id="insp-height-m" step="0.1" min="0.5"
                    class="w-full px-2 py-1 text-xs font-mono bg-slate-50 border border-slate-300 rounded-lg">
            </div>
        </div>

        <!-- 給水20m円設定 (water_supply時のみ表示) -->
        <div id="insp-water-options" class="hidden p-2 bg-sky-50 border border-sky-200 rounded-lg space-y-1.5">
            <label class="flex items-center space-x-1.5 text-[11px] font-bold text-sky-900 cursor-pointer">
                <input type="checkbox" id="insp-show-hygiene-circle" class="rounded border-sky-300 text-sky-600">
                <span>20m衛生サークルを描画</span>
            </label>
            <div>
                <label for="insp-arc-mode" class="block text-[10px] font-bold text-sky-800 mb-0.5">円弧向き</label>
                <select id="insp-arc-mode" class="w-full px-2 py-1 text-[11px] bg-white border border-sky-300 rounded">
                    <option value="0,360">全円 (360°)</option>
                    <option value="90,270">左半円 (通り西側向け)</option>
                    <option value="-90,90">右半円 (通り東側向け)</option>
                </select>
            </div>
        </div>

        <!-- 図面備考 -->
        <div>
            <label for="insp-notes" class="block text-[11px] font-bold text-slate-700 mb-1">図面配置メモ</label>
            <textarea id="insp-notes" rows="2" class="w-full px-2 py-1 text-xs bg-slate-50 border border-slate-300 rounded-lg" placeholder="配置上の申し送り事項等"></textarea>
        </div>

        <!-- マップから外す / 削除 -->
        <div class="pt-1 border-t border-slate-100">
            <button type="button" id="btn-insp-remove"
                class="w-full py-1.5 px-2 bg-red-50 hover:bg-red-600 hover:text-white text-red-700 border border-red-200 rounded-lg text-[11px] font-bold transition cursor-pointer">
                ↩️ マップから外す（未配置に戻す）
            </button>
        </div>
    </div>

    <!-- C. 複数選択時: 一括操作パネル -->
    <div id="inspector-multi-panel" class="hidden space-y-3 text-xs">
        <p id="insp-multi-count" class="font-bold text-indigo-700 bg-indigo-50 p-2 rounded-lg border border-indigo-100">
            0件を選択中
        </p>
        <div id="insp-multi-color-wrap">
            <span class="block text-[11px] font-bold text-slate-700 mb-1">一括カラー変更（補助図形のみ適用）</span>
            <div class="grid grid-cols-5 gap-1.5">
                <button type="button" data-bulk-color="red" class="bulk-color-btn h-6 rounded-md bg-red-600 cursor-pointer" title="すべて赤に"></button>
                <button type="button" data-bulk-color="green" class="bulk-color-btn h-6 rounded-md bg-emerald-600 cursor-pointer" title="すべて緑に"></button>
                <button type="button" data-bulk-color="black" class="bulk-color-btn h-6 rounded-md bg-slate-900 cursor-pointer" title="すべて黒に"></button>
                <button type="button" data-bulk-color="cyan" class="bulk-color-btn h-6 rounded-md bg-cyan-500 cursor-pointer" title="すべて水色に"></button>
                <button type="button" data-bulk-color="orange" class="bulk-color-btn h-6 rounded-md bg-orange-500 cursor-pointer" title="すべて橙に"></button>
            </div>
        </div>
        <p class="text-[11px] text-slate-500">
            上部ツールバーの「左揃」「上揃」「縦密着」「横密着」ボタンで一括整列できます。
        </p>
    </div>
</aside>
