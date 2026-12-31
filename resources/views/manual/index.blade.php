<x-layouts.app title="システム操作マニュアル">
    @php
        $totalSections = count($tocItems);
    @endphp
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-5 space-y-5">

        <!-- ページヘッダー -->
        <x-page-header
            title="システム操作マニュアル"
            icon="📖"
            :description="'左サイドバー4ワークスペース完全準拠・全機能カタログ／実践シナリオ10選／全' . $totalPdfReportTypes . '種PDF帳票総覧'"
            class="pb-4 border-b border-slate-200">
            <x-slot:breadcrumbs>
                <span class="text-slate-500">❓ ヘルプ・資料</span>
                <span class="text-slate-300">/</span>
                <span class="text-slate-700 font-bold truncate">📖 操作マニュアル</span>
            </x-slot:breadcrumbs>

            <x-slot:actions>
                <!-- キーワードクイック検索 -->
                <div class="relative w-56 sm:w-72 print:hidden">
                    <span class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 text-xs">🔍</span>
                    <input type="text" id="manualSearchInput"
                        placeholder="キーワード検索 (例: ござ市, 白地図, 帳票)..."
                        aria-label="マニュアル内キーワード検索"
                        class="w-full pl-8 pr-8 py-1.5 bg-white border border-slate-300 rounded-xl text-xs placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 shadow-2xs">
                    <button type="button" id="manualSearchClear"
                        aria-label="検索をクリア"
                        class="hidden absolute inset-y-0 right-0 pr-2.5 flex items-center text-slate-400 hover:text-slate-700 text-xs font-bold cursor-pointer">
                        ✕
                    </button>
                </div>
                <span id="manualSearchCount" class="hidden sm:inline-flex items-center px-2.5 py-1 rounded-lg bg-slate-100 text-slate-600 border border-slate-200 text-[11px] font-mono font-bold print:hidden">
                    全 {{ $totalSections }} セクション
                </span>
                <x-ui.button variant="header-action" data-action="print" class="print:hidden">
                    <span>🖨️</span>
                    <span>印刷 / PDF出力</span>
                </x-ui.button>
            </x-slot:actions>
        </x-page-header>

        <!-- クイックジャンプインデックスバー -->
        <div class="bg-gradient-to-r from-indigo-50 via-white to-slate-50 border border-indigo-200/80 rounded-2xl p-3 shadow-2xs flex flex-wrap items-center gap-2 text-xs print:hidden">
            <span class="font-bold text-indigo-950 flex items-center space-x-1 mr-1">
                <span>⚡</span>
                <span>クイックガイド:</span>
            </span>
            <a href="#sec-feature-catalog" class="px-2.5 py-1 rounded-lg bg-indigo-600 text-white font-bold hover:bg-indigo-700 transition">
                🌟 全機能カタログ
            </a>
            <a href="#sec-scenarios" class="px-2.5 py-1 rounded-lg bg-emerald-600 text-white font-bold hover:bg-emerald-700 transition">
                🧭 実践シナリオ (10選)
            </a>
            <a href="#sec-operations" class="px-2.5 py-1 rounded-lg bg-white border border-slate-300 text-slate-700 font-bold hover:border-indigo-400 hover:text-indigo-700 transition">
                ⏱️ 運行・人員配置
            </a>
            <a href="#sec-goza" class="px-2.5 py-1 rounded-lg bg-white border border-slate-300 text-slate-700 font-bold hover:border-indigo-400 hover:text-indigo-700 transition">
                🎪 ござ市運営
            </a>
            <a href="#sec-maps" class="px-2.5 py-1 rounded-lg bg-white border border-slate-300 text-slate-700 font-bold hover:border-indigo-400 hover:text-indigo-700 transition">
                🗺️ 白地図・来場者マップ
            </a>
            <a href="#sec-myshift" class="px-2.5 py-1 rounded-lg bg-white border border-slate-300 text-slate-700 font-bold hover:border-indigo-400 hover:text-indigo-700 transition">
                📱 現場マイシフト
            </a>
            <a href="#sec-reports" class="px-2.5 py-1 rounded-lg bg-white border border-slate-300 text-slate-700 font-bold hover:border-indigo-400 hover:text-indigo-700 transition">
                📄 帳票総覧 ({{ $totalPdfReportTypes }}種)
            </a>
            <a href="#sec-faq" class="px-2.5 py-1 rounded-lg bg-white border border-slate-300 text-slate-700 font-bold hover:border-indigo-400 hover:text-indigo-700 transition">
                ❓ FAQ
            </a>
            @if($canViewDeploymentGuide)
                <a href="#sec-deploy" class="px-2.5 py-1 rounded-lg bg-slate-800 text-white font-bold hover:bg-slate-900 transition">
                    🚀 デプロイ手順
                </a>
                <a href="#sec-backup" class="px-2.5 py-1 rounded-lg bg-slate-800 text-white font-bold hover:bg-slate-900 transition">
                    💾 バックアップ・リストア
                </a>
            @endif
        </div>

        <!-- モバイル用折りたたみ目次 -->
        <details class="lg:hidden bg-white border border-slate-200 rounded-2xl p-3.5 shadow-2xs text-xs print:hidden">
            <summary class="font-bold text-slate-900 flex items-center justify-between cursor-pointer list-none">
                <span class="flex items-center space-x-1.5">
                    <span>📑</span>
                    <span>目次を開く（全 {{ $totalSections }} セクション）</span>
                </span>
                <span class="text-slate-400">▼</span>
            </summary>
            <nav class="mt-3 pt-2.5 border-t border-slate-100 grid grid-cols-1 sm:grid-cols-2 gap-1" aria-label="モバイル用マニュアル目次">
                @foreach($tocItems as $item)
                    <a href="#{{ $item['id'] }}" class="flex items-center space-x-2 px-2.5 py-1.5 rounded-lg text-slate-600 hover:text-indigo-600 hover:bg-indigo-50/70 font-medium transition">
                        <span class="font-mono text-[10px] shrink-0 {{ $item['isHighlight'] ? 'text-indigo-600 font-bold' : 'text-slate-400' }}">{{ $item['badge'] }}</span>
                        <span class="truncate">{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </nav>
        </details>

        <!-- 検索結果0件時のエンプティステート -->
        <div id="manualSearchEmpty" class="hidden bg-white border border-slate-200 rounded-2xl p-8 text-center space-y-3 shadow-xs">
            <div class="text-3xl">🔍</div>
            <h3 class="text-sm font-bold text-slate-900">検索条件に一致するマニュアル項目が見つかりませんでした</h3>
            <p class="text-xs text-slate-500">別のキーワード（例: 帳票センター、スナップショット、ござ市、カラーコーン、来場者マップ、飛び込み、閲覧者）でお試しください。</p>
            <button type="button" data-action="reset-manual-search"
                class="px-4 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold transition cursor-pointer">
                すべての章を表示する
            </button>
        </div>

        <!-- メイングリッド (デスクトップ左固定目次 + 本文コンテンツ) -->
        <div class="grid grid-cols-1 lg:grid-cols-4 gap-6 items-start">

            <!-- 左側: 固定目次ナビゲーション (Desktop) -->
            <nav class="hidden lg:block lg:col-span-1 sticky top-20 bg-white border border-slate-200 rounded-2xl p-4 shadow-xs text-xs space-y-1 print:hidden" aria-label="マニュアル目次">
                <div class="font-extrabold text-slate-900 mb-3 pb-2 border-b border-slate-100 flex items-center justify-between">
                    <span class="flex items-center space-x-1.5">
                        <span>📑</span>
                        <span>目次・ガイド一覧</span>
                    </span>
                    <span class="text-[10px] text-slate-400 font-mono">全{{ $totalSections }}節</span>
                </div>
                <div class="space-y-1 max-h-[calc(100vh-160px)] overflow-y-auto pr-1">
                    @foreach($tocItems as $index => $item)
                        @if($index === 2)
                            <div class="border-t border-slate-100 my-1.5"></div>
                        @endif
                        <a href="#{{ $item['id'] }}"
                            class="manual-nav-link flex items-center space-x-2 px-2.5 py-1.5 rounded-lg text-slate-600 hover:text-indigo-600 hover:bg-indigo-50/70 font-medium transition">
                            <span class="font-mono text-[10px] shrink-0 {{ $item['badge'] === '一覧' ? 'text-indigo-600 font-bold' : ($item['badge'] === '実践' ? 'text-emerald-600 font-bold' : ($item['badge'] === '運用' ? 'text-rose-600 font-bold' : 'text-slate-400')) }}">
                                {{ $item['badge'] }}
                            </span>
                            <span class="truncate">{{ $item['label'] }}</span>
                        </a>
                    @endforeach
                </div>
            </nav>

            <!-- 右側: マニュアル本文コンテンツ -->
            <div class="col-span-1 lg:col-span-3 space-y-8 print:col-span-full" id="manualContent">
                @include('manual.partials._feature-catalog')
                @include('manual.partials._scenarios')
                @include('manual.partials._ch01-overview')
                @include('manual.partials._ch02-home-command')
                @include('manual.partials._ch03-operations')
                @include('manual.partials._ch04-goza')
                @include('manual.partials._ch05-maps')
                @include('manual.partials._ch06-masters')
                @include('manual.partials._ch07-myshift')
                @include('manual.partials._ch08-reports')
                @include('manual.partials._appendix-faq')
                @if($canViewDeploymentGuide)
                    @include('manual.partials._appendix-deploy')
                    @include('manual.partials._appendix-backup')
                @endif
            </div>
        </div>
    </div>

    @include('manual.partials._image-modal')

    @vite(['resources/js/manual.js'])
</x-layouts.app>
