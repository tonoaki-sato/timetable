@php
    $previewPayloadJson = json_encode([
        'editor' => $editorData,
        'layout' => $printLayout,
    ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE);
@endphp

<x-layouts.app title="仕上がりプレビュー: {{ $visitorMap->title }}">
<div id="visitor-map-preview-root"
    data-preview="{{ $previewPayloadJson }}"
    class="max-w-[1500px] mx-auto px-3 sm:px-6 py-3.5 space-y-3">

    <!-- 操作ヘッダー（ブラウザ印刷ボタンは非搭載） -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-2xs p-3.5 flex flex-wrap items-center justify-between gap-3">
        <div class="min-w-0">
            <h1 class="font-extrabold text-sm sm:text-base text-slate-900 flex items-center gap-2">
                <span>👁️</span>
                <span class="truncate">仕上がりプレビュー — {{ $visitorMap->title }}</span>
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">
                PDF出力と同一のレイアウト計算結果（{{ $visitorMap->presenter()->paperSizeLabel() }} / {{ $visitorMap->presenter()->layoutLabel() }}）で紙面バランスを確認できます。
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 text-xs">
            <a href="{{ route('visitor-maps.editor', $visitorMap) }}"
                class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 font-bold text-slate-700 transition">
                ← エディタへ戻る
            </a>
            <a href="{{ route('visitor-maps.pdf', $visitorMap) }}"
                class="px-4 py-1.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white font-bold shadow-xs transition">
                📥 PDFダウンロード
            </a>
        </div>
    </div>

    <!-- ページ（表面/裏面）・拡大率コントロール -->
    <div class="bg-white rounded-xl border border-slate-200 px-3.5 py-2 flex flex-wrap items-center justify-between gap-2 text-xs">
        <div id="preview-page-tabs" class="flex flex-wrap items-center gap-1.5"></div>
        <div class="flex items-center gap-1.5 font-mono">
            <button type="button" id="preview-zoom-out" class="px-2 py-1 rounded border border-slate-300 bg-white hover:bg-slate-50 cursor-pointer">－</button>
            <span id="preview-zoom-label" class="px-2 font-bold">100%</span>
            <button type="button" id="preview-zoom-in" class="px-2 py-1 rounded border border-slate-300 bg-white hover:bg-slate-50 cursor-pointer">＋</button>
        </div>
    </div>

    <!-- 紙面レンダリング領域 -->
    <div id="preview-sheet-scroll" class="overflow-x-auto pb-4">
        <div id="preview-sheet-frame" class="mx-auto rounded-xl border-2 border-[#8B2620] bg-[#F9F2E2] shadow-xl p-3 space-y-2.5">
            <div id="preview-sheet-inner" class="rounded-lg border border-[#C59B48] bg-[#FBF7EC] p-3 space-y-2.5">
                <!-- 上段（左タイトル・キャラ＋凡例 ／ 右マップ） -->
                <div class="grid grid-cols-12 gap-3 items-stretch">
                    <div id="preview-left-panel" class="col-span-12 md:col-span-3 rounded-xl border border-[#C59B48] bg-[#FFFDF8] p-2.5 flex flex-col justify-between space-y-2">
                        <div class="space-y-2">
                            <div class="rounded-xl border border-[#C59B48] bg-[#FDF6E8] p-2 flex items-center gap-2">
                                <img id="preview-mascot-img" src="{{ $visitorMap->presenter()->northEmblemUrl() }}" alt="宿場キャラクター"
                                    class="w-16 h-16 rounded-lg border border-[#E5CFA0] bg-[#FFF8EB] object-contain shrink-0">
                                <div class="min-w-0">
                                    <div id="preview-side-title" class="font-extrabold text-xs text-[#5C2217] leading-snug"></div>
                                    <div id="preview-side-subtitle" class="text-[11px] font-bold text-[#9A3412] mt-0.5"></div>
                                </div>
                            </div>
                            <div id="preview-legend-box" class="space-y-1 text-[11px]"></div>
                        </div>
                        <div id="preview-facility-summary" class="rounded-lg bg-[#F9F2E2] border border-[#DEC99B] p-1.5 text-[11px] text-[#4A3525]"></div>
                    </div>

                    <div class="col-span-12 md:col-span-9 rounded-xl border border-[#8B2620] bg-[#F9F2E2] overflow-hidden flex items-center">
                        <svg id="preview-map-svg" viewBox="0 0 960 330" width="960" height="330"
                            shape-rendering="geometricPrecision" text-rendering="geometricPrecision"
                            xmlns="http://www.w3.org/2000/svg" class="w-full h-auto block"></svg>
                    </div>
                </div>

                <!-- 下段カード一覧 -->
                <div id="preview-cards-grid" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2"></div>

                <!-- フッター -->
                <div class="flex flex-wrap items-center justify-between gap-2 pt-1.5 border-t border-[#C59B48] text-xs text-[#5C4B3B]">
                    <span id="preview-footer-left"></span>
                    <span id="preview-footer-right"></span>
                </div>
            </div>
        </div>
    </div>
</div>

@vite(['resources/js/visitor-map-preview.js'])
</x-layouts.app>
