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
        'spotsReorder' => route('visitor-maps.spots.reorder', $visitorMap),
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
                        class="flex-1 rounded-lg border-slate-300 text-xs py-1 px-2">
                    @if($canEdit)
                        <button type="button" id="btn-add-spot"
                            class="px-2.5 py-1 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-bold shrink-0 cursor-pointer">
                            ＋追加
                        </button>
                    @endif
                </div>
                <div id="spots-list-container" class="space-y-1 max-h-[700px] overflow-y-auto pr-0.5"></div>
            </div>

            <!-- タブ2: 施設一覧 -->
            <div id="left-panel-facilities" class="hidden space-y-2">
                @if($canEdit)
                    <div class="p-2 rounded-lg bg-slate-50 border border-slate-200 space-y-1.5">
                        <div class="font-bold text-slate-700">施設ピンを追加（現在表示面）</div>
                        <div class="flex items-center gap-1.5">
                            <select id="new-facility-kind" class="flex-1 rounded-lg border-slate-300 text-xs py-1">
                                @foreach($editorData['options']['facility_kinds'] as $fk)
                                    <option value="{{ $fk['value'] }}">{{ $fk['badge'] }} {{ $fk['label'] }}</option>
                                @endforeach
                            </select>
                            <button type="button" id="btn-add-facility"
                                class="px-2.5 py-1 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-bold shrink-0 cursor-pointer">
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
                    <form id="form-add-category" class="p-2 rounded-lg bg-slate-50 border border-slate-200 space-y-1.5">
                        <div class="font-bold text-slate-700">カテゴリ追加</div>
                        <div class="flex items-center gap-1.5">
                            <input type="text" id="new-cat-name" placeholder="カテゴリ名" required class="flex-1 rounded-lg border-slate-300 text-xs py-1">
                            <input type="color" id="new-cat-color" value="#0D9488" class="w-8 h-7 rounded border border-slate-300 cursor-pointer">
                        </div>
                        <button type="submit" class="w-full py-1 rounded-lg bg-slate-800 text-white font-bold cursor-pointer">追加する</button>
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
            <section id="editor-inspector-panel" class="bg-white rounded-xl border border-slate-200 shadow-2xs p-3 text-xs">
                <div id="inspector-empty" class="py-4 text-center text-slate-400">
                    左の一覧または地図上のピン・施設をクリックすると、ここに詳細編集フォームが表示されます。
                </div>

                <!-- スポットインスペクタ -->
                <form id="inspector-spot-form" class="hidden space-y-2.5">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2">
                        <div class="flex items-center gap-2">
                            <span class="font-extrabold text-slate-900">ピン <span id="insp-spot-badge" class="font-mono text-indigo-700">#1</span></span>
                            <span id="insp-booth-badge" class="px-1.5 py-0.5 rounded bg-slate-100 font-mono text-[11px] text-slate-700">-</span>
                        </div>
                        <span id="insp-spot-coords" class="font-mono text-[11px] text-slate-500">X: - / Y: -</span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-start">
                        <!-- 左列：基本配置 -->
                        <div class="md:col-span-4 space-y-2">
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="block font-bold text-slate-700 mb-0.5">掲載面</label>
                                    <select id="insp-map-section" class="w-full rounded-lg border-slate-300 text-xs py-1">
                                        <option value="north">表面：北側</option>
                                        <option value="south">裏面：南側</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block font-bold text-slate-700 mb-0.5">ピン番号</label>
                                    <input type="number" id="insp-pin-number" min="1" max="999" class="w-full rounded-lg border-slate-300 text-xs py-1 font-mono">
                                </div>
                            </div>

                            <div>
                                <label class="block font-bold text-slate-700 mb-0.5">カテゴリ色分け</label>
                                <select id="insp-category-id" class="w-full rounded-lg border-slate-300 text-xs py-1"></select>
                            </div>

                            <div>
                                <label class="block font-bold text-slate-700 mb-0.5">店舗・スポット名</label>
                                <input type="text" id="insp-name" maxlength="100" required class="w-full rounded-lg border-slate-300 text-xs py-1">
                            </div>
                        </div>

                        <!-- 中央列：紹介文＆表示オプション -->
                        <div class="md:col-span-5 space-y-2">
                            <div>
                                <label class="block font-bold text-slate-700 mb-0.5">小分類 / エリア（任意）</label>
                                <input type="text" id="insp-sub-category" maxlength="60" class="w-full rounded-lg border-slate-300 text-xs py-1">
                            </div>

                            <div>
                                <label class="block font-bold text-slate-700 mb-0.5">紹介文・取扱品目（カード2行目）</label>
                                <textarea id="insp-description" rows="2" maxlength="500" class="w-full rounded-lg border-slate-300 text-xs py-1"></textarea>
                            </div>

                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-1.5 p-2 rounded-lg bg-slate-50 border border-slate-200">
                                <label class="flex items-center gap-1 cursor-pointer">
                                    <input type="checkbox" id="insp-show-on-map" class="rounded border-slate-300">
                                    <span>ピン表示</span>
                                </label>
                                <label class="flex items-center gap-1 cursor-pointer">
                                    <input type="checkbox" id="insp-show-in-cards" class="rounded border-slate-300">
                                    <span>カード掲載</span>
                                </label>
                                <label class="flex items-center gap-1 cursor-pointer text-red-700 font-bold">
                                    <input type="checkbox" id="insp-is-cancelled" class="rounded border-slate-300">
                                    <span>当日休止</span>
                                </label>
                                <label class="flex items-center gap-1 cursor-pointer">
                                    <input type="checkbox" id="insp-show-leader" class="rounded border-slate-300">
                                    <span>引き出し線</span>
                                </label>
                            </div>
                        </div>

                        <!-- 右列：仕上がりプレビュー＆操作ボタン -->
                        <div class="md:col-span-3 space-y-2.5 flex flex-col justify-between">
                            <div>
                                <div class="text-[11px] font-bold text-slate-500 mb-1">カード仕上がりイメージ</div>
                                <div id="insp-card-preview" class="rounded-lg border px-2.5 py-2">
                                    <div id="insp-card-preview-title" class="font-extrabold text-xs truncate"></div>
                                    <div id="insp-card-preview-desc" class="text-[11px] truncate mt-0.5"></div>
                                </div>
                            </div>

                            @if($canEdit)
                                <div class="flex items-center justify-between gap-2 pt-1">
                                    <button type="button" id="btn-delete-spot"
                                        class="px-2.5 py-1.5 rounded-lg bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 font-bold cursor-pointer">
                                        削除
                                    </button>
                                    <button type="submit"
                                        class="flex-1 px-4 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-bold cursor-pointer">
                                        変更を保存
                                    </button>
                                </div>
                            @endif
                        </div>
                    </div>
                </form>

                <!-- 施設インスペクタ -->
                <form id="inspector-facility-form" class="hidden space-y-2.5">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                        <span class="font-extrabold text-slate-900">施設アイコン編集</span>
                        <span id="insp-fac-coords" class="font-mono text-[11px] text-slate-500">X: - / Y: -</span>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                        <div class="md:col-span-3">
                            <label class="block font-bold text-slate-700 mb-0.5">施設種別</label>
                            <select id="insp-fac-kind" class="w-full rounded-lg border-slate-300 text-xs py-1">
                                @foreach($editorData['options']['facility_kinds'] as $fk)
                                    <option value="{{ $fk['value'] }}">{{ $fk['badge'] }} {{ $fk['label'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="md:col-span-4">
                            <label class="block font-bold text-slate-700 mb-0.5">表示ラベル</label>
                            <input type="text" id="insp-fac-label" maxlength="80" class="w-full rounded-lg border-slate-300 text-xs py-1">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block font-bold text-slate-700 mb-0.5">掲載面</label>
                            <select id="insp-fac-section" class="w-full rounded-lg border-slate-300 text-xs py-1">
                                <option value="north">表面：北側</option>
                                <option value="south">裏面：南側</option>
                            </select>
                        </div>
                        @if($canEdit)
                            <div class="md:col-span-3 flex items-center justify-end gap-2">
                                <button type="button" id="btn-delete-facility"
                                    class="px-2.5 py-1.5 rounded-lg bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 font-bold cursor-pointer">
                                    削除
                                </button>
                                <button type="submit"
                                    class="flex-1 px-4 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-bold cursor-pointer">
                                    施設を保存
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
                <div class="flex flex-wrap items-center gap-2">
                    <label class="font-bold text-slate-700">参照元運行日程:</label>
                    <select id="sync-timetable-select" class="flex-1 rounded-lg border-slate-300 text-xs">
                        @foreach($timetables as $tt)
                            <option value="{{ $tt->id }}" @selected($visitorMap->source_timetable_id === $tt->id)>
                                {{ $tt->name }} ({{ $tt->target_date?->format('Y-m-d') }})
                            </option>
                        @endforeach
                    </select>
                    <button type="button" id="btn-refresh-sync-diff"
                        class="px-3 py-1.5 rounded-lg bg-slate-800 text-white font-bold cursor-pointer">
                        差分を再計算
                    </button>
                </div>

                <label class="flex items-center gap-2 p-2.5 rounded-lg bg-amber-50 border border-amber-200 text-amber-900 font-semibold cursor-pointer">
                    <input type="checkbox" id="sync-protect-manual" checked class="rounded border-amber-400">
                    <span>手動で編集した紹介文・ラベル表記を保護する（位置移動・キャンセルのみ反映）</span>
                </label>

                <div id="sync-diff-summary" class="text-slate-600 font-semibold">読み込み中...</div>
                <div id="sync-diff-list" class="max-h-72 overflow-y-auto border border-slate-200 rounded-xl divide-y divide-slate-100"></div>

                <div class="flex items-center justify-end gap-2 pt-2">
                    <button type="button" class="js-close-editor-modal px-3 py-1.5 rounded-lg border border-slate-300 font-bold cursor-pointer">閉じる</button>
                    <button type="button" id="btn-apply-sync-diff"
                        class="px-4 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-bold cursor-pointer">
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
                    <label class="block font-bold text-slate-700 mb-1">ベースマップ方式</label>
                    <select id="bm-source-select" name="base_map_source" class="w-full rounded-lg border-slate-300 text-xs">
                        <option value="builtin">内蔵デフォルメSVG（旧東海道・宿場町デザイン）</option>
                        <option value="custom_upload">独自アップロード画像（SVG / PNG / JPEG）</option>
                    </select>
                </div>

                <div id="bm-custom-files-group" class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-3 rounded-xl bg-slate-50 border border-slate-200">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">表面（北側）独自マップ</label>
                        <input type="file" name="north_base_map_file" accept=".svg,.png,.jpg,.jpeg" class="w-full text-[11px]">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">裏面（南側）独自マップ</label>
                        <input type="file" name="south_base_map_file" accept=".svg,.png,.jpg,.jpeg" class="w-full text-[11px]">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-3 rounded-xl bg-amber-50/60 border border-amber-200">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">北側「宿場ちゃん」画像差替</label>
                        <input type="file" name="north_emblem_file" accept=".svg,.png,.jpg,.jpeg" class="w-full text-[11px]">
                        <label class="flex items-center gap-1 mt-1 text-[11px] text-slate-600 cursor-pointer">
                            <input type="checkbox" name="reset_north_emblem" value="1">
                            <span>内蔵ベクターに戻す</span>
                        </label>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">南側「宿場くん」画像差替</label>
                        <input type="file" name="south_emblem_file" accept=".svg,.png,.jpg,.jpeg" class="w-full text-[11px]">
                        <label class="flex items-center gap-1 mt-1 text-[11px] text-slate-600 cursor-pointer">
                            <input type="checkbox" name="reset_south_emblem" value="1">
                            <span>内蔵ベクターに戻す</span>
                        </label>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                    <button type="button" class="js-close-editor-modal px-3 py-1.5 rounded-lg border border-slate-300 font-bold cursor-pointer">キャンセル</button>
                    <button type="submit" class="px-4 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-bold cursor-pointer">反映して保存</button>
                </div>
            </form>
        </div>
    </div>
</div>

@vite(['resources/js/visitor-map-editor.js'])
</x-layouts.app>
