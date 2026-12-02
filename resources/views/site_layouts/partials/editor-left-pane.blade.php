<!-- 1. 左ペイン: 配置台帳（主導） & 注記・補助図形 -->
<aside class="w-full lg:w-64 bg-white border border-slate-200 rounded-2xl p-2.5 shadow-2xs shrink-0 flex flex-col justify-between space-y-2.5 max-h-[78vh]">
    <div class="flex flex-col space-y-2 overflow-hidden flex-1">
        <!-- タブ切替（台帳主導: 配置台帳がデフォルト） -->
        <div class="grid grid-cols-2 gap-1 bg-slate-100 p-1 rounded-xl shrink-0">
            <button type="button" id="tab-btn-items"
                class="py-1 rounded-lg text-xs font-bold bg-white text-indigo-700 shadow-2xs transition cursor-pointer">
                📋 配置台帳 ({{ $layoutItems->count() }})
            </button>
            <button type="button" id="tab-btn-shapes"
                class="py-1 rounded-lg text-xs font-bold text-slate-600 hover:text-slate-900 transition cursor-pointer">
                ✏️ 注記・補助
            </button>
        </div>

        <!-- タブ1: 配置台帳リスト（デフォルト表示） -->
        <div id="tab-panel-items" class="flex flex-col space-y-2 overflow-hidden flex-1">
            <!-- 進捗バー & 連続クリック配置トグル -->
            <div class="p-2 bg-slate-50 border border-slate-200 rounded-xl space-y-1.5 shrink-0">
                <div class="flex items-center justify-between text-[11px]">
                    <span class="font-bold text-slate-700">配置進捗</span>
                    <span id="ledger-progress-text" class="font-mono font-bold text-indigo-700">0 / {{ $layoutItems->count() }}</span>
                </div>
                <div class="w-full h-1.5 bg-slate-200 rounded-full overflow-hidden">
                    <div id="ledger-progress-bar" class="h-full bg-indigo-600 rounded-full transition-all duration-200 w-0"></div>
                </div>
                <button type="button" id="btn-toggle-click-place"
                    class="w-full py-1 px-2 rounded-lg text-[11px] font-bold border transition cursor-pointer bg-white text-slate-700 border-slate-300 hover:bg-indigo-50 hover:border-indigo-300"
                    title="ONにすると未配置アイテム選択後に地図をクリックするだけで連続配置できます">
                    🎯 連続クリック配置 OFF
                </button>
            </div>

            <!-- クリック配置待機中バナー -->
            <div id="click-place-banner" class="hidden p-2 bg-indigo-600 text-white rounded-xl text-[11px] space-y-1 shrink-0 shadow-xs">
                <div class="flex items-center justify-between gap-1">
                    <span class="font-bold truncate">📍 配置待機: <span id="click-place-target-label">--</span></span>
                    <button type="button" id="btn-cancel-click-place" class="px-1.5 py-0.5 bg-indigo-500 hover:bg-indigo-700 rounded text-[10px] font-bold cursor-pointer shrink-0">解除</button>
                </div>
                <div class="text-[10px] text-indigo-100 leading-tight">白地図上の配置位置をクリック（Escで解除）</div>
            </div>

            <!-- 種別チップ & エリア絞込 -->
            <div class="grid grid-cols-3 gap-1 bg-slate-100 p-0.5 rounded-lg text-[10px] shrink-0" id="sidebar-type-filter-group">
                <button type="button" data-sidebar-type="all" class="sidebar-type-btn py-1 rounded-md font-bold bg-white text-indigo-700 shadow-2xs transition cursor-pointer">すべて</button>
                <button type="button" data-sidebar-type="booth" class="sidebar-type-btn py-1 rounded-md font-bold text-slate-600 hover:text-slate-900 transition cursor-pointer">🎪 ブース</button>
                <button type="button" data-sidebar-type="facility" class="sidebar-type-btn py-1 rounded-md font-bold text-slate-600 hover:text-slate-900 transition cursor-pointer">🚰 設備</button>
            </div>

            <select id="sidebar-area-filter" class="w-full px-2 py-1 text-[11px] bg-slate-50 border border-slate-300 rounded-lg focus:ring-1 focus:ring-indigo-500 shrink-0">
                <option value="">全エリア</option>
                @foreach($layoutAreas as $area)
                    <option value="{{ $area->id }}">{{ $area->name }}</option>
                @endforeach
            </select>

            <input type="text" id="sidebar-item-search"
                class="w-full px-2.5 py-1 text-xs bg-slate-50 border border-slate-300 rounded-lg focus:ring-1 focus:ring-indigo-500 shrink-0"
                placeholder="コード・店名・場所目安...">

            <label class="flex items-center space-x-1.5 text-[11px] text-slate-600 font-bold cursor-pointer shrink-0">
                <input type="checkbox" id="sidebar-item-unplaced-only" class="rounded border-slate-300 text-indigo-600">
                <span>未配置のみ表示</span>
            </label>

            <div id="sidebar-layout-items-list" class="overflow-y-auto space-y-1.5 pr-0.5 flex-1">
                @forelse($layoutItems as $item)
                    @php
                        $meta = $layoutItemsMeta[$item->id] ?? [];
                        $colorTheme = $meta['default_color_theme'] ?? 'black';
                        $dotClass = match ($colorTheme) {
                            'red' => 'bg-red-600',
                            'green' => 'bg-emerald-600',
                            'blue' => 'bg-blue-600',
                            'cyan' => 'bg-cyan-500',
                            'orange' => 'bg-orange-500',
                            default => 'bg-slate-800',
                        };
                    @endphp
                    <div class="sidebar-layout-item p-2 bg-slate-50 hover:bg-indigo-50/70 border border-slate-200 rounded-xl cursor-pointer transition text-[11px] space-y-0.5"
                        draggable="true"
                        data-layout-item-id="{{ $item->id }}"
                        data-code="{{ $item->code }}"
                        data-name="{{ $meta['display_name'] ?? $item->presenter()->displayName() }}"
                        data-item-type="{{ $meta['item_type'] ?? 'booth' }}"
                        data-area-id="{{ $item->layout_area_id ?? '' }}"
                        data-location="{{ $item->location_description ?? '' }}">
                        <div class="flex items-center justify-between gap-1">
                            <div class="flex items-center space-x-1.5 min-w-0">
                                <span class="w-2 h-2 rounded-full shrink-0 {{ $dotClass }}"></span>
                                <span class="font-bold font-mono text-slate-900 shrink-0">{{ $item->code }}</span>
                                @if($meta['is_hygiene_target'] ?? false)
                                    <span class="text-[9px]" title="屋外調理（20m衛生チェック対象）">🔥</span>
                                @endif
                                @if($meta['is_own_storefront'] ?? false)
                                    <span class="text-[9px]" title="商店街自店前">🏪</span>
                                @endif
                                @if($meta['has_in_store_handwash'] ?? false)
                                    <span class="text-[9px]" title="店内手洗い対応">🚰</span>
                                @endif
                            </div>
                            <span class="item-status-badge text-[9px] px-1.5 py-0.2 rounded font-bold bg-slate-200 text-slate-600 shrink-0">未配置</span>
                        </div>
                        <div class="text-[11px] font-bold text-slate-800 truncate">{{ $meta['display_name'] ?? $item->presenter()->displayName() }}</div>
                        <div class="flex items-center justify-between gap-1 text-[10px] text-slate-500">
                            <span class="truncate">{{ $meta['booth_type_label'] ?? '' }}@if(!empty($item->location_description)) ・📍{{ $item->location_description }}@endif</span>
                        </div>
                    </div>
                @empty
                    <div class="p-3 text-center text-[11px] text-slate-400 bg-slate-50 rounded-xl border border-dashed border-slate-200">
                        配置台帳にデータがありません。<br>先に「配置一覧・集計」から登録してください。
                    </div>
                @endforelse
            </div>
        </div>

        <!-- タブ2: 注記・補助図形パレット（台帳管理外の図面装飾のみ） -->
        <div id="tab-panel-shapes" class="hidden overflow-y-auto pr-0.5 space-y-2 flex-1">
            <div class="flex items-center justify-between gap-1 pb-1 border-b border-slate-100">
                <span class="text-[10px] font-bold text-slate-500">図面注記・補助シンボル</span>
                <button type="button" id="btn-open-create-icon-modal"
                    class="px-2 py-0.5 bg-white border border-slate-300 hover:bg-indigo-600 hover:text-white hover:border-indigo-600 text-slate-700 rounded-md text-[10px] font-bold shadow-2xs transition flex items-center space-x-1 cursor-pointer"
                    title="PNG画像から新しいアイコンを生成・追加">
                    <span>➕</span>
                    <span>PNGアイコン生成</span>
                </button>
            </div>
            <p class="text-[10px] text-slate-500 leading-snug">
                注記・フリーエリア・カスタム画像を白地図へドラッグ配置できます（ブース・設備は「配置台帳」タブから配置してください）。
            </p>
            <div id="palette-shapes-grid" class="grid grid-cols-2 gap-1.5">
                @foreach($auxiliaryIconDefinitions as $def)
                    <div class="palette-item group relative p-2 bg-slate-50 hover:bg-indigo-50/70 border border-slate-200 hover:border-indigo-300 rounded-xl cursor-grab active:cursor-grabbing transition flex flex-col items-center text-center select-none"
                        draggable="true"
                        data-shape-type="{{ $def->icon_key }}"
                        data-default-width="{{ $def->default_width }}"
                        data-default-height="{{ $def->default_height }}"
                        data-default-color="{{ $def->default_color }}"
                        data-name="{{ $def->name }}"
                        data-category="{{ $def->category }}"
                        data-is-preset="{{ $def->is_preset ? '1' : '0' }}"
                        data-icon-id="{{ $def->id }}"
                        data-render-style="{{ $def->render_style }}"
                        data-asset-path="{{ $def->icon_asset_path ? asset($def->icon_asset_path) : '' }}"
                        data-is-rotatable="{{ $def->is_rotatable ? '1' : '0' }}"
                        data-is-resizable="{{ $def->is_resizable ? '1' : '0' }}"
                        data-rotation-step="{{ $def->rotation_step }}"
                        data-has-hygiene-circle="{{ $def->has_hygiene_circle ? '1' : '0' }}">
                        @if(! $def->is_preset)
                            <div class="absolute top-1 right-1 hidden group-hover:flex items-center space-x-0.5 z-10">
                                <button type="button" class="btn-edit-custom-icon px-1 py-0.5 bg-white/90 hover:bg-amber-100 border border-amber-300 text-amber-700 rounded text-[9px] font-bold shadow-2xs transition cursor-pointer" title="編集" data-icon-id="{{ $def->id }}">✏️</button>
                                <button type="button" class="btn-delete-custom-icon px-1 py-0.5 bg-white/90 hover:bg-red-100 border border-red-300 text-red-700 rounded text-[9px] font-bold shadow-2xs transition cursor-pointer" title="削除" data-icon-id="{{ $def->id }}">🗑️</button>
                            </div>
                        @endif
                        <div class="w-9 h-7 flex items-center justify-center pointer-events-none mb-1">
                            @if($def->render_style === 'image' && $def->icon_asset_path)
                                <img src="{{ asset($def->icon_asset_path) }}" alt="{{ $def->name }}" class="max-w-full max-h-full object-contain">
                            @elseif($def->icon_key === 'free_area')
                                <svg viewBox="0 0 32 22" class="w-8 h-5 text-slate-700" fill="none" stroke="currentColor" stroke-width="1.5">
                                    <rect x="2" y="2" width="28" height="18" stroke-dasharray="3 2"/>
                                    <line x1="2" y1="16" x2="16" y2="2" stroke-width="0.8"/>
                                    <line x1="8" y1="20" x2="26" y2="2" stroke-width="0.8"/>
                                    <line x1="18" y1="20" x2="30" y2="8" stroke-width="0.8"/>
                                </svg>
                            @elseif($def->icon_key === 'area_note')
                                <svg viewBox="0 0 32 20" class="w-7 h-5 text-slate-600" fill="none" stroke="currentColor" stroke-width="1.8">
                                    <line x1="4" y1="6" x2="28" y2="6"/>
                                    <line x1="4" y1="12" x2="22" y2="12"/>
                                </svg>
                            @endif
                        </div>
                        <span class="text-[10px] font-bold text-slate-700 group-hover:text-indigo-700 leading-tight pointer-events-none truncate w-full">
                            {{ $def->name }}
                        </span>
                        <span class="text-[9px] text-slate-400 font-mono mt-0.5 pointer-events-none">
                            {{ round($def->default_width / $siteBaseMap->scale_ratio, 1) }}m×{{ round($def->default_height / $siteBaseMap->scale_ratio, 1) }}m
                        </span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- 見本配置へ復元 & 全クリアボタン -->
    <div class="pt-2 border-t border-slate-100 shrink-0 space-y-1">
        <button type="button" id="btn-reset-preset"
            class="w-full py-1.5 px-2 bg-slate-100 hover:bg-amber-50 hover:text-amber-800 hover:border-amber-300 text-slate-600 border border-slate-200 rounded-lg text-[11px] font-bold transition cursor-pointer"
            title="添付PDFと同じ標準見本配置（全111件）を読み込みます">
            🔄 標準見本配置 (260927) に復元
        </button>
        <button type="button" id="btn-clear-placements"
            class="w-full py-1.5 px-2 bg-slate-100 hover:bg-red-50 hover:text-red-700 hover:border-red-300 text-slate-600 border border-slate-200 rounded-lg text-[11px] font-bold transition cursor-pointer"
            title="現在の全配置オブジェクトを削除し、白地図のみの初期状態に戻します">
            🗑️ 全配置をクリア
        </button>
    </div>
</aside>
