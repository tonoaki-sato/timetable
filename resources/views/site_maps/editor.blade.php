@php
    $presenter = $siteMap->presenter();
    $isBooth = $mapType === App\Enums\SiteMapType::BoothFacility;
    $isCone = $mapType === App\Enums\SiteMapType::Cone;
    $isLogistics = $mapType === App\Enums\SiteMapType::LogisticsRoute;
@endphp

<x-layouts.app :title="$siteMap->title . ' - 白地図エディタ'">
    <div class="max-w-[1600px] mx-auto px-3 sm:px-5 py-3 space-y-2.5">

        <!-- ページヘッダー -->
        <x-page-header
            :title="$siteMap->title"
            :icon="$mapType->icon()"
            :description="$mapType->description()">
            <x-slot:breadcrumbs>
                <a href="{{ route('site-maps.index', ['festival_edition_id' => $siteMap->festival_edition_id]) }}"
                    class="hover:text-indigo-600 transition flex items-center space-x-1 shrink-0">
                    <span>🗺️</span>
                    <span>白地図一覧</span>
                </a>
                <span class="text-slate-300">/</span>
                <span class="text-slate-700 font-bold truncate">{{ $siteMap->title }}</span>
            </x-slot:breadcrumbs>

            <x-slot:badges>
                <span class="px-2 py-0.5 rounded-full text-xs font-bold border {{ $mapType->badgeClasses() }} whitespace-nowrap">
                    {{ $mapType->icon() }} {{ $mapType->label() }}
                </span>
                <span class="px-2 py-0.5 rounded-md text-xs font-bold bg-slate-100 text-slate-700 border border-slate-200 whitespace-nowrap">
                    🗓️ {{ $presenter->editionLabel() }}
                </span>
                <span class="px-2 py-0.5 rounded-md text-xs font-bold bg-slate-100 text-slate-600 border border-slate-200 whitespace-nowrap">
                    🗾 {{ $siteBaseMap->name }}
                </span>
            </x-slot:badges>

            <x-slot:actions>
                <x-ui.button variant="header-action" :href="route('site-maps.index', ['festival_edition_id' => $siteMap->festival_edition_id])">
                    <span>←</span>
                    <span>一覧へ戻る</span>
                </x-ui.button>
                <x-ui.button variant="header-action" id="btn-export-pdf" :href="route('site-maps.pdf', $siteMap)" target="_blank">
                    <span>📥</span>
                    <span>PDFダウンロード (A3 1/400)</span>
                </x-ui.button>
            </x-slot:actions>
        </x-page-header>

        <!-- 統合白地図エディタ全体コンテナ -->
        <div id="site-map-editor-app"
            class="flex flex-col space-y-2"
            data-site-map-id="{{ $siteMap->id }}"
            data-festival-edition-id="{{ $siteMap->festival_edition_id }}"
            data-map-type="{{ $mapType->value }}"
            data-base-map-id="{{ $siteBaseMap->id }}"
            data-svg-url="{{ $siteBaseMap->presenter()->svgUrl() }}"
            data-scale-ratio="{{ $siteBaseMap->scale_ratio }}"
            data-viewbox="{{ $siteBaseMap->viewbox }}"
            data-pdf-base-url="{{ route('site-maps.pdf', $siteMap) }}"
            data-can-edit="{{ auth()->user()?->can('update', $siteMap) ? '1' : '0' }}"
            data-payload="{{ json_encode($payload, JSON_UNESCAPED_UNICODE) }}">

            <!-- 上部種別別ツールバー -->
            @if($isBooth)
                @include('site_maps.partials.booth-toolbar', [
                    'siteMap' => $siteMap,
                    'siteBaseMap' => $siteBaseMap,
                ])
            @elseif($isCone)
                @include('site_maps.partials.cone-toolbar', [
                    'siteMap' => $siteMap,
                    'siteBaseMap' => $siteBaseMap,
                ])
            @elseif($isLogistics)
                @include('site_maps.partials.logistics-toolbar', [
                    'siteMap' => $siteMap,
                    'siteBaseMap' => $siteBaseMap,
                ])
            @endif

            <!-- 3ペイン・メインワークスペース -->
            <div class="flex flex-col lg:flex-row gap-2.5 items-stretch">
                <!-- 1. 左ペイン（種別別パーシャル） -->
                @if($isBooth)
                    @include('site_maps.partials.booth-left-pane', [
                        'siteMap' => $siteMap,
                        'payload' => $payload,
                    ])
                @elseif($isCone)
                    @include('site_maps.partials.cone-left-pane', [
                        'siteMap' => $siteMap,
                        'payload' => $payload,
                    ])
                @elseif($isLogistics)
                    @include('site_maps.partials.logistics-left-pane', [
                        'siteMap' => $siteMap,
                        'payload' => $payload,
                    ])
                @endif

                <!-- 2. 中央ペイン: 白地図SVGベクターキャンバス（全種別共通） -->
                <main class="flex-1 min-w-0 relative bg-slate-200/80 border border-slate-300 rounded-2xl shadow-inner overflow-hidden h-[78vh] min-h-[600px]">
                    <div id="site-map-canvas-container" class="relative w-full h-full overflow-hidden select-none cursor-grab">
                        <!-- ローディング -->
                        <div id="canvas-loading" class="absolute inset-0 z-20 flex flex-col items-center justify-center bg-white/90 backdrop-blur-xs transition-opacity duration-300">
                            <div class="w-10 h-10 border-4 border-indigo-200 border-t-indigo-600 rounded-full animate-spin"></div>
                            <p class="mt-3 text-xs font-bold text-slate-600">A3 1/400 ベクター白地図を読み込み中...</p>
                        </div>

                        <!-- ベクター直接スケーリング・ビューポート -->
                        <div id="site-map-viewport" class="absolute top-0 left-0 origin-top-left">
                            <div id="site-map-svg-container" class="relative inline-block shadow-xl bg-white antialiased"></div>
                        </div>

                        <!-- 範囲選択ラバーバンド矩形 -->
                        <div id="marquee-selection-box" class="hidden absolute z-30 border-2 border-indigo-600 bg-indigo-500/15 pointer-events-none"></div>

                        <!-- 配置モード通知バナー -->
                        <div id="editor-mode-banner" class="hidden absolute top-2.5 left-1/2 -translate-x-1/2 z-30 px-3.5 py-1.5 bg-indigo-700/95 text-white rounded-full text-xs font-bold shadow-lg pointer-events-none tracking-wide"></div>

                        <!-- インライン文字上書き入力オーバーレイ -->
                        <textarea id="inline-text-editor" rows="2"
                            class="hidden absolute z-40 px-1.5 py-0.5 text-xs font-bold text-center bg-white border-2 border-indigo-600 rounded shadow-lg focus:outline-none resize-none"></textarea>
                    </div>

                    <!-- ホバーツールチップ -->
                    <div id="node-hover-tooltip" class="hidden absolute z-30 px-2.5 py-1.5 bg-slate-900/90 text-white rounded-lg text-[11px] shadow-lg pointer-events-none max-w-xs"></div>

                    <!-- トースト通知 -->
                    <div id="editor-toast" class="hidden absolute bottom-10 left-1/2 -translate-x-1/2 z-40 px-4 py-2 bg-slate-900/90 text-white rounded-xl text-xs font-bold shadow-xl flex items-center space-x-3">
                        <span id="editor-toast-message"></span>
                        <button type="button" id="editor-toast-undo" class="hidden text-indigo-300 hover:text-indigo-200 underline cursor-pointer">元に戻す</button>
                    </div>

                    <!-- 下部ステータスガイドバー -->
                    <div class="absolute bottom-2 left-2 right-2 z-10 pointer-events-none flex items-center justify-between text-[10px] text-slate-600">
                        <div class="bg-white/90 backdrop-blur-xs px-2.5 py-1 rounded-lg border border-slate-200 shadow-xs pointer-events-auto truncate max-w-full">
                            @if($isBooth)
                                💡 左ペインからD&amp;Dまたはクリック配置 / 💬 吹き出し(N)・📝 メモ(M) / オブジェクト移動 / 空白ドラッグ（またはSpace+ドラッグ）で地図移動 / Shift+ドラッグ範囲選択 / Wheel拡大縮小 / Ctrl+D複製 / Delete削除
                            @elseif($isCone)
                                💡 単独コーン・2m連結・バー連結・バリケード・💬 吹き出し(N)・📝 メモ(M) / 空白ドラッグ（またはSpace+ドラッグ）で地図移動 / Shift+ドラッグ範囲選択 / Wheel拡大縮小 / Ctrl+Z戻す
                            @else
                                💡 経路描画(R)→Shiftで45°/90°・Backspaceで1点戻す・ダブルクリック/Enter確定 / 拠点スナップ＆移動自動追従 / ラベルドラッグ移動 / Ctrl+Z戻す・Ctrl+Yやり直す・Ctrl+D複製 / Space+ドラッグ移動 / 📍 拠点(P)・💬 吹き出し(N)・📝 メモ(M)
                            @endif
                        </div>
                    </div>
                </main>

                <!-- 3. 右ペイン（種別別インスペクタパーシャル） -->
                @if($isBooth)
                    @include('site_maps.partials.booth-inspector-pane', [
                        'selectableShapes' => App\Enums\SiteMapShape::selectableCases(),
                        'placementColors' => App\Enums\SiteMapPlacementColor::cases(),
                    ])
                @elseif($isCone)
                    @include('site_maps.partials.cone-inspector-pane', [
                        'siteMap' => $siteMap,
                        'payload' => $payload,
                    ])
                @elseif($isLogistics)
                    @include('site_maps.partials.logistics-inspector-pane', [
                        'siteMap' => $siteMap,
                        'payload' => $payload,
                    ])
                @endif
            </div>
        </div>
    </div>

    @vite(['resources/js/site-map-editor.js'])
</x-layouts.app>
