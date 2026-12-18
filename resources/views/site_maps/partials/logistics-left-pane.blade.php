@php
    $routes = $payload['routes'] ?? [];
    $points = $payload['points'] ?? [];
    $callouts = $payload['callouts'] ?? [];
    $dayPhases = $payload['day_phases'] ?? [];
    $pointTypes = $payload['point_types'] ?? [];
    $hasEditionEquipments = (bool) ($payload['has_edition_equipments'] ?? false);
    $equipmentRequirementsUrl = $payload['equipment_requirements_url'] ?? route('equipments.requirements.index');
@endphp

<!-- 左ペイン: 搬入・搬出工程タイムライン & ポイント／注意事項リスト -->
<aside class="w-full lg:w-72 shrink-0 bg-white border border-slate-200 rounded-2xl shadow-xs flex flex-col overflow-hidden h-[78vh] min-h-[600px]">
    <div class="p-2.5 border-b border-slate-200 bg-slate-50/70 space-y-2 shrink-0">
        <div class="flex items-center justify-between gap-2">
            <h2 class="text-xs font-bold text-slate-800 flex items-center space-x-1">
                <span>🚚</span>
                <span>工程タイムライン・要素</span>
            </h2>
            @can('update', $siteMap)
                <button type="button" id="btn-logistics-add-route"
                    class="px-2 py-1 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-[11px] font-bold shadow-2xs transition cursor-pointer">
                    ＋ 経路を追加
                </button>
            @endcan
        </div>

        @if(! $hasEditionEquipments)
            <div class="p-2 bg-amber-50 border border-amber-300 rounded-lg text-[10px] text-amber-900 space-y-1">
                <div class="font-bold">⚠️ 年次資機材必要数が未登録です</div>
                <p class="leading-snug">経路へ移動機材を割り当てるには、先に年次資機材必要数一覧で必要数（1以上）を登録してください。</p>
                <a href="{{ $equipmentRequirementsUrl }}"
                    class="inline-flex items-center space-x-1 font-bold text-indigo-700 hover:underline">
                    <span>🧮 年次 資機材必要数一覧へ</span>
                    <span>→</span>
                </a>
            </div>
        @endif

        <div class="grid grid-cols-3 gap-1 bg-slate-200/70 p-0.5 rounded-lg text-[11px] font-bold" id="logistics-left-tabs">
            <button type="button" id="tab-btn-logistics-routes" data-tab="routes"
                class="logistics-left-tab-btn py-1 rounded-md bg-white text-indigo-700 shadow-2xs cursor-pointer transition">
                🛣️ 経路 (<span id="logistics-routes-count">{{ count($routes) }}</span>)
            </button>
            <button type="button" id="tab-btn-logistics-points" data-tab="points"
                class="logistics-left-tab-btn py-1 rounded-md text-slate-600 hover:text-slate-900 cursor-pointer transition">
                📍 拠点 (<span id="logistics-points-count">{{ count($points) }}</span>)
            </button>
            <button type="button" id="tab-btn-logistics-callouts" data-tab="callouts"
                class="logistics-left-tab-btn py-1 rounded-md text-slate-600 hover:text-slate-900 cursor-pointer transition">
                💬 注記 (<span id="logistics-callouts-count">{{ count($callouts) }}</span>)
            </button>
        </div>
    </div>

    <!-- タブ1: 経路一覧（LogisticsDayPhase 絞り込みチップ + 工程順並べ替え） -->
    <div id="tab-panel-logistics-routes" class="flex-1 flex flex-col min-h-0 overflow-hidden text-xs">
        <div class="p-2 border-b border-slate-100 bg-slate-50/40 shrink-0 space-y-1">
            <div class="text-[10px] font-bold text-slate-500">日程フェーズ絞り込み</div>
            <div id="logistics-phase-filters" class="flex flex-wrap gap-1">
                <button type="button" data-phase-filter="all"
                    class="logistics-phase-chip px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-600 text-white border border-indigo-600 cursor-pointer transition">
                    すべて
                </button>
                @foreach($dayPhases as $phase)
                    <button type="button" data-phase-filter="{{ $phase['value'] }}"
                        class="logistics-phase-chip px-2 py-0.5 rounded-full text-[10px] font-bold bg-white text-slate-600 border border-slate-300 hover:bg-slate-100 cursor-pointer transition">
                        {{ $phase['short_label'] }}
                    </button>
                @endforeach
            </div>
        </div>

        <div id="logistics-routes-list" class="flex-1 overflow-y-auto p-2 space-y-1.5"></div>
    </div>

    <!-- タブ2: 拠点ポイントパレット＆配置一覧 -->
    <div id="tab-panel-logistics-points" class="hidden flex-1 flex-col min-h-0 overflow-hidden text-xs">
        <div class="p-2 border-b border-slate-100 bg-slate-50/40 space-y-1.5 shrink-0">
            <div class="text-[10px] font-bold text-slate-600">ポイント種別を選択して地図へ配置またはD&amp;D</div>
            <div id="logistics-point-palette" class="grid grid-cols-1 gap-1">
                @foreach($pointTypes as $pt)
                    <div class="logistics-point-palette-item flex items-center justify-between gap-2 p-1.5 bg-white hover:bg-indigo-50/60 border border-slate-200 hover:border-indigo-300 rounded-lg cursor-grab active:cursor-grabbing transition select-none"
                        draggable="true"
                        data-point-type="{{ $pt['value'] }}"
                        data-default-label="{{ $pt['short_label'] }}"
                        data-color-hex="{{ $pt['default_color_hex'] }}">
                        <div class="flex items-center space-x-1.5 min-w-0 pointer-events-none">
                            <span class="logistics-swatch inline-block w-2.5 h-2.5 rounded-full shrink-0" data-color-hex="{{ $pt['default_color_hex'] }}"></span>
                            <span class="text-xs shrink-0">{{ $pt['icon'] }}</span>
                            <span class="font-bold text-slate-800 truncate text-[11px]">{{ $pt['label'] }}</span>
                        </div>
                        <span class="text-[9px] text-slate-400 shrink-0">配置</span>
                    </div>
                @endforeach
            </div>
        </div>
        <div id="logistics-points-list" class="flex-1 overflow-y-auto p-2 space-y-1.5"></div>
    </div>

    <!-- タブ3: 吹き出し・メモ一覧 -->
    <div id="tab-panel-logistics-callouts" class="hidden flex-1 flex-col min-h-0 overflow-hidden text-xs">
        <div class="p-2 border-b border-slate-100 bg-slate-50/40 text-[10px] text-slate-500 shrink-0">
            クリックすると対象の吹き出し・メモへズーム移動します。上部の「💬 吹き出し」「📝 メモ」ボタンからも新規配置できます。
        </div>
        <div id="logistics-callouts-list" class="flex-1 overflow-y-auto p-2 space-y-1.5"></div>
    </div>
</aside>
