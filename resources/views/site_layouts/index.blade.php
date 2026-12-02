<x-layouts.app :title="$timetable->name . ' 配置一覧・集計'">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3.5 space-y-3.5">

        <!-- ページヘッダー -->
        <x-page-header
            title="{{ $timetable->name }} 配置一覧・集計"
            icon="🗺️"
            description="ござ市、インフラ設備などの配置集計とブース・設備一覧を管理します。">
            <x-slot:breadcrumbs>
                <a href="{{ route('timetables.index') }}" class="hover:text-indigo-600 transition flex items-center space-x-1 shrink-0">
                    <span>⏱️</span>
                    <span>運行情報一覧</span>
                </a>
                <span class="text-slate-300">/</span>
                <a href="{{ route('timetables.show', $timetable) }}" class="hover:text-indigo-600 transition flex items-center space-x-1 shrink-0">
                    <span>📅</span>
                    <span>{{ $timetable->name }}</span>
                </a>
                <span class="text-slate-300">/</span>
                <span class="text-slate-700 font-bold truncate">🗺️ 配置一覧・集計</span>
            </x-slot:breadcrumbs>

            <x-slot:actions>
                <x-ui.button variant="header-action" :href="route('timetables.site-maps.editor', $timetable)">
                    <span>🎨</span>
                    <span>白地図エディタへ{{ $summary['unplaced_count'] > 0 ? '（未配置 ' . $summary['unplaced_count'] . '件）' : '（配置完了）' }}</span>
                </x-ui.button>
                @if($otherTimetables->isNotEmpty())
                <x-ui.button variant="header-action" id="btnOpenCopyLayoutModal">
                    <span>📋</span>
                    <span>別日程から複製</span>
                </x-ui.button>
                @endif
                <x-ui.button variant="header-action" id="btnOpenCreateItemModal" data-store-url="{{ route('timetables.layouts.booths.store', $timetable) }}">
                    <span>➕</span>
                    <span>新規配置追加</span>
                </x-ui.button>
            </x-slot:actions>
        </x-page-header>

        <!-- 運行日コンテキストバー -->
        <x-timetable-context-bar :timetable="$timetable" active="layouts" />

        <x-ui.validation-errors title="入力内容をご確認ください" />

        @if(($placementValidation['summary']['avoid_count'] ?? 0) > 0 || ($placementValidation['summary']['screen_warning_count'] ?? 0) > 0)
        <div class="bg-red-50 border border-red-200 rounded-xl px-4 py-2.5 text-xs text-red-900 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div class="space-y-0.5">
                <div class="font-bold">⚠️ 配置制約アラートが検知されています（相性NG: {{ $placementValidation['summary']['avoid_count'] }}件 ／ 三方幕不足: {{ $placementValidation['summary']['screen_warning_count'] }}件）</div>
                <div class="text-[11px] text-red-800">
                    @foreach($placementValidation['avoid_warnings'] as $warn)
                    <span class="mr-2">• 🚫 [{{ $warn['first_item']->code }}]×[{{ $warn['second_item']->code }}] {{ $warn['proximity_reason'] }}</span>
                    @endforeach
                    @foreach($placementValidation['screen_warnings'] as $sw)
                    <span class="mr-2">• ⛺ [{{ $sw['item']->code }}] 三方幕未確保</span>
                    @endforeach
                </div>
            </div>
            <a href="{{ route('timetables.goza.extinguishers.index', $timetable) }}" class="px-3 py-1 bg-white border border-red-300 hover:bg-red-100 text-red-800 rounded-lg font-bold shrink-0 text-[11px] transition">
                詳細・消火器算定を確認 →
            </a>
        </div>
        @endif

        <!-- 折りたたみ式 区分・エリア別配置サマリー -->
        <details class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden group">
            <summary class="px-4 py-2.5 bg-slate-50 hover:bg-slate-100/70 transition flex flex-wrap items-center justify-between gap-2 cursor-pointer select-none text-xs">
                <div class="flex items-center space-x-2 font-bold text-slate-800">
                    <span class="w-4 text-center text-slate-400 group-open:rotate-90 transition-transform duration-150 inline-block">▶</span>
                    <span>📊</span>
                    <span>区分別・エリア別サマリー（クリックで展開・一覧絞り込み）</span>
                </div>
                <div class="flex flex-wrap items-center gap-1.5 text-[11px] font-mono font-bold">
                    <span class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200">
                        🗺️ マップ配置済 {{ $summary['placed_count'] }} / {{ $summary['total_items'] }}件
                    </span>
                    @if($unassignedApprovedAppsCount > 0)
                    <span class="px-2 py-0.5 rounded-md bg-amber-50 text-amber-800 border border-amber-200">
                        🎪 未割当の承認済申込 {{ $unassignedApprovedAppsCount }}件
                    </span>
                    @endif
                    <span class="px-2 py-0.5 rounded-md bg-indigo-50 text-indigo-700 border border-indigo-200">
                        🎪 出展ブース {{ $summary['total_booths'] }}件
                    </span>
                    <span class="px-2 py-0.5 rounded-md bg-cyan-50 text-cyan-800 border border-cyan-200">
                        🚰 現場設備 {{ $summary['total_facilities'] }}箇所
                    </span>
                    <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 border border-slate-200">
                        📐 {{ $areas->count() }}エリア
                    </span>
                </div>
            </summary>

            <div class="p-4 border-t border-slate-200 space-y-4 bg-slate-50/40">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <!-- 出展区分サマリー -->
                    <div class="bg-white border border-slate-200 rounded-xl p-3.5 shadow-2xs">
                        <div class="flex items-center justify-between mb-2 pb-1.5 border-b border-slate-100">
                            <span class="text-xs font-bold text-slate-700 flex items-center space-x-1">
                                <span>🎪</span>
                                <span>出展区分 (全{{ $summary['total_booths'] }}件)</span>
                            </span>
                            <a href="{{ route('timetables.layouts.index', [$timetable, 'item_type' => 'booth']) }}"
                                class="text-[11px] font-bold text-indigo-600 hover:text-indigo-800 hover:underline transition">
                                出展のみ表示 →
                            </a>
                        </div>
                        <div class="grid grid-cols-2 gap-1.5 text-xs">
                            @foreach($summary['categories'] as $key => $cat)
                            <a href="{{ route('timetables.layouts.index', [$timetable, 'item_type' => 'booth', 'category' => $cat['key'] ?? $key]) }}"
                                class="flex items-center justify-between px-2 py-1 bg-slate-50 hover:bg-indigo-50 border border-slate-100 hover:border-indigo-200 rounded-lg transition group/chip">
                                <span class="text-[11px] text-slate-600 group-hover/chip:text-indigo-700 truncate flex items-center space-x-1 font-medium">
                                    <span>{{ $cat['icon'] }}</span>
                                    <span class="truncate">{{ $cat['label'] }}</span>
                                </span>
                                <span class="font-bold font-mono ml-1 text-slate-900 group-hover/chip:text-indigo-700">{{ $cat['count'] }}</span>
                            </a>
                            @endforeach
                        </div>
                    </div>

                    <!-- 設備区分サマリー -->
                    <div class="bg-white border border-slate-200 rounded-xl p-3.5 shadow-2xs">
                        <div class="flex items-center justify-between mb-2 pb-1.5 border-b border-slate-100">
                            <span class="text-xs font-bold text-slate-700 flex items-center space-x-1">
                                <span>🚰</span>
                                <span>設備区分 (全{{ $summary['total_facilities'] }}箇所)</span>
                            </span>
                            <a href="{{ route('timetables.layouts.index', [$timetable, 'item_type' => 'facility']) }}"
                                class="text-[11px] font-bold text-indigo-600 hover:text-indigo-800 hover:underline transition">
                                設備のみ表示 →
                            </a>
                        </div>
                        <div class="grid grid-cols-2 gap-1.5 text-xs">
                            @foreach($summary['facilities'] as $key => $fac)
                            <a href="{{ route('timetables.layouts.index', [$timetable, 'item_type' => 'facility', 'category' => $fac['key'] ?? $key]) }}"
                                class="flex items-center justify-between px-2 py-1 bg-slate-50 hover:bg-cyan-50 border border-slate-100 hover:border-cyan-200 rounded-lg transition group/chip">
                                <span class="text-[11px] text-slate-600 group-hover/chip:text-cyan-800 flex items-center space-x-1 truncate font-medium">
                                    <span>{{ $fac['icon'] }}</span>
                                    <span class="truncate">{{ $fac['label'] }}</span>
                                </span>
                                <span class="font-bold font-mono ml-1 text-slate-900 group-hover/chip:text-cyan-800">{{ $fac['count'] }}</span>
                            </a>
                            @endforeach
                        </div>
                    </div>
                </div>

                <!-- エリア別 ブース形態内訳 -->
                <div class="space-y-2">
                    <div class="text-xs font-bold text-slate-700 flex items-center space-x-1">
                        <span>⛺</span>
                        <span>エリア別内訳</span>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                        @foreach($summary['area_booth_types'] as $abt)
                        <div class="bg-white border border-slate-200 rounded-xl p-3 shadow-2xs">
                            <div class="flex items-center justify-between pb-1.5 border-b border-slate-100 gap-2">
                                <span class="text-xs font-bold text-slate-900 truncate flex items-center space-x-1 min-w-0">
                                    <span class="truncate">{{ $abt['area_name'] }}</span>
                                    @if(!($abt['is_active'] ?? true))
                                    <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-500 border border-slate-200 text-[9px] font-bold shrink-0">無効</span>
                                    @endif
                                </span>
                                <div class="flex items-center space-x-2 shrink-0">
                                    <span class="font-mono text-[10px] bg-slate-100 text-slate-600 px-1.5 py-0.5 rounded">
                                        全{{ $abt['total_count'] }}件
                                    </span>
                                    <a href="{{ route('timetables.layouts.index', [$timetable, 'area_id' => $abt['area_id']]) }}"
                                        class="text-[11px] font-bold text-indigo-600 hover:text-indigo-800 hover:underline transition">
                                        絞込 →
                                    </a>
                                </div>
                            </div>
                            <div class="mt-1.5 space-y-1">
                                @forelse($abt['types'] as $type)
                                <div class="flex items-center justify-between text-[11px] px-2 py-0.5 bg-slate-50 rounded">
                                    <span class="text-slate-600 font-medium">{{ $type['label'] }}</span>
                                    <span class="font-mono font-bold text-slate-900">{{ $type['count'] }}</span>
                                </div>
                                @empty
                                <div class="text-[11px] text-slate-400 py-1 text-center">（配置アイテムなし）</div>
                                @endforelse
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </details>

        <!-- 検索・絞り込みバー -->
        <div class="bg-slate-50 border border-slate-200 rounded-xl p-3 shadow-2xs space-y-3">
            <!-- 表示種別 ＆ マップ配置状況クイックチップ -->
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2.5">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs font-bold text-slate-600 flex items-center mr-1">
                        <span>🏷️ 表示種別:</span>
                    </span>
                    <div class="inline-flex rounded-lg border border-slate-200 bg-slate-100 p-0.5 text-xs" id="item-type-filter-group">
                        <button type="button" data-type-filter="all" class="type-filter-btn px-2.5 py-1 rounded-md font-bold transition {{ ($filter->itemType ?? '') === '' ? 'bg-white text-indigo-700 shadow-2xs' : 'text-slate-600 hover:text-slate-900' }}">
                            すべて表示 (全{{ $items->total() }})
                        </button>
                        <button type="button" data-type-filter="booth" class="type-filter-btn px-2.5 py-1 rounded-md font-bold transition flex items-center space-x-1 {{ ($filter->itemType ?? '') === 'booth' ? 'bg-white text-indigo-700 shadow-2xs' : 'text-slate-600 hover:text-slate-900' }}">
                            <span>🎪</span>
                            <span>出店ブース</span>
                        </button>
                        <button type="button" data-type-filter="facility" class="type-filter-btn px-2.5 py-1 rounded-md font-bold transition flex items-center space-x-1 {{ ($filter->itemType ?? '') === 'facility' ? 'bg-white text-cyan-800 shadow-2xs' : 'text-slate-600 hover:text-slate-900' }}">
                            <span>🚰</span>
                            <span>現場設備</span>
                        </button>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs font-bold text-slate-600 flex items-center">
                        <span>🗺️ マップ配置:</span>
                    </span>
                    <div class="inline-flex rounded-lg border border-slate-200 bg-slate-100 p-0.5 text-xs" id="placement-status-filter-group">
                        <button type="button" data-placement-filter="all" class="placement-filter-btn px-2.5 py-1 rounded-md font-bold transition {{ ($filter->placementStatus ?? '') === '' ? 'bg-white text-indigo-700 shadow-2xs' : 'text-slate-600 hover:text-slate-900' }}">
                            すべて
                        </button>
                        <button type="button" data-placement-filter="placed" class="placement-filter-btn px-2.5 py-1 rounded-md font-bold transition {{ ($filter->placementStatus ?? '') === 'placed' ? 'bg-white text-emerald-700 shadow-2xs' : 'text-slate-600 hover:text-slate-900' }}">
                            🗺️ 配置済 ({{ $summary['placed_count'] }})
                        </button>
                        <button type="button" data-placement-filter="unplaced" class="placement-filter-btn px-2.5 py-1 rounded-md font-bold transition {{ ($filter->placementStatus ?? '') === 'unplaced' ? 'bg-white text-amber-700 shadow-2xs' : 'text-slate-600 hover:text-slate-900' }}">
                            ⬜ 未配置 ({{ $summary['unplaced_count'] }})
                        </button>
                    </div>
                </div>
            </div>

            <form method="GET" action="{{ route('timetables.layouts.index', $timetable) }}" id="filterForm">
                <input type="hidden" name="item_type" id="hiddenItemType" value="{{ $filter->itemType ?? '' }}">
                <input type="hidden" name="placement_status" id="hiddenPlacementStatus" value="{{ $filter->placementStatus ?? '' }}">
                @if(request('sort'))
                <input type="hidden" name="sort" value="{{ request('sort') }}">
                @endif
                @if(request('direction'))
                <input type="hidden" name="direction" value="{{ request('direction') }}">
                @endif

                <div class="flex flex-wrap items-center gap-2">
                    <!-- エリア絞り込み -->
                    <div class="flex items-center space-x-1 text-xs">
                        <span class="text-slate-500 font-bold whitespace-nowrap">エリア:</span>
                        <select name="area_id" id="filterAreaId" class="bg-slate-50 border border-slate-300 rounded-lg text-xs py-1 px-2 text-slate-800 focus:bg-white focus:outline-hidden focus:ring-1 focus:ring-indigo-500">
                            <option value="">全エリア ({{ $totalMapItemsCount }})</option>
                            @foreach($areas as $area)
                            <option value="{{ $area->id }}" {{ $filter->areaId === $area->id ? 'selected' : '' }}>
                                {{ $area->name }}{{ !$area->is_active ? '（無効）' : '' }} ({{ $areaItemCounts[$area->id] ?? 0 }})
                            </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- 区分絞り込み -->
                    <div class="flex items-center space-x-1 text-xs">
                        <span class="text-slate-500 font-bold whitespace-nowrap">区分:</span>
                        <select name="category" id="filterCategory" class="bg-slate-50 border border-slate-300 rounded-lg text-xs py-1 px-2 text-slate-800 focus:bg-white focus:outline-hidden focus:ring-1 focus:ring-indigo-500">
                            <option value="">全区分</option>
                            <optgroup label="出展区分">
                                @foreach($boothCategories as $cat)
                                <option value="{{ $cat->value }}" {{ $filter->category === $cat->value ? 'selected' : '' }}>
                                    {{ $cat->icon() }} {{ $cat->label() }}
                                </option>
                                @endforeach
                            </optgroup>
                            <optgroup label="設備区分">
                                @foreach($facilityTypes as $fac)
                                <option value="{{ $fac->value }}" {{ $filter->category === $fac->value ? 'selected' : '' }}>
                                    {{ $fac->icon() }} {{ $fac->label() }}
                                </option>
                                @endforeach
                            </optgroup>
                        </select>
                    </div>

                    <!-- キーワード検索 -->
                    <div class="flex-1 min-w-[200px]">
                        <input type="text" name="search" value="{{ $filter->search ?? '' }}" placeholder="コード・出店名・設備名・場所・品目で検索..."
                            class="w-full bg-slate-50 border border-slate-300 rounded-lg text-xs py-1 px-2.5 text-slate-800 focus:bg-white focus:outline-hidden focus:ring-1 focus:ring-indigo-500 placeholder:text-slate-400">
                    </div>

                    <div class="flex items-center space-x-1.5 shrink-0">
                        <button type="submit" class="px-3 py-1 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-xs font-bold transition shadow-2xs cursor-pointer">
                            絞り込み
                        </button>
                        @if($filter->areaId !== null || $filter->itemType !== null || $filter->category !== null || $filter->placementStatus !== null || $filter->search !== null)
                        <a href="{{ route('timetables.layouts.index', $timetable) }}" class="px-2.5 py-1 bg-white border border-slate-300 hover:bg-slate-100 text-slate-600 rounded-lg text-xs font-medium transition">
                            クリア
                        </a>
                        @endif
                        <x-ui.per-page-select :options="[25, 50, 100]" :default="50" />
                    </div>
                </div>
            </form>
        </div>

        <!-- 統合配置一覧テーブル -->
        <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-200 bg-slate-50 flex items-center justify-between text-xs">
                <span class="font-bold text-slate-700 flex items-center space-x-1.5">
                    <span>📋</span>
                    <span>配置一覧（全{{ $items->total() }}件）</span>
                </span>
                <span class="text-slate-500 font-mono">
                    {{ $items->firstItem() ?? 0 }} - {{ $items->lastItem() ?? 0 }} 件を表示
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="bg-slate-50/80 border-b border-slate-200 text-slate-600 font-semibold">
                            <x-ui.sortable-th column="code" label="コード" defaultSort="display_order" class="py-2.5 px-3" />
                            <x-ui.sortable-th column="layout_area_id" label="エリア" defaultSort="display_order" class="py-2.5 px-3" />
                            <x-ui.sortable-th column="name" label="配置名称" defaultSort="display_order" class="py-2.5 px-3" />
                            <x-ui.sortable-th column="category" label="区分 / 種別" defaultSort="display_order" class="py-2.5 px-3" />
                            <x-ui.sortable-th column="booth_type" label="形態" defaultSort="display_order" class="py-2.5 px-3" />
                            <th class="py-2.5 px-3">内容 / 場所目安</th>
                            <th class="py-2.5 px-3 text-right whitespace-nowrap">操作</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($items as $item)
                        <tr class="hover:bg-slate-50/60 transition item-row" data-item-type="{{ $item->item_type->value }}">
                            <!-- コード & マップ配置状況 -->
                            <td class="py-2.5 px-3 font-mono font-bold whitespace-nowrap">
                                <div class="flex items-center flex-wrap gap-1">
                                    <span class="px-1.5 py-0.5 rounded text-[11px] {{ $item->isBooth() ? 'bg-slate-100 border border-slate-300 text-slate-800' : 'bg-sky-50 border border-sky-300 text-sky-800' }}">
                                        {{ $item->code }}
                                    </span>
                                    @if($item->extinguisherAllocation)
                                    <span class="px-1.5 py-0.5 rounded text-[10px] bg-red-50 text-red-800 border border-red-200" title="消火器割当">
                                        🧯 {{ $item->extinguisherAllocation->extinguisher_code }}
                                    </span>
                                    @endif
                                </div>
                                <div class="mt-1 font-sans">
                                    @if($item->placements->isNotEmpty())
                                    <a href="{{ route('timetables.site-maps.editor', [$timetable, 'focus_item' => $item->id]) }}"
                                        class="inline-flex items-center space-x-0.5 px-1.5 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100 transition"
                                        title="白地図エディタでこの位置へフォーカス">
                                        <span>🗺️</span>
                                        <span>配置済</span>
                                    </a>
                                    @else
                                    <a href="{{ route('timetables.site-maps.editor', [$timetable, 'place_item' => $item->id]) }}"
                                        class="inline-flex items-center space-x-0.5 px-1.5 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-600 border border-slate-200 hover:bg-indigo-50 hover:text-indigo-700 hover:border-indigo-200 transition"
                                        title="白地図エディタで配置待機状態で開く">
                                        <span>⬜</span>
                                        <span>未配置</span>
                                    </a>
                                    @endif
                                </div>
                            </td>

                            <!-- エリア -->
                            <td class="py-2.5 px-3 text-slate-600 whitespace-nowrap text-[11px]">
                                {{ $item->area?->name ?? '通り' }}
                            </td>

                            <!-- 配置名称 (🟢/🟡 アイコン + 詳細モーダル起動) -->
                            <td class="py-2.5 px-3">
                                @php
                                    $itemEquipmentsPayload = $item->equipments->map(static fn ($le): array => [
                                        'equipment_id' => $le->equipment_id,
                                        'name' => $le->equipment?->name ?? '不明',
                                        'specification' => $le->equipment?->specification ?? '',
                                        'quantity' => $le->quantity,
                                        'unit' => $le->equipment?->unit ?? '個',
                                        'notes' => $le->notes ?? '',
                                    ])->values()->all();

                                    $gozaEquipmentsPayload = $item->gozaApplication
                                        ? $item->gozaApplication->equipments
                                            ->filter(static fn ($ge): bool => (int) $ge->requested_qty > 0)
                                            ->map(static function ($ge): array {
                                                $eq = $ge->rentalItem?->equipment;
                                                $packSize = max(1, (int) ($ge->unit_pack_size ?: ($ge->rentalItem?->unit_pack_size ?? 1)));
                                                $physicalQty = (int) $ge->requested_qty * $packSize;

                                                return [
                                                    'equipment_id' => $eq?->id,
                                                    'name' => $eq?->name ?? ($ge->rentalItem?->name ?? '貸出品'),
                                                    'specification' => $eq?->specification ?? '',
                                                    'quantity' => $physicalQty,
                                                    'unit' => $eq?->unit ?? ($ge->unit_label ?: '個'),
                                                    'notes' => $packSize > 1 ? "{$ge->requested_qty}{$ge->unit_label}（{$packSize}換算）" : '',
                                                ];
                                            })
                                            ->values()
                                            ->all()
                                        : [];

                                    $itemEquipmentsJson = json_encode($itemEquipmentsPayload, JSON_UNESCAPED_UNICODE);
                                    $gozaEquipmentsJson = json_encode($gozaEquipmentsPayload, JSON_UNESCAPED_UNICODE);
                                @endphp
                                <button type="button"
                                    class="btn-view-item font-bold text-slate-800 hover:text-indigo-600 hover:underline transition cursor-pointer text-left inline-flex items-center space-x-1.5"
                                    data-id="{{ $item->id }}"
                                    data-type="{{ $item->item_type->value }}"
                                    data-code="{{ $item->code }}"
                                    data-area="{{ $item->area?->name ?? '通り' }}"
                                    data-name="{{ $item->presenter()->displayName() }}"
                                    data-status-label="{{ $item->status?->label() ?? '確定' }}"
                                    data-status-icon="{{ $item->status?->icon() ?? '🟢' }}"
                                    data-type-icon="{{ $item->presenter()->typeIcon() }}"
                                    data-type-label="{{ $item->presenter()->typeLabel() }}"
                                    data-booth-type-label="{{ $item->boothType()?->label() ?? '—' }}"
                                    data-vendor-name="{{ $item->vendor?->name ?? '' }}"
                                    data-vendor-contact-person="{{ $item->vendor?->contact_person ?? '' }}"
                                    data-vendor-contact="{{ $item->vendor?->contact ?? '' }}"
                                    data-vendor-booths="{{ $item->vendor ? json_encode($item->vendor->presenter()->boothsDetailList()) : '[]' }}"
                                    data-location="{{ $item->location_description ?? '' }}"
                                    data-notes="{{ $item->notes ?? '' }}"
                                    data-goza-application-id="{{ $item->goza_application_id ?? '' }}"
                                    data-equipments="{{ $itemEquipmentsJson }}"
                                    data-goza-equipments="{{ $gozaEquipmentsJson }}">
                                    <span>{{ $item->status?->icon() ?? '🟢' }}</span>
                                    <span>{{ $item->presenter()->displayName() }}</span>
                                </button>
                            </td>

                            <!-- 区分 / 種別 -->
                            <td class="py-2.5 px-3 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded text-[10px] {{ $item->presenter()->typeBadgeClasses() }}">
                                    {{ $item->presenter()->typeIcon() }} {{ $item->presenter()->typeLabel() }}
                                </span>
                            </td>

                            <!-- 形態 (出展・設備 共通) -->
                            <td class="py-2.5 px-3 whitespace-nowrap text-slate-700 font-medium">
                                {{ $item->boothType()?->label() ?? '—' }}
                            </td>

                            <!-- 内容 / 場所目安 -->
                            <td class="py-2.5 px-3 text-slate-600 text-[11px] max-w-xs" title="{{ $item->notes ?: $item->location_description }}">
                                <div class="truncate">{{ $item->notes ?: ($item->location_description ?: '—') }}</div>
                                @if($item->isBooth())
                                <div class="flex flex-wrap gap-1 mt-0.5">
                                    @if($item->gozaApplication)
                                    <span class="px-1 py-0.2 rounded text-[9px] font-mono bg-indigo-50 text-indigo-700 border border-indigo-200">{{ $item->gozaApplication->application_code }}</span>
                                    @endif
                                    @if($item->booth_units)
                                    <span class="px-1 py-0.2 rounded text-[9px] bg-slate-100 text-slate-700 border border-slate-200">{{ number_format((float) $item->booth_units, 1) }}コマ</span>
                                    @endif
                                    @if($item->fire_usage_type === 'fire')
                                    <span class="px-1 py-0.2 rounded text-[9px] bg-red-50 text-red-700 border border-red-200">🔥 火気</span>
                                    @elseif($item->fire_usage_type === 'electricity_only')
                                    <span class="px-1 py-0.2 rounded text-[9px] bg-amber-50 text-amber-800 border border-amber-200">⚡ 電気のみ</span>
                                    @endif
                                    @if($item->is_own_storefront)
                                    <span class="px-1 py-0.2 rounded text-[9px] bg-purple-50 text-purple-800 border border-purple-200">🏪 自店前</span>
                                    @endif
                                    @if($item->has_in_store_handwash)
                                    <span class="px-1 py-0.2 rounded text-[9px] bg-emerald-50 text-emerald-800 border border-emerald-200">🚰 店内手洗</span>
                                    @endif
                                </div>
                                @endif
                                @if($gozaEquipmentsPayload !== [])
                                    <div class="flex flex-wrap gap-1 mt-1">
                                        @foreach($gozaEquipmentsPayload as $eqBadge)
                                            <span class="px-1.5 py-0.2 rounded text-[9px] bg-orange-50 text-orange-800 border border-orange-200 font-medium">
                                                🎪 {{ $eqBadge['name'] }}×{{ $eqBadge['quantity'] }}{{ $eqBadge['unit'] }}
                                            </span>
                                        @endforeach
                                    </div>
                                @elseif($itemEquipmentsPayload !== [])
                                    <div class="flex flex-wrap gap-1 mt-1">
                                        @foreach($itemEquipmentsPayload as $eqBadge)
                                            <span class="px-1.5 py-0.2 rounded text-[9px] bg-sky-50 text-sky-800 border border-sky-200 font-medium">
                                                📦 {{ $eqBadge['name'] }}×{{ $eqBadge['quantity'] }}{{ $eqBadge['unit'] }}
                                            </span>
                                        @endforeach
                                    </div>
                                @endif
                            </td>

                            <!-- 操作 -->
                            <td class="py-2.5 px-3 text-right whitespace-nowrap space-x-1">
                                <button type="button"
                                    data-action="open-edit-modal"
                                    data-id="{{ $item->id }}"
                                    data-type="{{ $item->item_type->value }}"
                                    data-code="{{ $item->code }}"
                                    data-area-id="{{ $item->layout_area_id }}"
                                    data-name="{{ $item->name }}"
                                    data-status="{{ $item->status?->value ?? 'confirmed' }}"
                                    data-category="{{ $item->category }}"
                                    data-booth-type="{{ $item->booth_type }}"
                                    data-vendor-id="{{ $item->vendor_id }}"
                                    data-goza-application-id="{{ $item->goza_application_id }}"
                                    data-booth-units="{{ $item->booth_units }}"
                                    data-fire-usage-type="{{ $item->fire_usage_type }}"
                                    data-is-own-storefront="{{ $item->is_own_storefront ? '1' : '0' }}"
                                    data-has-in-store-handwash="{{ $item->has_in_store_handwash ? '1' : '0' }}"
                                    data-location="{{ $item->location_description }}"
                                    data-notes="{{ $item->notes }}"
                                    data-equipments="{{ $itemEquipmentsJson }}"
                                    class="inline-flex items-center space-x-1 px-2.5 py-1 bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200 rounded-lg text-xs font-bold transition cursor-pointer"
                                    title="配置を編集">
                                    <span>✏️</span>
                                    <span>編集</span>
                                </button>
                                <form action="{{ route('timetables.layouts.booths.destroy', [$timetable, $item]) }}" method="POST" class="inline"
                                    data-confirm="「{{ $item->presenter()->displayName() }}（{{ $item->code }}）」の配置を削除しますか？">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                        class="inline-flex items-center space-x-1 px-2.5 py-1 bg-red-50 hover:bg-red-100 text-red-600 border border-red-200 rounded-lg text-xs font-bold transition cursor-pointer"
                                        title="配置を削除">
                                        <span>🗑️</span>
                                        <span>削除</span>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-slate-400 text-xs">
                                該当する配置データがありません。
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($items->hasPages())
            <div class="px-4 py-3 border-t border-slate-200 bg-slate-50/50">
                {{ $items->links() }}
            </div>
            @endif
        </div>

        <!-- 閲覧専用詳細モーダル (上部見切れ防止＆固定ヘッダー・フッター構造) -->
        <div id="modal-item-detail" class="hidden fixed inset-0 z-50 overflow-y-auto bg-slate-900/40 backdrop-blur-xs flex justify-center items-start sm:items-center p-3 sm:p-6 min-h-screen" role="dialog" aria-modal="true" aria-labelledby="detail-name">
            <div class="bg-white rounded-2xl max-w-lg w-full max-h-[90vh] flex flex-col shadow-xl border border-slate-200 my-auto">
                <!-- 固定ヘッダー (見切れ防止) -->
                <div class="flex items-center justify-between border-b border-slate-200 p-4 shrink-0">
                    <div class="flex items-center space-x-2.5 min-w-0">
                        <span class="text-2xl shrink-0" id="detail-status-icon">🟢</span>
                        <div class="min-w-0">
                            <div class="flex items-center space-x-2">
                                <h3 class="text-sm sm:text-base font-bold text-slate-900 truncate" id="detail-name">配置詳細</h3>
                                <span class="font-mono text-[11px] font-bold text-indigo-700 px-1.5 py-0.2 bg-indigo-50 border border-indigo-200 rounded shrink-0" id="detail-code"></span>
                            </div>
                            <div class="flex flex-wrap items-center gap-1.5 text-[11px] text-slate-500 mt-1">
                                <span class="font-bold text-slate-700" id="detail-area-name">—</span>
                                <span>•</span>
                                <span id="detail-type-label">—</span>
                                <span>•</span>
                                <span id="detail-booth-type-label">—</span>
                                <span>•</span>
                                <span id="detail-status-label" class="font-bold">—</span>
                            </div>
                        </div>
                    </div>
                    <button type="button" class="btn-close-detail-modal text-slate-400 hover:text-slate-600 transition cursor-pointer p-1 shrink-0 text-lg">
                        ✕
                    </button>
                </div>

                <!-- スクロール可能なコンテンツ本体 -->
                <div class="p-4 sm:p-5 overflow-y-auto space-y-3.5 text-xs">
                    <!-- 割り当て出展・出店者情報 (ブース時のみ) -->
                    <div id="detail-vendor-section" class="bg-indigo-50/50 p-3 rounded-xl border border-indigo-100 space-y-2">
                        <span class="text-indigo-900 font-bold block text-[11px] flex items-center space-x-1">
                            <span>🎪</span>
                            <span>出展・出店者</span>
                        </span>
                        <div>
                            <div class="font-bold text-indigo-950 text-xs" id="detail-vendor-name">—</div>
                            <div class="text-slate-600 text-[11px] flex flex-wrap gap-x-3 gap-y-0.5 mt-1">
                                <span id="detail-vendor-contact-person"></span>
                                <span id="detail-vendor-contact"></span>
                            </div>
                        </div>

                        <!-- 出展・出店者の複数配置ブース一覧 -->
                        <div id="detail-vendor-multiple-booths-container" class="hidden space-y-1.5 pt-2 border-t border-indigo-100/80">
                            <div class="flex items-center justify-between text-[11px] font-bold text-indigo-950">
                                <span>🏪 出展ブース一覧 (全<span id="detail-vendor-booths-count"></span>箇所)</span>
                                <span class="text-[10px] text-indigo-600 font-normal">※ 閲覧中と他のブースを色分け表示</span>
                            </div>
                            <div id="detail-vendor-booths-list" class="space-y-1.5"></div>
                        </div>
                    </div>

                    <!-- 近接店舗・設置場所目安 -->
                    <div>
                        <span class="text-slate-500 font-bold block mb-0.5">近接店舗・設置場所の目安</span>
                        <div class="p-2.5 bg-slate-50 rounded-lg border border-slate-200 text-slate-800" id="detail-location">—</div>
                    </div>

                    <!-- 使用資機材 -->
                    <div id="detail-equipments-section" class="hidden">
                        <span id="detail-equipments-title" class="text-slate-500 font-bold block mb-1">📦 使用資機材</span>
                        <div id="detail-equipments-list" class="space-y-1"></div>
                    </div>

                    <!-- 内容・特記事項・メモ (notes) -->
                    <div>
                        <span class="text-slate-500 font-bold block mb-0.5">内容・特記事項・メモ</span>
                        <div class="p-2.5 bg-slate-50 rounded-lg border border-slate-200 text-slate-800 whitespace-pre-wrap min-h-[38px]" id="detail-notes">—</div>
                    </div>
                </div>

                <!-- 固定フッター -->
                <div class="p-3 border-t border-slate-200 flex justify-end shrink-0 bg-slate-50/50 rounded-b-2xl">
                    <button type="button" class="btn-close-detail-modal px-4 py-1.5 bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 rounded-lg font-bold transition cursor-pointer text-xs">
                        閉じる
                    </button>
                </div>
            </div>
        </div>

        <!-- 配置 登録・編集兼用モーダル -->
        <div id="itemEditModal" class="hidden fixed inset-0 z-50 overflow-y-auto bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="modalFormTitle">
            <div class="bg-white rounded-2xl max-w-2xl w-full max-h-[90vh] overflow-y-auto p-4 sm:p-5 shadow-xl space-y-3.5 border border-slate-200">
                <div class="flex items-center justify-between border-b border-slate-200 pb-2.5">
                    <h3 class="text-base font-bold text-slate-900 flex items-center space-x-1.5">
                        <span id="modalFormIcon">✏️</span>
                        <span id="modalFormTitle">配置情報の編集</span>
                        <span id="modalItemCodeBadge" class="font-mono text-indigo-600 text-sm ml-1"></span>
                    </h3>
                    <button type="button" id="modalCloseBtn" class="text-slate-400 hover:text-slate-600 text-lg font-bold cursor-pointer">
                        ✕
                    </button>
                </div>

                @php
                    $masterEquipmentsPayload = $masterEquipments->map(static fn ($eq): array => [
                        'id' => $eq->id,
                        'name' => $eq->name,
                        'specification' => $eq->specification ?? '',
                        'unit' => $eq->unit ?: '個',
                        'type_label' => $eq->type_enum->shortLabel(),
                    ])->values()->all();
                @endphp
                <form id="itemEditForm" method="POST" action=""
                    data-timetable-id="{{ $timetable->id }}"
                    data-store-url="{{ route('timetables.layouts.booths.store', $timetable) }}"
                    data-base-update-url="/timetables/{{ $timetable->id }}/layouts/booths"
                    data-next-codes="{{ json_encode($nextCodeSuggestions) }}"
                    data-master-equipments="{{ json_encode($masterEquipmentsPayload, JSON_UNESCAPED_UNICODE) }}"
                    class="space-y-3 text-xs">
                    @csrf
                    <input type="hidden" name="_method" id="itemFormMethod" value="PUT">

                    <!-- 第1段: 配置種別 ＆ 配置状態 -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">配置種別 <span class="text-red-500">*</span></label>
                            <input type="hidden" name="item_type" id="inputItemType" value="booth">
                            <div class="inline-flex rounded-lg border border-slate-300 bg-slate-100 p-0.5 w-full">
                                <button type="button" id="typeBtnBooth" data-type-val="booth"
                                    class="item-type-toggle-btn flex-1 py-1.5 px-2 rounded-md text-xs font-bold transition flex items-center justify-center space-x-1 cursor-pointer bg-white text-indigo-700 shadow-2xs border border-indigo-200">
                                    <span>🎪</span>
                                    <span>出店</span>
                                </button>
                                <button type="button" id="typeBtnFacility" data-type-val="facility"
                                    class="item-type-toggle-btn flex-1 py-1.5 px-2 rounded-md text-xs font-bold transition flex items-center justify-center space-x-1 cursor-pointer text-slate-500 hover:text-slate-700 border border-transparent">
                                    <span>🚰</span>
                                    <span>設備</span>
                                </button>
                            </div>
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">配置状態 <span class="text-red-500">*</span></label>
                            <input type="hidden" name="status" id="inputItemStatus" value="confirmed">
                            <div class="inline-flex rounded-lg border border-slate-300 bg-slate-100 p-0.5 w-full">
                                <button type="button" id="statusBtnConfirmed" data-status-val="confirmed"
                                    class="status-toggle-btn flex-1 py-1.5 px-2 rounded-md text-xs font-bold transition flex items-center justify-center space-x-1 cursor-pointer bg-white text-emerald-700 shadow-2xs border border-emerald-200">
                                    <span>🟢</span>
                                    <span>確定</span>
                                </button>
                                <button type="button" id="statusBtnTentative" data-status-val="tentative"
                                    class="status-toggle-btn flex-1 py-1.5 px-2 rounded-md text-xs font-bold transition flex items-center justify-center space-x-1 cursor-pointer text-slate-500 hover:text-slate-700 border border-transparent">
                                    <span>🟡</span>
                                    <span>未定</span>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- 第2段: 識別コード ＆ 所属エリア -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label for="inputItemCode" class="block font-bold text-slate-700">識別コード（マップ表示） <span class="text-red-500">*</span></label>
                                <button type="button" id="btnAutoSuggestCode"
                                    class="px-1.5 py-0.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 rounded text-[10px] font-bold transition cursor-pointer"
                                    title="選択中のエリア・設備種別から次の空きコードを自動入力">
                                    ✨ 自動採番
                                </button>
                            </div>
                            <input type="text" id="inputItemCode" name="code" required
                                class="w-full bg-slate-50 border border-slate-300 rounded-lg py-1.5 px-2.5 font-mono uppercase text-slate-800 focus:bg-white focus:ring-1 focus:ring-indigo-500"
                                placeholder="例: A01, B12, W-01, HQ-01">
                        </div>
                        <div>
                            <label for="selectItemArea" class="block font-bold text-slate-700 mb-1">所属エリア</label>
                            <select id="selectItemArea" name="layout_area_id" class="w-full bg-slate-50 border border-slate-300 rounded-lg py-1.5 px-2 text-slate-800 focus:bg-white focus:ring-1 focus:ring-indigo-500">
                                <option value="">(未設定・通り)</option>
                                @foreach($areas as $area)
                                <option value="{{ $area->id }}" data-inactive="{{ $area->is_active ? '0' : '1' }}">
                                    {{ $area->name }}@if(!$area->is_active)（無効）@endif
                                </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <!-- 第3段: 配置名称 ＆ 出展・出店者 -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="inputItemName" class="block font-bold text-slate-700 mb-1">配置名称</label>
                            <input type="text" id="inputItemName" name="name" class="w-full bg-slate-50 border border-slate-300 rounded-lg py-1.5 px-2.5 text-slate-800 focus:bg-white focus:ring-1 focus:ring-indigo-500" placeholder="未入力時ブースはマスター名が反映">
                        </div>
                        <div id="rowVendorSelect">
                            <label for="selectVendor" class="block font-bold text-slate-700 mb-1">出展・出店者</label>
                            <select id="selectVendor" name="vendor_id" class="w-full bg-slate-50 border border-slate-300 rounded-lg py-1.5 px-2 text-slate-800 focus:bg-white focus:ring-1 focus:ring-indigo-500">
                                <option value="">(未割当・個別名のみまたは空きコマ)</option>
                                @foreach($vendors as $v)
                                <option value="{{ $v->id }}">{{ $v->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <!-- 第4段: 区分 / 種別 ＆ ブース形態 -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">区分 / 種別</label>
                            <select id="selectBoothCategory" name="category" class="w-full bg-slate-50 border border-slate-300 rounded-lg py-1.5 px-2 text-slate-800 focus:bg-white focus:ring-1 focus:ring-indigo-500">
                                @foreach(\App\Enums\BoothCategory::cases() as $case)
                                <option value="{{ $case->value }}">{{ $case->icon() }} {{ $case->label() }}</option>
                                @endforeach
                            </select>
                            <select id="selectFacilityType" name="facility_type" class="hidden w-full bg-slate-50 border border-slate-300 rounded-lg py-1.5 px-2 text-slate-800 focus:bg-white focus:ring-1 focus:ring-indigo-500">
                                @foreach(\App\Enums\FacilityType::cases() as $fCase)
                                <option value="{{ $fCase->value }}">{{ $fCase->icon() }} {{ $fCase->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div id="rowBoothTypeSelect">
                            <label for="selectBoothType" class="block font-bold text-slate-700 mb-1">ブース形態 (出展・設備共通)</label>
                            <select id="selectBoothType" name="booth_type" class="w-full bg-slate-50 border border-slate-300 rounded-lg py-1.5 px-2 text-slate-800 focus:bg-white focus:ring-1 focus:ring-indigo-500">
                                @foreach(\App\Enums\BoothType::cases() as $bType)
                                <option value="{{ $bType->value }}">{{ $bType->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <!-- 第5段: ござ市申込連動・コマ数・火気・衛生特例 -->
                    <div id="gozaBoothFieldsWrapper" class="p-3 bg-orange-50/60 border border-orange-200 rounded-xl space-y-2.5">
                        <div class="text-[11px] font-bold text-orange-900 flex items-center space-x-1">
                            <span>🎪</span>
                            <span>ござ市 申込連動・消火器算定・衛生特例属性</span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                            <div class="sm:col-span-2">
                                <label for="selectGozaApplication" class="block font-bold text-slate-700 mb-1">ござ市確定申込との紐づけ</label>
                                <select id="selectGozaApplication" name="goza_application_id" class="w-full bg-white border border-slate-300 rounded-lg py-1.5 px-2 text-slate-800 focus:ring-1 focus:ring-indigo-500">
                                    <option value="">（未紐づけ・手動配置）</option>
                                    @foreach($gozaApplications as $app)
                                    <option value="{{ $app->id }}"
                                        data-vendor-id="{{ $app->vendor_id }}"
                                        data-vendor-name="{{ $app->vendor?->name ?? '' }}"
                                        data-booth-units="{{ $app->total_booth_units }}"
                                        data-fire-usage-type="{{ $app->fire_usage_type }}"
                                        data-is-own-storefront="{{ $app->is_own_storefront ? '1' : '0' }}"
                                        data-has-in-store-handwash="{{ $app->has_in_store_handwash ? '1' : '0' }}">
                                        {{ $app->application_code }}: {{ $app->vendor?->name ?? '(名称未設定)' }} ({{ number_format((float) $app->total_booth_units, 1) }}コマ)
                                    </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="inputBoothUnits" class="block font-bold text-slate-700 mb-1">配置コマ数</label>
                                <input type="number" id="inputBoothUnits" name="booth_units" step="0.5" min="0.5" max="20"
                                    class="w-full bg-white border border-slate-300 rounded-lg py-1.5 px-2 font-mono text-slate-800 focus:ring-1 focus:ring-indigo-500"
                                    placeholder="例: 1.0">
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 items-center">
                            <div>
                                <label for="selectFireUsageType" class="block font-bold text-slate-700 mb-1">火気区分（消火器算定用）</label>
                                <select id="selectFireUsageType" name="fire_usage_type" class="w-full bg-white border border-slate-300 rounded-lg py-1.5 px-2 text-slate-800 focus:ring-1 focus:ring-indigo-500">
                                    <option value="">（未指定 / 申込から継承）</option>
                                    @foreach($fireUsageTypes as $fireType)
                                    <option value="{{ $fireType->value }}">{{ $fireType->shortLabel() }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <label class="flex items-center space-x-1.5 font-bold text-slate-700 cursor-pointer pt-4">
                                <input type="checkbox" id="chkOwnStorefront" name="is_own_storefront" value="1" class="rounded border-slate-300 text-indigo-600">
                                <span>🏪 商店街自店前（消火器除外）</span>
                            </label>
                            <label class="flex items-center space-x-1.5 font-bold text-slate-700 cursor-pointer pt-4">
                                <input type="checkbox" id="chkInStoreHandwash" name="has_in_store_handwash" value="1" class="rounded border-slate-300 text-indigo-600">
                                <span>🚰 店内手洗いあり（20m例外）</span>
                            </label>
                        </div>
                    </div>

                    <!-- 第6段: 使用資機材（資機材マスター連動） -->
                    <div id="boothEquipmentsSection" class="p-3 bg-sky-50/60 border border-sky-200 rounded-xl space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-bold text-sky-950 flex items-center space-x-1">
                                <span>📦</span>
                                <span>使用資機材（資機材マスター選択）</span>
                            </span>
                            <button type="button" id="btnAddBoothEquipmentRow"
                                class="px-2 py-0.5 bg-white hover:bg-sky-100 text-sky-800 border border-sky-300 rounded-md text-[11px] font-bold transition cursor-pointer">
                                ➕ 資機材を追加
                            </button>
                        </div>
                        <div id="boothEquipmentsGozaNotice" class="hidden p-2 bg-orange-50 border border-orange-200 rounded-lg text-[11px] text-orange-900">
                            🎪 ござ市申込に紐づくブースは、申込側の貸出備品が自動集計されます（重複計上を防ぐため個別登録は不要です）。
                        </div>
                        <div id="boothEquipmentsEditor" class="space-y-1.5">
                            <div id="boothEquipmentsRows" class="space-y-1.5"></div>
                            <p id="boothEquipmentsEmptyHint" class="text-[11px] text-slate-500">
                                このブース・設備で使用する資機材がある場合は「資機材を追加」からマスター品目を選択してください。
                            </p>
                        </div>
                    </div>

                    <!-- 第7段: 近接店舗・設置場所の目安 -->
                    <div>
                        <label for="inputLocation" class="block font-bold text-slate-700 mb-1">近接店舗・設置場所の目安</label>
                        <input type="text" id="inputLocation" name="location_description" class="w-full bg-slate-50 border border-slate-300 rounded-lg py-1.5 px-2.5 text-slate-800 focus:bg-white focus:ring-1 focus:ring-indigo-500" placeholder="例: 川むら前、北川P水栓横">
                    </div>

                    <!-- 第7段: 内容・特記事項・メモ -->
                    <div>
                        <label for="textareaNotes" class="block font-bold text-slate-700 mb-1">内容・取扱品目・特記事項・メモ</label>
                        <textarea id="textareaNotes" name="notes" rows="2" class="w-full bg-slate-50 border border-slate-300 rounded-lg py-1.5 px-2.5 text-slate-800 focus:bg-white focus:ring-1 focus:ring-indigo-500" placeholder="取扱品目（焼きそば、生搾りジュース等）、消火器持参、搬入時間要請、設備仕様メモなど"></textarea>
                    </div>

                    <!-- フッター操作ボタン -->
                    <div class="flex items-center justify-end space-x-2 pt-2.5 border-t border-slate-200">
                        <button type="button" id="modalCancelBtn" class="px-3.5 py-1.5 bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 rounded-lg font-bold transition cursor-pointer">
                            キャンセル
                        </button>
                        <button type="submit" id="modalSubmitBtn" class="px-4 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg font-bold shadow-2xs transition cursor-pointer">
                            💾 変更を保存する
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- 別日程配置複製モーダル -->
        <div id="copyLayoutModal" class="hidden fixed inset-0 z-50 overflow-y-auto bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="copyModalTitle">
            <div class="bg-white rounded-2xl max-w-md w-full p-5 shadow-xl space-y-4 border border-slate-200">
                <div class="flex items-center justify-between border-b border-slate-200 pb-2.5">
                    <h3 id="copyModalTitle" class="text-base font-bold text-slate-900 flex items-center space-x-1.5">
                        <span>📋</span>
                        <span>別日程から配置情報を複製</span>
                    </h3>
                    <button type="button" id="copyModalCloseBtn" class="text-slate-400 hover:text-slate-600 text-lg font-bold cursor-pointer">✕</button>
                </div>
                <form method="POST" action="{{ route('timetables.layouts.copy-from', $timetable) }}" class="space-y-3 text-xs">
                    @csrf
                    <div>
                        <label for="copySourceTimetable" class="block font-bold text-slate-700 mb-1">複製元の運行日程（例: 1日目）</label>
                        <select id="copySourceTimetable" name="source_timetable_id" required class="w-full bg-slate-50 border border-slate-300 rounded-lg py-1.5 px-2.5 text-slate-800">
                            @foreach($otherTimetables as $other)
                            <option value="{{ $other->id }}">
                                {{ $other->target_date ? $other->target_date->format('Y/m/d') . ' ' : '' }}{{ $other->name }}
                            </option>
                            @endforeach
                        </select>
                    </div>
                    <label class="flex items-start space-x-2 text-slate-700 cursor-pointer p-2.5 bg-indigo-50/50 rounded-lg border border-indigo-200">
                        <input type="checkbox" name="copy_map_placements" value="1" checked class="mt-0.5 rounded border-slate-300 text-indigo-600">
                        <span>
                            <span class="font-bold block">🗺️ 白地図上の配置座標も一緒に複製する（推奨）</span>
                            <span class="text-[11px] text-slate-500">1日目の白地図レイアウト（座標・角度・注記）を新しい配置IDへ自動紐づけしてそのまま引き継ぎます。</span>
                        </span>
                    </label>
                    <label class="flex items-start space-x-2 text-slate-700 cursor-pointer p-2.5 bg-slate-50 rounded-lg border border-slate-200">
                        <input type="checkbox" name="overwrite" value="1" class="mt-0.5 rounded border-slate-300 text-indigo-600">
                        <span>
                            <span class="font-bold block">既存の配置を削除して完全に上書きする</span>
                            <span class="text-[11px] text-slate-500">未チェック時は、まだ存在しない識別コードのみ追加複製します。消火器番号は複製先で再算定してください。</span>
                        </span>
                    </label>
                    <div class="flex items-center justify-end space-x-2 pt-2 border-t border-slate-200">
                        <button type="button" id="copyModalCancelBtn" class="px-3.5 py-1.5 bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 rounded-lg font-bold transition cursor-pointer">
                            キャンセル
                        </button>
                        <button type="submit" class="px-4 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg font-bold shadow-2xs transition cursor-pointer">
                            📋 選択した日程から複製する
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>

    @vite(['resources/js/booths.js'])
</x-layouts.app>