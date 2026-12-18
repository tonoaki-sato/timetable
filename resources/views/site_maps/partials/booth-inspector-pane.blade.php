<!-- 右ペイン: オブジェクト属性インスペクタ（2D幾何＋表示ラベル上書き専用） -->
<aside class="w-full lg:w-72 shrink-0 bg-white border border-slate-200 rounded-2xl shadow-xs flex flex-col overflow-hidden h-[78vh] min-h-[600px]">
    <div class="px-3 py-2.5 border-b border-slate-200 bg-slate-50/70 flex items-center justify-between shrink-0">
        <h2 class="text-xs font-bold text-slate-800 flex items-center space-x-1.5">
            <span>🎛️</span>
            <span>配置インスペクタ</span>
        </h2>
        <span id="inspector-selection-badge" class="hidden font-mono text-[10px] font-bold px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200">
            1件選択
        </span>
    </div>

    <div id="inspector-empty" class="flex-1 flex flex-col items-center justify-center p-5 text-center text-xs text-slate-400 space-y-2">
        <span class="text-3xl opacity-60">🖱️</span>
        <p class="font-bold text-slate-500">キャンバス上のオブジェクトを選択してください</p>
        <p class="text-[11px] leading-relaxed">
            左ペインのマスター一覧からドラッグ＆ドロップ、またはクリックで白地図へ配置できます。
        </p>
    </div>

    <div id="inspector-multi" class="hidden flex-1 p-3 space-y-3 text-xs overflow-y-auto">
        <div class="p-2.5 bg-indigo-50 border border-indigo-200 rounded-xl space-y-1">
            <div class="font-bold text-indigo-900">複数オブジェクト選択中</div>
            <p class="text-[11px] text-indigo-700">ドラッグで一括移動、または上の整列・密着連結ツールを利用できます。</p>
        </div>
        <div id="inspector-multi-color-group" class="p-2.5 bg-slate-50 border border-slate-200 rounded-xl space-y-2">
            <div class="font-bold text-slate-700">🎨 枠・文字色を一括変更</div>
            <div class="flex flex-wrap items-center gap-1.5">
                @foreach($placementColors as $color)
                    <button type="button"
                        data-color-value="{{ $color->value }}"
                        class="bulk-color-swatch-btn w-6 h-6 rounded-md border-2 border-white shadow-2xs cursor-pointer transition {{ $color->swatchBgClass() }}"
                        title="{{ $color->label() }}"></button>
                @endforeach
                <input type="color" id="bulk-color-picker" value="#0f172a"
                    class="w-7 h-6 p-0.5 bg-white border border-slate-300 rounded cursor-pointer"
                    title="任意の色を選択">
            </div>
            <button type="button" id="btn-bulk-color-reset"
                class="w-full py-1 px-2 bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 rounded-lg text-[11px] font-bold transition cursor-pointer">
                ↩ すべて自動（区分既定）に戻す
            </button>
        </div>
        <button type="button" id="btn-multi-delete"
            class="w-full py-2 px-3 bg-red-50 hover:bg-red-600 text-red-700 hover:text-white border border-red-200 rounded-xl font-bold transition cursor-pointer">
            🗑️ 選択オブジェクトの配置を一括解除
        </button>
    </div>

    <div id="inspector-single" class="hidden flex-1 flex flex-col min-h-0 overflow-hidden text-xs">
        <div class="flex-1 overflow-y-auto p-3 space-y-3">
            <div class="p-2.5 bg-slate-50 border border-slate-200 rounded-xl space-y-1.5">
                <div class="flex items-center justify-between gap-2">
                    <span id="inspector-master-category" class="px-1.5 py-0.5 rounded text-[10px] font-bold border bg-slate-100 text-slate-700">—</span>
                    <span id="inspector-master-participation-day" class="text-[10px] text-slate-500">—</span>
                </div>
                <div id="inspector-master-name" class="font-bold text-slate-900 text-xs leading-snug">—</div>
                <div class="flex items-center justify-between text-[10px] text-slate-500 pt-1 border-t border-slate-200/70">
                    <span id="inspector-master-area">—</span>
                    <a id="inspector-master-edit-link" href="#" class="font-bold text-indigo-600 hover:text-indigo-800 hover:underline">
                        マスター編集 →
                    </a>
                </div>
            </div>

            <div id="inspector-code-group" class="space-y-1">
                <label for="inspector-placement-code" class="block font-bold text-slate-700">図面コード（コマ番号・設備コード）</label>
                <input type="text" id="inspector-placement-code" maxlength="30"
                    placeholder="例: A01, B12, W-01"
                    class="w-full px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg font-mono uppercase text-xs text-slate-800 focus:outline-none focus:ring-1 focus:ring-indigo-500">
            </div>

            <div id="inspector-label-override-group" class="space-y-1">
                <label for="inspector-label-override" class="block font-bold text-slate-700">図面表示ラベル上書き</label>
                <textarea id="inspector-label-override" rows="2" maxlength="120"
                    placeholder="空欄時はマスター名・コードを表示"
                    class="w-full px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs text-slate-800 focus:outline-none focus:ring-1 focus:ring-indigo-500"></textarea>
                <p id="inspector-label-locked-notice" class="hidden text-[10px] text-slate-500 bg-slate-100 p-1.5 rounded-lg border border-slate-200">
                    🔒 通りブースコード（A01/B01等）および設備ピクトグラムの図面表記は図面コード固定です。
                </p>
            </div>

            <div>
                <label for="inspector-font-size" class="block font-bold text-slate-700 mb-1">文字サイズ (pt / 空欄は自動)</label>
                <input type="number" id="inspector-font-size" step="0.5" min="2" max="36" placeholder="自動"
                    class="w-full px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg font-mono text-slate-800 focus:outline-none focus:ring-1 focus:ring-indigo-500">
            </div>

            <div id="inspector-shape-group" class="space-y-1">
                <label for="inspector-shape" class="block font-bold text-slate-700">図形・シンボル形状</label>
                <select id="inspector-shape"
                    class="w-full px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs text-slate-800 focus:outline-none focus:ring-1 focus:ring-indigo-500">
                    @foreach($selectableShapes as $shape)
                        <option value="{{ $shape->value }}">{{ $shape->label() }}</option>
                    @endforeach
                </select>
                <p id="inspector-pictogram-notice" class="hidden text-[10px] text-sky-700 bg-sky-50 p-1.5 rounded-lg border border-sky-200">
                    🚰 専用ピクトグラム設備のため形状はマスター区分に応じて自動固定されます。
                </p>
            </div>

            <div id="inspector-color-group" class="space-y-1.5">
                <div class="flex items-center justify-between">
                    <span class="font-bold text-slate-700">🎨 枠・文字色</span>
                    <span id="inspector-color-status" class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 border border-slate-200">自動</span>
                </div>
                <div id="inspector-color-controls" class="space-y-1.5">
                    <div class="flex flex-wrap items-center gap-1.5">
                        @foreach($placementColors as $color)
                            <button type="button"
                                data-color-value="{{ $color->value }}"
                                class="insp-color-swatch-btn w-6 h-6 rounded-md border-2 border-white shadow-2xs cursor-pointer transition {{ $color->swatchBgClass() }}"
                                title="{{ $color->label() }}"></button>
                        @endforeach
                        <input type="color" id="inspector-color-picker" value="#0f172a"
                            class="w-7 h-6 p-0.5 bg-white border border-slate-300 rounded cursor-pointer"
                            title="任意の色を選択">
                    </div>
                    <button type="button" id="btn-inspector-color-reset"
                        class="w-full py-1 px-2 bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 rounded-lg text-[11px] font-bold disabled:opacity-40 disabled:cursor-not-allowed transition cursor-pointer">
                        ↩ 自動（区分既定）に戻す
                    </button>
                </div>
                <p id="inspector-color-pictogram-notice" class="hidden text-[10px] text-sky-700 bg-sky-50 p-1.5 rounded-lg border border-sky-200">
                    🚰 専用ピクトグラム設備のため配色は固定です。
                </p>
            </div>

            <div class="space-y-2 pt-2 border-t border-slate-200">
                <div class="font-bold text-slate-700">📐 幾何配置 (pt / SVG座標)</div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label for="inspector-pos-x" class="block text-[10px] font-bold text-slate-500 mb-0.5">X 座標</label>
                        <input type="number" id="inspector-pos-x" step="0.5"
                            class="w-full px-2 py-1 bg-white border border-slate-300 rounded-lg font-mono text-slate-800">
                    </div>
                    <div>
                        <label for="inspector-pos-y" class="block text-[10px] font-bold text-slate-500 mb-0.5">Y 座標</label>
                        <input type="number" id="inspector-pos-y" step="0.5"
                            class="w-full px-2 py-1 bg-white border border-slate-300 rounded-lg font-mono text-slate-800">
                    </div>
                    <div>
                        <label for="inspector-width" class="block text-[10px] font-bold text-slate-500 mb-0.5">幅 (pt)</label>
                        <input type="number" id="inspector-width" step="0.5" min="1"
                            class="w-full px-2 py-1 bg-white border border-slate-300 rounded-lg font-mono text-slate-800">
                    </div>
                    <div>
                        <label for="inspector-height" class="block text-[10px] font-bold text-slate-500 mb-0.5">高さ (pt)</label>
                        <input type="number" id="inspector-height" step="0.5" min="1"
                            class="w-full px-2 py-1 bg-white border border-slate-300 rounded-lg font-mono text-slate-800">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-2 items-end">
                    <div>
                        <label for="inspector-rotation" class="block text-[10px] font-bold text-slate-500 mb-0.5">回転角 (°)</label>
                        <input type="number" id="inspector-rotation" step="1"
                            class="w-full px-2 py-1 bg-white border border-slate-300 rounded-lg font-mono text-slate-800">
                    </div>
                    <label class="flex items-center space-x-1.5 py-1.5 cursor-pointer select-none">
                        <input type="checkbox" id="inspector-rotation-lock" class="rounded border-slate-300 text-indigo-600">
                        <span class="font-bold text-slate-700 text-[11px]">🔒 回転固定</span>
                    </label>
                </div>
            </div>

            <div id="inspector-hygiene-section" class="hidden p-2.5 bg-sky-50 border border-sky-200 rounded-xl space-y-2">
                <label class="flex items-center space-x-1.5 cursor-pointer select-none font-bold text-sky-900">
                    <input type="checkbox" id="inspector-show-hygiene-circle" class="rounded border-sky-400 text-sky-600">
                    <span>💧 半径20m衛生圏を表示する</span>
                </label>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label for="inspector-arc-start" class="block text-[10px] font-bold text-sky-800 mb-0.5">開始角 (°)</label>
                        <input type="number" id="inspector-arc-start" min="0" max="360" step="5"
                            class="w-full px-2 py-1 bg-white border border-sky-300 rounded-lg font-mono text-slate-800">
                    </div>
                    <div>
                        <label for="inspector-arc-end" class="block text-[10px] font-bold text-sky-800 mb-0.5">終了角 (°)</label>
                        <input type="number" id="inspector-arc-end" min="0" max="720" step="5"
                            class="w-full px-2 py-1 bg-white border border-sky-300 rounded-lg font-mono text-slate-800">
                    </div>
                </div>
            </div>
            <div class="pt-1">
                <button type="button" id="btn-booth-add-callout"
                    class="w-full py-1.5 px-2 bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-300 rounded-lg text-xs font-bold transition cursor-pointer">
                    💬 この配置に吹き出しを追加
                </button>
            </div>
        </div>

        <div class="p-3 border-t border-slate-200 bg-slate-50 shrink-0">
            <button type="button" id="btn-inspector-remove"
                class="w-full py-1.5 px-3 bg-red-50 hover:bg-red-600 text-red-700 hover:text-white border border-red-200 rounded-xl font-bold transition cursor-pointer">
                🗑️ 図面から配置解除（マスターは残ります）
            </button>
        </div>
    </div>

    <!-- 吹き出し・独立メモ選択時インスペクタ -->
    <div id="inspector-callout" class="hidden flex-1 flex-col min-h-0 overflow-hidden text-xs">
        @include('site_maps.partials.callout-inspector-form')
    </div>
</aside>
