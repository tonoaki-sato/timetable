@php
    $previewPayloadJson = json_encode([
        'editor' => $editorData,
        'layout' => $printLayout,
    ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE);
@endphp

<x-layouts.app title="仕上がりプレビュー: {{ $visitorMap->title }}">
<div id="visitor-map-preview-root"
    data-preview="{{ $previewPayloadJson }}"
    class="max-w-[1600px] mx-auto px-3 sm:px-6 py-3.5 space-y-3">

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
            <span id="preview-sheet-meta" class="text-[11px] text-slate-500 font-sans hidden sm:inline mr-1"></span>
            <button type="button" id="preview-zoom-out" class="px-2 py-1 rounded border border-slate-300 bg-white hover:bg-slate-50 cursor-pointer">－</button>
            <span id="preview-zoom-label" class="px-2 font-bold min-w-[3.5rem] text-center">100%</span>
            <button type="button" id="preview-zoom-in" class="px-2 py-1 rounded border border-slate-300 bg-white hover:bg-slate-50 cursor-pointer">＋</button>
            <button type="button" id="preview-zoom-fit" class="px-2.5 py-1 rounded border border-slate-300 bg-white hover:bg-slate-50 font-sans font-bold text-slate-700 cursor-pointer">幅に合わせる</button>
        </div>
    </div>

    <!-- 紙面レンダリング領域（PDF座標系 1:1 絶対配置ステージ） -->
    <div id="preview-sheet-scroll" class="overflow-x-auto pb-4">
        <div id="preview-sheet-frame" class="relative mx-auto shadow-xl overflow-hidden select-none">
            <div id="preview-sheet-outer-border" class="absolute pointer-events-none box-border"></div>
            <div id="preview-sheet-inner" class="absolute pointer-events-none box-border"></div>
            <div id="preview-left-panel" class="absolute box-border overflow-hidden"></div>
            <div id="preview-map-container" class="absolute overflow-hidden">
                <svg id="preview-map-svg" viewBox="0 0 960 330" width="960" height="330"
                    shape-rendering="geometricPrecision" text-rendering="geometricPrecision"
                    xmlns="http://www.w3.org/2000/svg" class="block"></svg>
            </div>
            <div id="preview-cards-layer" class="absolute inset-0 pointer-events-none"></div>
            <div id="preview-footer" class="absolute box-border flex items-center justify-between overflow-hidden">
                <span id="preview-footer-left" class="truncate"></span>
                <span id="preview-footer-right" class="truncate text-right"></span>
            </div>
        </div>
    </div>
</div>

@vite(['resources/js/visitor-map-preview.js'])
</x-layouts.app>
