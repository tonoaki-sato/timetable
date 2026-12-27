@php
    $canEdit = auth()->user()?->can('update', $visitorMap) ?? false;
    $editorDataJson = json_encode($editorData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE);
    $routesJson = json_encode([
        'data' => route('visitor-maps.data', $visitorMap),
        'updateMap' => route('visitor-maps.update', $visitorMap),
        'baseMap' => route('visitor-maps.base-map.update', $visitorMap),
        'syncPreview' => route('visitor-maps.sync-preview', $visitorMap),
        'syncApply' => route('visitor-maps.sync-apply', $visitorMap),
        'autoAlign' => route('visitor-maps.auto-align', $visitorMap),
        'restorePositions' => route('visitor-maps.restore-positions', $visitorMap),
        'spotsStore' => route('visitor-maps.spots.store', $visitorMap),
        'spotsRenumber' => route('visitor-maps.spots.renumber', $visitorMap),
        'spotsRestoreNumbers' => route('visitor-maps.spots.restore-numbers', $visitorMap),
        'spotsSwap' => route('visitor-maps.spots.swap-positions', $visitorMap),
        'spotsBaseUrl' => url("/visitor-maps/{$visitorMap->id}/spots"),
        'facilitiesStore' => route('visitor-maps.facilities.store', $visitorMap),
        'facilitiesBaseUrl' => url("/visitor-maps/{$visitorMap->id}/facilities"),
        'categoriesStore' => route('visitor-maps.categories.store', $visitorMap),
        'categoriesBaseUrl' => url("/visitor-maps/{$visitorMap->id}/categories"),
    ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE);
@endphp

<x-layouts.app title="来場者マップ編集: {{ $visitorMap->title }}">
<div id="visitor-map-editor-root"
    data-editor="{{ $editorDataJson }}"
    data-routes="{{ $routesJson }}"
    data-can-edit="{{ $canEdit ? '1' : '0' }}"
    class="max-w-[1600px] mx-auto px-3 sm:px-5 py-3 space-y-2.5">

    <!-- ヘッダー＆操作ツールバー -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-2xs p-3 space-y-2.5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="min-w-0 flex items-center gap-2.5">
                <a href="{{ route('visitor-maps.index', ['festival_edition_id' => $visitorMap->festival_edition_id]) }}"
                    class="px-2.5 py-1 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-xs font-bold text-slate-700 shrink-0">
                    ← 一覧
                </a>
                <h1 id="editor-map-title" class="font-extrabold text-sm sm:text-base text-slate-900 truncate">{{ $visitorMap->title }}</h1>
                <span id="editor-save-indicator" class="text-[11px] font-semibold px-2 py-0.5 rounded-full bg-slate-100 text-slate-600">読込完了</span>
            </div>

            <div class="flex flex-wrap items-center gap-1.5 text-xs">
                <a href="{{ route('visitor-maps.preview', $visitorMap) }}"
                    class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-900 text-white font-bold transition">
                    👁️ 仕上がり確認
                </a>
                <a href="{{ route('visitor-maps.pdf', $visitorMap) }}"
                    class="px-3 py-1.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white font-bold transition">
                    📥 PDF出力
                </a>
            </div>
        </div>

        <!-- セカンダリツールバー（表裏切替 / 急な変更対応ツール） -->
        <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-100 text-xs">
            <div class="flex flex-wrap items-center gap-1.5">
                <div class="inline-flex rounded-lg border border-slate-300 bg-slate-100 p-0.5" role="group">
                    <button type="button" id="btn-section-north"
                        class="px-2.5 py-1 rounded-md font-bold bg-indigo-600 text-white cursor-pointer transition">
                        表面：北側（宿場ちゃん）
                    </button>
                    <button type="button" id="btn-section-south"
                        class="px-2.5 py-1 rounded-md font-bold text-slate-700 hover:text-slate-900 cursor-pointer transition">
                        裏面：南側（宿場くん）
                    </button>
                </div>

                @if($canEdit)
                    <button type="button" id="btn-open-base-map-modal"
                        class="px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 font-bold text-slate-700 cursor-pointer">
                        🗺️ ベース地図・キャラ画像
                    </button>
                    <button type="button" id="btn-open-sync-modal"
                        class="px-2.5 py-1.5 rounded-lg border border-indigo-300 bg-indigo-50 hover:bg-indigo-100 font-bold text-indigo-800 cursor-pointer">
                        🔄 会場配置・白地図と同期
                    </button>
                    <button type="button" id="btn-toggle-snap"
                        class="px-2.5 py-1.5 rounded-lg border border-emerald-400 bg-emerald-50 hover:bg-emerald-100 font-bold text-emerald-800 cursor-pointer">
                        🧲 吸着・重なり防止: ON
                    </button>
                    <button type="button" id="btn-auto-align"
                        class="px-2.5 py-1.5 rounded-lg border border-sky-300 bg-sky-50 hover:bg-sky-100 font-bold text-sky-800 cursor-pointer">
                        📐 整列・重なり解消
                    </button>
                    <button type="button" id="btn-toggle-swap-mode"
                        class="px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 font-bold text-slate-700 cursor-pointer">
                        ⇄ 2スポット位置入替
                    </button>
                    <button type="button" id="btn-renumber-spots"
                        title="地図の配置順（北側→南側、A列→B列→駐車場の左→右）で1から再付番（非表示分は番号を詰めて末尾へ退避）"
                        class="px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 font-bold text-slate-700 cursor-pointer">
                        🔢 連番整理
                    </button>
                    <button type="button" id="btn-undo-action" disabled
                        class="px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 font-bold text-slate-500 disabled:opacity-40 cursor-pointer">
                        ↩ 元に戻す
                    </button>
                    <button type="button" id="btn-insert-timestamp"
                        class="px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 font-semibold text-slate-700 cursor-pointer">
                        🕒 更新日時をフッターに挿入
                    </button>
                @endif
            </div>

            <div class="flex items-center gap-1.5 font-mono text-[11px] text-slate-600">
                <button type="button" id="btn-zoom-out" class="px-2 py-1 rounded border border-slate-300 bg-white hover:bg-slate-50 cursor-pointer">－</button>
                <span id="zoom-readout" class="px-1.5 font-bold">100%</span>
                <button type="button" id="btn-zoom-in" class="px-2 py-1 rounded border border-slate-300 bg-white hover:bg-slate-50 cursor-pointer">＋</button>
                <button type="button" id="btn-zoom-reset" class="px-2 py-1 rounded border border-slate-300 bg-white hover:bg-slate-50 cursor-pointer">幅に合わせる</button>
            </div>
        </div>
    </div>

    <!-- 2カラム エディタ本体（左：一覧 ／ 右：上段ワイドSVG＋下段横長インスペクタ） -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-3 items-start">
        <!-- 左ペイン：スポット / 施設 / カテゴリ一覧 -->
        <aside class="lg:col-span-3 bg-white rounded-xl border border-slate-200 shadow-2xs p-2.5 space-y-2.5 text-xs">
            <div class="grid grid-cols-3 gap-1 bg-slate-100 p-1 rounded-lg font-bold">
                <button type="button" data-left-tab="spots" class="js-left-tab py-1 rounded-md bg-white text-slate-900 shadow-2xs cursor-pointer">スポット</button>
                <button type="button" data-left-tab="facilities" class="js-left-tab py-1 rounded-md text-slate-600 cursor-pointer">施設</button>
                <button type="button" data-left-tab="categories" class="js-left-tab py-1 rounded-md text-slate-600 cursor-pointer">カテゴリ</button>
            </div>

            <!-- タブ1: スポット一覧 -->
            <div id="left-panel-spots" class="space-y-2">
                <div class="flex items-center gap-1.5">
                    <input type="text" id="spot-search-input" placeholder="🔍 店名・番号・ブース検索..."
                        class="flex-1 min-w-0 px-2.5 py-1.5 bg-slate-50 border border-slate-300 rounded-lg text-xs text-slate-900 placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500 transition">
                    @if($canEdit)
                        <button type="button" id="btn-add-spot"
                            class="px-2.5 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-bold shrink-0 transition cursor-pointer">
                            ＋追加
                        </button>
                    @endif
                </div>
                <div id="spots-list-container" class="space-y-1 max-h-[700px] overflow-y-auto pr-0.5"></div>
            </div>

            <!-- タブ2: 施設一覧 -->
            <div id="left-panel-facilities" class="hidden space-y-2">
                @if($canEdit)
                    <div class="p-2.5 rounded-xl bg-slate-50/80 border border-slate-200 space-y-2">
                        <label for="new-facility-kind" class="block text-[11px] font-bold text-slate-700">施設ピンを追加（現在表示面）</label>
                        <div class="flex items-center gap-1.5">
                            <select id="new-facility-kind"
                                class="flex-1 min-w-0 px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500 transition cursor-pointer">
                                @foreach($editorData['options']['facility_kinds'] as $fk)
                                    <option value="{{ $fk['value'] }}">{{ $fk['badge'] }} {{ $fk['label'] }}</option>
                                @endforeach
                            </select>
                            <button type="button" id="btn-add-facility"
                                class="px-2.5 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-bold shrink-0 transition cursor-pointer">
                                配置
                            </button>
                        </div>
                    </div>
                @endif
                <div id="facilities-list-container" class="space-y-1 max-h-[620px] overflow-y-auto pr-0.5"></div>
            </div>

            <!-- タブ3: カテゴリ設定 -->
            <div id="left-panel-categories" class="hidden space-y-2">
                <div id="categories-list-container" class="space-y-1.5 max-h-[540px] overflow-y-auto"></div>
                @if($canEdit)
                    <form id="form-add-category" class="p-2.5 rounded-xl bg-slate-50/80 border border-slate-200 space-y-2">
                        <label for="new-cat-name" class="block text-[11px] font-bold text-slate-700">カテゴリ追加</label>
                        <div class="flex items-center gap-1.5">
                            <input type="text" id="new-cat-name" placeholder="カテゴリ名" required
                                class="flex-1 min-w-0 px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500 transition">
                            <input type="color" id="new-cat-color" value="#0D9488" aria-label="カテゴリ色"
                                class="w-9 h-8 p-0.5 rounded-lg border border-slate-300 bg-white cursor-pointer shrink-0">
                        </div>
                        <button type="submit" class="w-full py-1.5 rounded-lg bg-slate-800 hover:bg-slate-900 text-white font-bold transition cursor-pointer">追加する</button>
                    </form>
                @endif
            </div>
        </aside>

        <!-- 右メイン領域：上段ワイドSVG ＋ 下段横長インスペクタ -->
        <div class="lg:col-span-9 space-y-3 min-w-0">
            <!-- 上段：ネイティブSVGキャンバス -->
            <section class="bg-white rounded-xl border border-slate-200 shadow-2xs p-2.5 space-y-2">
                <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-600 px-1">
                    <span id="canvas-mode-banner" class="font-semibold">ドラッグでピン・施設位置を移動（Alt押下で吸着一時解除） ／ クリックで下欄を編集</span>
                    <span id="canvas-coord-readout" class="font-mono text-slate-500">960 × 330</span>
                </div>

                <div id="visitor-canvas-viewport" class="w-full overflow-auto rounded-xl border border-[#8B2620] bg-[#F9F2E2] p-2">
                    <svg id="visitor-editor-svg"
                        viewBox="0 0 960 330"
                        width="960"
                        height="330"
                        shape-rendering="geometricPrecision"
                        text-rendering="geometricPrecision"
                        xmlns="http://www.w3.org/2000/svg"
                        class="block mx-auto select-none">
                        <g id="layer-base-map"></g>
                        <g id="layer-guides" pointer-events="none"></g>
                        <g id="layer-leader-lines"></g>
                        <g id="layer-facilities"></g>
                        <g id="layer-spots"></g>
                    </svg>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-500 px-1">
                    <span>※矢印キーで選択ピン微調整（Shift+矢印で大きく移動）／ ドラッグ中はA列・B列・駐車場へ自動吸着＆重なり回避</span>
                    <span id="editor-footer-preview" class="truncate">{{ $visitorMap->footer_note }}</span>
                </div>
            </section>

            <!-- 下段：選択アイテム横長インスペクタ＋カードプレビュー -->
            <section id="editor-inspector-panel" class="bg-white rounded-xl border border-slate-200 shadow-xs p-4 text-xs">
                <div id="inspector-empty" class="py-6 px-4 text-center space-y-1.5">
                    <div class="text-xl">📍</div>
                    <div class="text-xs font-bold text-slate-600">
                        左の一覧または地図上のピン・施設をクリックすると、ここに詳細編集フォームが表示されます。
                    </div>
                    <div class="text-[11px] text-slate-400">
                        クリックで選択 ／ 矢印キーで微調整 ／ Alt押下で吸着解除
                    </div>
                </div>

                <!-- スポットインスペクタ -->
                <form id="inspector-spot-form" class="hidden space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-2.5 border-b border-slate-200/80">
                        <div class="flex items-center gap-2">
                            <span id="insp-spot-pin-dot"
                                class="w-6 h-6 rounded-full bg-indigo-600 text-white font-extrabold text-[11px] inline-flex items-center justify-center shadow-2xs shrink-0">1</span>
                            <span class="font-extrabold text-sm text-slate-900">ピン <span id="insp-spot-badge" class="font-mono text-indigo-700">#1</span></span>
                            <span id="insp-booth-badge" class="px-2 py-0.5 rounded-md bg-slate-100 border border-slate-200 font-mono text-[11px] text-slate-700">-</span>
                        </div>
                        <span id="insp-spot-coords" class="px-2 py-0.5 rounded-md bg-slate-100 border border-slate-200 font-mono text-[11px] text-slate-600">X: - / Y: -</span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-12 gap-3.5 items-stretch">
                        <!-- 左列：基本配置・分類 -->
                        <div class="md:col-span-5 rounded-xl bg-slate-50/70 border border-slate-200/80 p-3 space-y-2.5">
                            <div class="text-[11px] font-extrabold text-slate-600 flex items-center gap-1">
                                <span>📍</span>
                                <span>基本配置・分類</span>
                            </div>

                            <div class="grid grid-cols-2 gap-2.5">
                                <div>
                                    <label for="insp-map-section" class="block text-[11px] font-bold text-slate-700 mb-1">掲載面</label>
                                    <select id="insp-map-section"
                                        class="w-full px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500 transition cursor-pointer">
                                        <option value="north">表面：北側</option>
                                        <option value="south">裏面：南側</option>
                                    </select>
                                </div>
                                <div>
                                    <label for="insp-pin-number" class="block text-[11px] font-bold text-slate-700 mb-1">ピン番号</label>
                                    <input type="number" id="insp-pin-number" min="1" max="999"
                                        class="w-full px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs font-mono text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500 transition">
                                </div>
                            </div>

                            <div>
                                <label for="insp-category-id" class="block text-[11px] font-bold text-slate-700 mb-1">カテゴリ色分け</label>
                                <select id="insp-category-id"
                                    class="w-full px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500 transition cursor-pointer"></select>
                            </div>

                            <div>
                                <label for="insp-name" class="block text-[11px] font-bold text-slate-700 mb-1">
                                    店舗・スポット名 <span class="text-red-500">*</span>
                                </label>
                                <input type="text" id="insp-name" maxlength="100" required placeholder="例: 焼き鳥 ほづみ"
                                    class="w-full px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500 transition">
                            </div>
                        </div>

                        <!-- 右列：掲載テキスト＆表示オプション -->
                        <div class="md:col-span-7 rounded-xl bg-slate-50/70 border border-slate-200/80 p-3 space-y-2.5">
                            <div class="text-[11px] font-extrabold text-slate-600 flex items-center gap-1">
                                <span>📝</span>
                                <span>掲載テキスト・表示オプション</span>
                            </div>

                            <div>
                                <label for="insp-sub-category" class="block text-[11px] font-bold text-slate-700 mb-1">小分類 / エリア（任意）</label>
                                <input type="text" id="insp-sub-category" maxlength="60" placeholder="例: A列 東側歩道 / 飲食"
                                    class="w-full px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500 transition">
                            </div>

                            <div>
                                <label for="insp-description" class="block text-[11px] font-bold text-slate-700 mb-1">紹介文・取扱品目（カード2行目）</label>
                                <textarea id="insp-description" rows="2" maxlength="500" placeholder="例: 炭火やきとり・生ビール"
                                    class="w-full px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500 transition resize-y"></textarea>
                            </div>

                            <div>
                                <div class="block text-[11px] font-bold text-slate-700 mb-1.5">表示オプション</div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <label for="insp-show-on-map"
                                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 bg-white text-slate-700 font-semibold whitespace-nowrap shrink-0 cursor-pointer hover:border-indigo-300 hover:bg-indigo-50/40 has-[:checked]:border-indigo-400 has-[:checked]:bg-indigo-50 has-[:checked]:text-indigo-900 transition select-none">
                                        <input type="checkbox" id="insp-show-on-map" class="h-3.5 w-3.5 rounded border border-slate-300 accent-indigo-600 shrink-0">
                                        <span class="whitespace-nowrap">ピン表示</span>
                                    </label>
                                    <label for="insp-show-in-cards"
                                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 bg-white text-slate-700 font-semibold whitespace-nowrap shrink-0 cursor-pointer hover:border-indigo-300 hover:bg-indigo-50/40 has-[:checked]:border-indigo-400 has-[:checked]:bg-indigo-50 has-[:checked]:text-indigo-900 transition select-none">
                                        <input type="checkbox" id="insp-show-in-cards" class="h-3.5 w-3.5 rounded border border-slate-300 accent-indigo-600 shrink-0">
                                        <span class="whitespace-nowrap">カード掲載</span>
                                    </label>
                                    <label for="insp-is-cancelled"
                                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 bg-white text-red-700 font-bold whitespace-nowrap shrink-0 cursor-pointer hover:border-red-300 hover:bg-red-50/40 has-[:checked]:border-red-400 has-[:checked]:bg-red-50 has-[:checked]:text-red-800 transition select-none">
                                        <input type="checkbox" id="insp-is-cancelled" class="h-3.5 w-3.5 rounded border border-red-300 accent-red-600 shrink-0">
                                        <span class="whitespace-nowrap">当日休止</span>
                                    </label>
                                    <label for="insp-show-leader"
                                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 bg-white text-slate-700 font-semibold whitespace-nowrap shrink-0 cursor-pointer hover:border-indigo-300 hover:bg-indigo-50/40 has-[:checked]:border-indigo-400 has-[:checked]:bg-indigo-50 has-[:checked]:text-indigo-900 transition select-none">
                                        <input type="checkbox" id="insp-show-leader" class="h-3.5 w-3.5 rounded border border-slate-300 accent-indigo-600 shrink-0">
                                        <span class="whitespace-nowrap">引き出し線</span>
                                    </label>
                                </div>
                            </div>

                            <div>
                                <div class="block text-[11px] font-bold text-slate-700 mb-1.5">併設設備（カード表示）</div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <label for="insp-has-free-toilet"
                                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 bg-white text-slate-700 font-semibold whitespace-nowrap shrink-0 cursor-pointer hover:border-teal-300 hover:bg-teal-50/40 has-[:checked]:border-teal-500 has-[:checked]:bg-teal-50 has-[:checked]:text-teal-900 transition select-none">
                                        <input type="checkbox" id="insp-has-free-toilet" class="h-3.5 w-3.5 rounded border border-slate-300 accent-teal-700 shrink-0">
                                        <span class="inline-flex items-center justify-center rounded-full bg-[#0F766E] px-1.5 py-0.5 text-[9px] font-extrabold text-white leading-none shrink-0">WC</span>
                                        <span class="whitespace-nowrap">無料トイレ</span>
                                    </label>
                                    <label for="insp-has-paid-toilet"
                                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 bg-white text-slate-700 font-semibold whitespace-nowrap shrink-0 cursor-pointer hover:border-amber-300 hover:bg-amber-50/40 has-[:checked]:border-amber-500 has-[:checked]:bg-amber-50 has-[:checked]:text-amber-900 transition select-none">
                                        <input type="checkbox" id="insp-has-paid-toilet" class="h-3.5 w-3.5 rounded border border-slate-300 accent-amber-700 shrink-0">
                                        <span class="inline-flex items-center justify-center rounded-full bg-[#B45309] px-1.5 py-0.5 text-[9px] font-extrabold text-white leading-none shrink-0">WC</span>
                                        <span class="whitespace-nowrap">100円トイレ</span>
                                    </label>
                                    <label for="insp-has-nursing-room"
                                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 bg-white text-slate-700 font-semibold whitespace-nowrap shrink-0 cursor-pointer hover:border-pink-300 hover:bg-pink-50/40 has-[:checked]:border-pink-500 has-[:checked]:bg-pink-50 has-[:checked]:text-pink-900 transition select-none">
                                        <input type="checkbox" id="insp-has-nursing-room" class="h-3.5 w-3.5 rounded border border-slate-300 accent-pink-700 shrink-0">
                                        <span class="inline-flex items-center justify-center rounded-full bg-[#BE185D] px-1.5 py-0.5 text-[9px] font-extrabold text-white leading-none shrink-0">授乳</span>
                                        <span class="whitespace-nowrap">授乳室</span>
                                    </label>
                                </div>
                                <p class="text-[10px] text-slate-500 mt-1">※「無料トイレ」「100円トイレ」はいずれか一方のみ選択可（チェック項目をカード右余白に縦並びアイコン表示）</p>
                            </div>
                        </div>
                    </div>

                    <!-- 下段：印刷実寸相当のカード仕上がりイメージ＆操作ボタン -->
                    <div class="rounded-xl bg-slate-50/70 border border-slate-200/80 p-3 flex flex-col lg:flex-row lg:items-end justify-between gap-4">
                        <div class="min-w-0 space-y-1.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-[11px] font-extrabold text-slate-600 inline-flex items-center gap-1">
                                    <span>👁️</span>
                                    <span>カード仕上がりイメージ</span>
                                </span>
                                <span id="insp-card-preview-spec"
                                    class="px-2 py-0.5 rounded bg-amber-100/80 border border-amber-300/70 font-mono text-[10px] font-bold text-amber-900 whitespace-nowrap">
                                    実寸目安
                                </span>
                            </div>
                            <div class="inline-block max-w-full overflow-x-auto rounded-lg bg-[#FBF7EC] border border-[#DEC99B] p-2.5">
                                <div id="insp-card-preview" class="rounded-[6px] border bg-white pl-2.5 pr-1.5 py-1 shadow-2xs flex flex-row items-center gap-1.5 box-border max-w-full">
                                    <div class="flex-1 min-w-0 flex flex-col justify-center">
                                        <div id="insp-card-preview-title" class="font-extrabold truncate leading-tight min-w-0"></div>
                                        <div id="insp-card-preview-desc" class="truncate leading-tight mt-0.5"></div>
                                    </div>
                                    <div id="insp-card-preview-badges" class="flex flex-col items-center justify-center shrink-0"></div>
                                </div>
                            </div>
                            <p class="text-[10px] text-slate-500">設定中の用紙サイズ・列数に応じた印刷実寸相当（96dpi基準）で表示します。</p>
                        </div>

                        @if($canEdit)
                            <div class="flex items-center justify-end gap-2.5 shrink-0">
                                <button type="button" id="btn-delete-spot"
                                    class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-lg bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 font-bold whitespace-nowrap shrink-0 transition cursor-pointer">
                                    <span>🗑️</span>
                                    <span>削除</span>
                                </button>
                                <button type="submit"
                                    class="inline-flex items-center justify-center gap-1.5 px-5 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-bold shadow-xs whitespace-nowrap shrink-0 transition cursor-pointer">
                                    <span>💾</span>
                                    <span>変更を保存</span>
                                </button>
                            </div>
                        @endif
                    </div>
                </form>

                <!-- 施設インスペクタ -->
                <form id="inspector-facility-form" class="hidden space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-2.5 border-b border-slate-200/80">
                        <div class="flex items-center gap-2">
                            <span id="insp-fac-badge-dot" class="px-2 py-0.5 rounded bg-teal-700 text-white font-extrabold text-[11px] shrink-0">施設</span>
                            <span class="font-extrabold text-sm text-slate-900">施設アイコン編集</span>
                        </div>
                        <span id="insp-fac-coords" class="px-2 py-0.5 rounded-md bg-slate-100 border border-slate-200 font-mono text-[11px] text-slate-600">X: - / Y: -</span>
                    </div>
                    <div class="rounded-xl bg-slate-50/70 border border-slate-200/80 p-3 space-y-3">
                        <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
                            <div class="md:col-span-4">
                                <label for="insp-fac-kind" class="block text-[11px] font-bold text-slate-700 mb-1">施設種別</label>
                                <select id="insp-fac-kind"
                                    class="w-full px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500 transition cursor-pointer">
                                    @foreach($editorData['options']['facility_kinds'] as $fk)
                                        <option value="{{ $fk['value'] }}">{{ $fk['badge'] }} {{ $fk['label'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="md:col-span-5">
                                <label for="insp-fac-label" class="block text-[11px] font-bold text-slate-700 mb-1">表示ラベル</label>
                                <input type="text" id="insp-fac-label" maxlength="80" placeholder="例: 運営本部・救護"
                                    class="w-full px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500 transition">
                            </div>
                            <div class="md:col-span-3">
                                <label for="insp-fac-section" class="block text-[11px] font-bold text-slate-700 mb-1">掲載面</label>
                                <select id="insp-fac-section"
                                    class="w-full px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500 transition cursor-pointer">
                                    <option value="north">表面：北側</option>
                                    <option value="south">裏面：南側</option>
                                </select>
                            </div>
                        </div>

                        @if($canEdit)
                            <div class="flex items-center justify-end gap-2.5 pt-2.5 border-t border-slate-200/80">
                                <button type="button" id="btn-delete-facility"
                                    class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-lg bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 font-bold whitespace-nowrap shrink-0 transition cursor-pointer">
                                    <span>🗑️</span>
                                    <span>削除</span>
                                </button>
                                <button type="submit"
                                    class="inline-flex items-center justify-center gap-1.5 px-5 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-bold shadow-xs whitespace-nowrap shrink-0 transition cursor-pointer">
                                    <span>💾</span>
                                    <span>施設を保存</span>
                                </button>
                            </div>
                        @endif
                    </div>
                </form>
            </section>
        </div>
    </div>
</div>

<!-- 会場配置・白地図 差分同期モーダル -->
<div id="modal-sync-diff" class="fixed inset-0 z-50 hidden overflow-y-auto bg-slate-900/60 backdrop-blur-xs p-4" role="dialog" aria-modal="true">
    <div class="min-h-full flex items-center justify-center">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-2xl overflow-hidden text-xs">
            <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between bg-slate-50">
                <h3 class="font-bold text-sm text-slate-900">🔄 会場配置・白地図からの差分同期</h3>
                <button type="button" class="js-close-editor-modal text-slate-400 hover:text-slate-700 font-bold text-lg cursor-pointer">✕</button>
            </div>
            <div class="p-5 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2 bg-slate-50 border border-slate-200 rounded-lg px-3 py-2">
                    <div class="text-slate-700 font-bold">
                        参照元開催回次: <span class="text-indigo-700">{{ $visitorMap->festivalEdition?->name ?? '開催回次' }}</span>
                    </div>
                    <button type="button" id="btn-refresh-sync-diff"
                        class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-900 text-white font-bold transition cursor-pointer">
                        差分を再計算
                    </button>
                </div>

                <label for="sync-protect-manual" class="flex items-center gap-2 p-2.5 rounded-lg bg-amber-50 border border-amber-200 text-amber-900 font-semibold cursor-pointer">
                    <input type="checkbox" id="sync-protect-manual" checked class="h-3.5 w-3.5 rounded border border-amber-400 accent-amber-600 cursor-pointer">
                    <span>手動で編集した紹介文・ラベル表記を保護する（位置移動・キャンセルのみ反映）</span>
                </label>

                <div id="sync-diff-summary" class="text-slate-600 font-semibold">読み込み中...</div>
                <div id="sync-diff-list" class="max-h-72 overflow-y-auto border border-slate-200 rounded-xl divide-y divide-slate-100"></div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                    <button type="button" class="js-close-editor-modal px-3.5 py-1.5 rounded-lg bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 font-bold transition cursor-pointer">閉じる</button>
                    <button type="button" id="btn-apply-sync-diff"
                        class="px-4 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-bold shadow-xs transition cursor-pointer">
                        チェックした変更を取り込む
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ベース地図・キャラクター画像 設定モーダル -->
<div id="modal-base-map" class="fixed inset-0 z-50 hidden overflow-y-auto bg-slate-900/60 backdrop-blur-xs p-4" role="dialog" aria-modal="true">
    <div class="min-h-full flex items-center justify-center">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-xl overflow-hidden text-xs">
            <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between bg-slate-50">
                <h3 class="font-bold text-sm text-slate-900">🗺️ ベースマップ・キャラクター画像設定</h3>
                <button type="button" class="js-close-editor-modal text-slate-400 hover:text-slate-700 font-bold text-lg cursor-pointer">✕</button>
            </div>
            <form id="form-base-map-upload" class="p-5 space-y-3">
                <div>
                    <label for="bm-source-select" class="block text-[11px] font-bold text-slate-700 mb-1">ベースマップ方式</label>
                    <select id="bm-source-select" name="base_map_source"
                        class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-300 rounded-lg text-xs text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500 transition cursor-pointer">
                        <option value="builtin">内蔵デフォルメSVG（旧東海道・宿場町デザイン）</option>
                        <option value="custom_upload">独自アップロード画像（SVG / PNG / JPEG）</option>
                    </select>
                </div>

                <div id="bm-custom-files-group" class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-3 rounded-xl bg-slate-50 border border-slate-200">
                    <div>
                        <label for="north-base-map-file" class="block text-[11px] font-bold text-slate-700 mb-1">表面（北側）独自マップ</label>
                        <input id="north-base-map-file" type="file" name="north_base_map_file" accept=".svg,.png,.jpg,.jpeg"
                            class="block w-full text-[11px] text-slate-600 file:mr-2.5 file:py-1 file:px-2.5 file:rounded-md file:border file:border-slate-300 file:text-[11px] file:font-bold file:bg-white file:text-slate-700 hover:file:bg-slate-100 file:cursor-pointer cursor-pointer">
                    </div>
                    <div>
                        <label for="south-base-map-file" class="block text-[11px] font-bold text-slate-700 mb-1">裏面（南側）独自マップ</label>
                        <input id="south-base-map-file" type="file" name="south_base_map_file" accept=".svg,.png,.jpg,.jpeg"
                            class="block w-full text-[11px] text-slate-600 file:mr-2.5 file:py-1 file:px-2.5 file:rounded-md file:border file:border-slate-300 file:text-[11px] file:font-bold file:bg-white file:text-slate-700 hover:file:bg-slate-100 file:cursor-pointer cursor-pointer">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-3 rounded-xl bg-amber-50/60 border border-amber-200">
                    <div>
                        <label for="north-emblem-file" class="block text-[11px] font-bold text-slate-700 mb-1">北側「宿場ちゃん」画像差替</label>
                        <input id="north-emblem-file" type="file" name="north_emblem_file" accept=".svg,.png,.jpg,.jpeg"
                            class="block w-full text-[11px] text-slate-600 file:mr-2.5 file:py-1 file:px-2.5 file:rounded-md file:border file:border-slate-300 file:text-[11px] file:font-bold file:bg-white file:text-slate-700 hover:file:bg-slate-100 file:cursor-pointer cursor-pointer">
                        <label class="flex items-center gap-1.5 mt-1.5 text-[11px] text-slate-700 cursor-pointer">
                            <input type="checkbox" name="reset_north_emblem" value="1" class="h-3.5 w-3.5 rounded border border-slate-300 accent-indigo-600 cursor-pointer">
                            <span>内蔵ベクターに戻す</span>
                        </label>
                    </div>
                    <div>
                        <label for="south-emblem-file" class="block text-[11px] font-bold text-slate-700 mb-1">南側「宿場くん」画像差替</label>
                        <input id="south-emblem-file" type="file" name="south_emblem_file" accept=".svg,.png,.jpg,.jpeg"
                            class="block w-full text-[11px] text-slate-600 file:mr-2.5 file:py-1 file:px-2.5 file:rounded-md file:border file:border-slate-300 file:text-[11px] file:font-bold file:bg-white file:text-slate-700 hover:file:bg-slate-100 file:cursor-pointer cursor-pointer">
                        <label class="flex items-center gap-1.5 mt-1.5 text-[11px] text-slate-700 cursor-pointer">
                            <input type="checkbox" name="reset_south_emblem" value="1" class="h-3.5 w-3.5 rounded border border-slate-300 accent-indigo-600 cursor-pointer">
                            <span>内蔵ベクターに戻す</span>
                        </label>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                    <button type="button" class="js-close-editor-modal px-3.5 py-1.5 rounded-lg bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 font-bold transition cursor-pointer">キャンセル</button>
                    <button type="submit" class="px-4 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-bold shadow-xs transition cursor-pointer">反映して保存</button>
                </div>
            </form>
        </div>
    </div>
</div>

@vite(['resources/js/visitor-map-editor.js'])
</x-layouts.app>
