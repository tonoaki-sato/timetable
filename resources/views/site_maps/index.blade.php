<x-layouts.app title="白地図一覧">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3.5 space-y-3.5">

        <!-- ページヘッダー -->
        <x-page-header
            title="白地図一覧"
            icon="🗺️"
            description="開催年次ごとのブース・設備配置図、カラーコーン配置図、搬入・搬出経路図を作成・管理します。">
            <x-slot:breadcrumbs>
                <span class="text-slate-500">🎪 ござ市・会場</span>
                <span class="text-slate-300">/</span>
                <span class="text-slate-700 font-bold truncate">🗺️ 白地図一覧</span>
            </x-slot:breadcrumbs>

            <x-slot:actions>
                @can('create', App\Models\SiteMap::class)
                    <x-ui.button variant="header-action" id="btn-open-create-site-map">
                        <span>➕</span>
                        <span>新規図面を作成</span>
                    </x-ui.button>
                @endcan
            </x-slot:actions>
        </x-page-header>

        <x-ui.validation-errors title="図面の登録内容にエラーがあります。" />

        <!-- フィルターバー -->
        <div class="bg-slate-50 border border-slate-200 rounded-xl p-3 shadow-2xs flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
            <form id="site-map-filter-form" method="GET" action="{{ route('site-maps.index') }}" class="flex flex-wrap items-center gap-2 text-xs">
                <div class="flex items-center space-x-1.5">
                    <label for="filter-festival-edition" class="font-bold text-slate-600 whitespace-nowrap">開催年次:</label>
                    <select id="filter-festival-edition" name="festival_edition_id"
                        class="px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs font-bold text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-indigo-500">
                        <option value="">すべての開催年次</option>
                        @foreach($editions as $edition)
                            <option value="{{ $edition->id }}" {{ $filter->festivalEditionId === $edition->id ? 'selected' : '' }}>
                                {{ $edition->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-center space-x-1.5">
                    <label for="filter-map-type" class="font-bold text-slate-600 whitespace-nowrap">図面の種類:</label>
                    <select id="filter-map-type" name="map_type"
                        class="px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs font-bold text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-indigo-500">
                        <option value="">すべての種類</option>
                        @foreach(App\Enums\SiteMapType::cases() as $typeCase)
                            <option value="{{ $typeCase->value }}" {{ $filter->mapType === $typeCase->value ? 'selected' : '' }}>
                                {{ $typeCase->icon() }} {{ $typeCase->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                @if($filter->festivalEditionId !== null || $filter->mapType !== null)
                    <a href="{{ route('site-maps.index') }}"
                        class="px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs font-bold text-slate-600 hover:bg-slate-100 transition">
                        絞り込み解除
                    </a>
                @endif
            </form>

            <div class="text-xs text-slate-500 font-mono shrink-0">
                表示中 <span class="font-bold text-slate-700">{{ $siteMaps->count() }}</span> 件
            </div>
        </div>

        <!-- 図面一覧テーブル -->
        <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full divide-y divide-slate-200 text-left text-xs">
                    <thead class="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-600">
                        <tr>
                            <th scope="col" class="px-4 py-2.5 whitespace-nowrap w-48">開催年次</th>
                            <th scope="col" class="px-4 py-2.5">タイトル</th>
                            <th scope="col" class="px-4 py-2.5 whitespace-nowrap w-48">図面の種類</th>
                            <th scope="col" class="px-4 py-2.5 whitespace-nowrap text-right w-64">操作</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse($siteMaps as $siteMap)
                            @php
                                $presenter = $siteMap->presenter();
                                $typeEnum = $presenter->mapTypeEnum();
                            @endphp
                            <tr class="hover:bg-slate-50/50 transition" data-site-map-id="{{ $siteMap->id }}">
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 border border-slate-200 font-bold text-[11px]">
                                        {{ $siteMap->festivalEdition?->name ?? '未設定' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <button type="button"
                                        class="btn-view-site-map font-bold text-slate-800 hover:text-indigo-600 hover:underline transition cursor-pointer text-left"
                                        data-preview-url="{{ route('site-maps.preview-data', $siteMap) }}"
                                        title="クリックして大きいサイズで図面を確認">
                                        {{ $siteMap->title }}
                                    </button>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="inline-flex items-center space-x-1 px-2 py-0.5 rounded-full text-[11px] font-bold border {{ $typeEnum->badgeClasses() }}">
                                        <span>{{ $typeEnum->icon() }}</span>
                                        <span>{{ $typeEnum->label() }}</span>
                                    </span>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-right">
                                    <div class="inline-flex items-center justify-end space-x-1.5">
                                        <a href="{{ route('site-maps.editor', $siteMap) }}"
                                            class="inline-flex items-center space-x-1 px-2.5 py-1 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 rounded-lg text-xs font-bold transition">
                                            <span>🎨</span>
                                            <span>図面編集</span>
                                        </a>
                                        @can('update', $siteMap)
                                            <x-ui.button variant="edit" size="xs" type="button"
                                                class="btn-edit-site-map"
                                                data-update-url="{{ route('site-maps.update', $siteMap) }}"
                                                data-site-map-id="{{ $siteMap->id }}"
                                                data-site-map-title="{{ $siteMap->title }}"
                                                data-edition-label="{{ $siteMap->festivalEdition?->name ?? '未設定' }}"
                                                data-base-map-name="{{ $siteMap->siteBaseMap?->name ?? '未設定' }}"
                                                data-map-type-label="{{ $typeEnum->icon() }} {{ $typeEnum->label() }}">
                                                <span>✏️</span>
                                                <span>編集</span>
                                            </x-ui.button>
                                        @endcan
                                        @can('delete', $siteMap)
                                            <form method="POST"
                                                action="{{ route('site-maps.destroy', $siteMap) }}"
                                                class="inline"
                                                data-confirm="図面「{{ $siteMap->title }}」を削除しますか？&#10;（カラーコーン配置図の場合は年次必要数も自動再計算されます）">
                                                @csrf
                                                @method('DELETE')
                                                @if($filter->festivalEditionId !== null)
                                                    <input type="hidden" name="festival_edition_id" value="{{ $filter->festivalEditionId }}">
                                                @endif
                                                @if($filter->mapType !== null)
                                                    <input type="hidden" name="map_type" value="{{ $filter->mapType }}">
                                                @endif
                                                <x-ui.button variant="delete" size="xs" type="submit">
                                                    <span>🗑️</span>
                                                    <span>削除</span>
                                                </x-ui.button>
                                            </form>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4">
                                    <x-ui.empty-state
                                        icon="🗺️"
                                        title="登録されている白地図図面がありません。"
                                        description="右上の「新規図面を作成」ボタンから、ブース・設備配置図、カラーコーン配置図、または搬入・搬出経路図を作成してください。" />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- 1. 図面登録モーダル -->
    @can('create', App\Models\SiteMap::class)
        <div id="modal-site-map-create"
            class="hidden fixed inset-0 z-50 overflow-y-auto"
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-site-map-create-title"
            data-reopen-on-error="{{ $errors->any() && ! old('edit_site_map_id') ? '1' : '0' }}">
            <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs transition-opacity modal-backdrop"></div>
            <div class="flex min-h-full items-center justify-center p-4">
                <div class="relative w-full max-w-lg rounded-2xl bg-white shadow-xl border border-slate-200 overflow-hidden">
                    <form method="POST" action="{{ route('site-maps.store') }}">
                        @csrf
                        <div class="px-5 py-4 bg-slate-50 border-b border-slate-100 flex items-center justify-between">
                            <h3 id="modal-site-map-create-title" class="text-sm font-bold text-slate-800 flex items-center space-x-2">
                                <span>🗺️</span>
                                <span>新規図面の登録</span>
                            </h3>
                            <button type="button" class="btn-close-modal text-slate-400 hover:text-slate-600 p-1 rounded-lg hover:bg-slate-100 transition cursor-pointer">
                                <span class="sr-only">閉じる</span>
                                <span class="text-lg leading-none">✕</span>
                            </button>
                        </div>

                        <div class="p-5 space-y-4 text-xs">
                            <div>
                                <label for="create_site_base_map_id" class="block font-bold text-slate-700 mb-1">
                                    ベースの白地図 <span class="text-red-500">*</span>
                                </label>
                                <select id="create_site_base_map_id" name="site_base_map_id" required
                                    class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-indigo-500">
                                    @foreach($baseMaps as $baseMap)
                                        <option value="{{ $baseMap->id }}" {{ (string) old('site_base_map_id') === (string) $baseMap->id ? 'selected' : '' }}>
                                            {{ $baseMap->name }} ({{ $baseMap->paper_size }} / {{ $baseMap->cad_version }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label for="create_festival_edition_id" class="block font-bold text-slate-700 mb-1">
                                    開催年次 <span class="text-red-500">*</span>
                                </label>
                                <select id="create_festival_edition_id" name="festival_edition_id" required
                                    class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-indigo-500">
                                    @foreach($editions as $edition)
                                        @php
                                            $selectedEditionId = old('festival_edition_id', $filter->festivalEditionId ?? $editions->first()?->id);
                                        @endphp
                                        <option value="{{ $edition->id }}" {{ (string) $selectedEditionId === (string) $edition->id ? 'selected' : '' }}>
                                            {{ $edition->name }} ({{ $edition->year }}年)
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label for="create_site_map_title" class="block font-bold text-slate-700 mb-1">
                                    タイトル <span class="text-red-500">*</span>
                                </label>
                                <input type="text" id="create_site_map_title" name="title"
                                    value="{{ old('title') }}"
                                    required maxlength="120"
                                    placeholder="例: 第35回 ブース・設備配置図（1日目）"
                                    class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs text-slate-800 placeholder-slate-400 focus:outline-hidden focus:ring-2 focus:ring-indigo-500">
                            </div>

                            <div>
                                <label for="create_site_map_type" class="block font-bold text-slate-700 mb-1">
                                    図面の種類 <span class="text-red-500">*</span>
                                </label>
                                <select id="create_site_map_type" name="map_type" required
                                    class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-indigo-500">
                                    @foreach(App\Enums\SiteMapType::cases() as $typeCase)
                                        <option value="{{ $typeCase->value }}" {{ old('map_type', $filter->mapType) === $typeCase->value ? 'selected' : '' }}>
                                            {{ $typeCase->icon() }} {{ $typeCase->label() }}
                                        </option>
                                    @endforeach
                                </select>
                                <p class="text-[11px] text-slate-500 mt-1">
                                    ※ 開催年次・ベースの白地図・図面の種類は作成後に変更できません（タイトルは一覧の「編集」から変更できます）。
                                </p>
                            </div>
                        </div>

                        <div class="px-5 py-3.5 bg-slate-50 border-t border-slate-100 flex items-center justify-end space-x-2">
                            <x-ui.button variant="secondary" size="sm" type="button" class="btn-close-modal">
                                キャンセル
                            </x-ui.button>
                            <x-ui.button variant="primary" size="sm" type="submit">
                                作成して登録する
                            </x-ui.button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endcan

    <!-- 1-2. 図面タイトル編集モーダル -->
    @can('update', App\Models\SiteMap::class)
        <div id="modal-site-map-edit"
            class="hidden fixed inset-0 z-50 overflow-y-auto"
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-site-map-edit-title"
            data-reopen-on-error="{{ $errors->any() && old('edit_site_map_id') ? '1' : '0' }}"
            data-old-site-map-id="{{ old('edit_site_map_id', '') }}">
            <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs transition-opacity modal-backdrop"></div>
            <div class="flex min-h-full items-center justify-center p-4">
                <div class="relative w-full max-w-lg rounded-2xl bg-white shadow-xl border border-slate-200 overflow-hidden">
                    <form id="form-site-map-edit" method="POST" action="#">
                        @csrf
                        @method('PUT')
                        <input type="hidden" id="edit_site_map_id" name="edit_site_map_id" value="{{ old('edit_site_map_id', '') }}">
                        @if($filter->festivalEditionId !== null)
                            <input type="hidden" name="festival_edition_id" value="{{ $filter->festivalEditionId }}">
                        @endif
                        @if($filter->mapType !== null)
                            <input type="hidden" name="map_type" value="{{ $filter->mapType }}">
                        @endif

                        <div class="px-5 py-4 bg-slate-50 border-b border-slate-100 flex items-center justify-between">
                            <h3 id="modal-site-map-edit-title" class="text-sm font-bold text-slate-800 flex items-center space-x-2">
                                <span>✏️</span>
                                <span>図面タイトルの編集</span>
                            </h3>
                            <button type="button" class="btn-close-modal text-slate-400 hover:text-slate-600 p-1 rounded-lg hover:bg-slate-100 transition cursor-pointer">
                                <span class="sr-only">閉じる</span>
                                <span class="text-lg leading-none">✕</span>
                            </button>
                        </div>

                        <div class="p-5 space-y-4 text-xs">
                            <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl space-y-1.5 text-[11px] text-slate-600">
                                <div class="flex items-center justify-between">
                                    <span class="font-bold text-slate-500">開催年次</span>
                                    <span id="edit-site-map-edition" class="font-bold text-slate-800">—</span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="font-bold text-slate-500">ベースの白地図</span>
                                    <span id="edit-site-map-base-map" class="font-bold text-slate-800">—</span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="font-bold text-slate-500">図面の種類</span>
                                    <span id="edit-site-map-type" class="font-bold text-slate-800">—</span>
                                </div>
                            </div>

                            <div>
                                <label for="edit_site_map_title" class="block font-bold text-slate-700 mb-1">
                                    タイトル <span class="text-red-500">*</span>
                                </label>
                                <input type="text" id="edit_site_map_title" name="title"
                                    value="{{ old('edit_site_map_id') ? old('title') : '' }}"
                                    required maxlength="120"
                                    placeholder="例: 第35回 ブース・設備配置図（1日目）"
                                    class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs text-slate-800 placeholder-slate-400 focus:outline-hidden focus:ring-2 focus:ring-indigo-500">
                            </div>
                        </div>

                        <div class="px-5 py-3.5 bg-slate-50 border-t border-slate-100 flex items-center justify-end space-x-2">
                            <x-ui.button variant="secondary" size="sm" type="button" class="btn-close-modal">
                                キャンセル
                            </x-ui.button>
                            <x-ui.button variant="primary" size="sm" type="submit">
                                タイトルを保存
                            </x-ui.button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endcan

    <!-- 2. 大きいサイズの図面表示モーダル -->
    <div id="modal-site-map-viewer"
        class="hidden fixed inset-0 z-50 overflow-hidden"
        role="dialog"
        aria-modal="true"
        aria-labelledby="viewer-modal-title">
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity modal-backdrop"></div>
        <div class="relative z-10 flex items-center justify-center w-full h-full p-2 sm:p-4">
            <div class="w-[95vw] max-w-[1440px] h-[90vh] bg-white rounded-2xl shadow-2xl border border-slate-200 flex flex-col overflow-hidden">
                <!-- モーダルヘッダー -->
                <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2 shrink-0">
                    <div class="flex flex-wrap items-center gap-2 min-w-0">
                        <span id="viewer-type-badge" class="px-2 py-0.5 rounded-full text-[11px] font-bold border bg-indigo-50 text-indigo-700 border-indigo-200">🗺️ 図面</span>
                        <span id="viewer-edition-badge" class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-slate-200/70 text-slate-700">—</span>
                        <h3 id="viewer-modal-title" class="text-sm sm:text-base font-bold text-slate-900 truncate">—</h3>
                    </div>

                    <div class="flex flex-wrap items-center gap-1.5 text-xs shrink-0">
                        <button type="button" id="btn-viewer-zoom-out" class="px-2 py-1 bg-white border border-slate-300 hover:bg-slate-100 rounded-lg font-bold cursor-pointer" title="縮小">－</button>
                        <span id="viewer-zoom-text" class="px-2 py-1 font-mono font-bold text-slate-700 bg-white border border-slate-200 rounded-lg min-w-[48px] text-center">100%</span>
                        <button type="button" id="btn-viewer-zoom-in" class="px-2 py-1 bg-white border border-slate-300 hover:bg-slate-100 rounded-lg font-bold cursor-pointer" title="拡大">＋</button>
                        <button type="button" id="btn-viewer-zoom-100" class="px-2 py-1 bg-white border border-slate-300 hover:bg-slate-100 rounded-lg font-bold cursor-pointer" title="等倍">100%</button>
                        <button type="button" id="btn-viewer-zoom-fit" class="px-2 py-1 bg-white border border-slate-300 hover:bg-indigo-600 hover:text-white rounded-lg font-bold cursor-pointer" title="全体表示">🔲 全体表示</button>

                        <div class="h-4 w-px bg-slate-300 mx-0.5"></div>

                        <a id="viewer-editor-link" href="#"
                            class="inline-flex items-center space-x-1 px-2.5 py-1.5 bg-white border border-slate-300 hover:bg-indigo-50 text-slate-700 hover:text-indigo-700 rounded-lg font-bold transition">
                            <span>🎨</span>
                            <span>図面編集へ</span>
                        </a>
                        <a id="viewer-pdf-download-link" href="#"
                            class="inline-flex items-center space-x-1 px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg font-bold shadow-xs transition">
                            <span>📥</span>
                            <span>PDFダウンロード</span>
                        </a>
                        <button type="button" id="btn-close-viewer-modal"
                            class="btn-close-modal ml-1 text-slate-400 hover:text-slate-700 p-1.5 rounded-lg hover:bg-slate-200/70 transition cursor-pointer">
                            <span class="sr-only">閉じる</span>
                            <span class="text-lg leading-none">✕</span>
                        </button>
                    </div>
                </div>

                <!-- 本体: SVGベクタープレビュー + 凡例・集計サイドパネル -->
                <div class="flex-1 min-h-0 flex flex-col lg:flex-row overflow-hidden">
                    <div id="viewer-canvas-container" class="flex-1 min-w-0 relative bg-slate-200/80 overflow-hidden select-none cursor-grab active:cursor-grabbing">
                        <div id="viewer-loading" class="absolute inset-0 z-20 flex flex-col items-center justify-center bg-white/90 backdrop-blur-xs">
                            <div class="w-10 h-10 border-4 border-indigo-200 border-t-indigo-600 rounded-full animate-spin"></div>
                            <p class="mt-3 text-xs font-bold text-slate-600">ベクター図面を読み込み中...</p>
                        </div>
                        <div id="viewer-viewport" class="absolute top-0 left-0 origin-top-left">
                            <div id="viewer-svg-container" class="relative inline-block shadow-xl bg-white antialiased"></div>
                        </div>
                    </div>

                    <aside id="viewer-legend-panel" class="w-full lg:w-80 shrink-0 bg-white border-t lg:border-t-0 lg:border-l border-slate-200 p-4 overflow-y-auto text-xs space-y-3">
                        <div class="font-bold text-slate-800 border-b border-slate-100 pb-2">📊 図面サマリー・凡例</div>
                        <div id="viewer-legend-body" class="space-y-2.5 text-slate-600">
                            図面を読み込んでいます...
                        </div>
                    </aside>
                </div>
            </div>
        </div>
    </div>

    @vite(['resources/js/site-maps-index.js'])
</x-layouts.app>
