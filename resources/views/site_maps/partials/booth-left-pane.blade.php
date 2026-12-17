@php
    $mastersMeta = $payload['masters_meta'] ?? [];
    $groupedMasters = collect($mastersMeta)->groupBy(static fn (array $m): string => (string) ($m['area_id'] ?? 'unassigned'));
    $areasById = collect($payload['areas'] ?? [])->keyBy('id');
@endphp

<!-- 左ペイン: ブース・設備マスター パレット（開催年次配下・参加日程絞り込み対応） -->
<aside class="w-full lg:w-72 shrink-0 bg-white border border-slate-200 rounded-2xl shadow-xs flex flex-col overflow-hidden h-[78vh] min-h-[600px]">
    <div class="p-2.5 border-b border-slate-200 bg-slate-50/70 space-y-2 shrink-0">
        <div class="flex items-center justify-between gap-2">
            <h2 class="text-xs font-bold text-slate-800 flex items-center space-x-1">
                <span>🗂️</span>
                <span>ブース・設備マスター</span>
            </h2>
            <span id="palette-count-badge" class="font-mono text-[10px] font-bold px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200">
                全{{ count($mastersMeta) }}件
            </span>
        </div>

        <!-- 参加日程絞り込みセレクト -->
        <div>
            <label for="master-palette-participation-filter" class="sr-only">参加日程で絞り込み</label>
            <select id="master-palette-participation-filter"
                class="w-full px-2.5 py-1 bg-white border border-slate-300 rounded-lg text-xs font-bold text-slate-700 focus:outline-none focus:ring-1 focus:ring-indigo-500">
                <option value="">すべての参加日程（全{{ count($mastersMeta) }}件）</option>
                <option value="day1_active">1日目対象（両日＋1日目）</option>
                <option value="day2_active">2日目対象（両日＋2日目）</option>
                <option value="both">📅 両日のみ</option>
                <option value="day1">1️⃣ 1日目のみ</option>
                <option value="day2">2️⃣ 2日目のみ</option>
            </select>
        </div>

        <input type="text" id="master-palette-search" placeholder="コード・名称・区分で検索..."
            class="w-full px-2.5 py-1 bg-white border border-slate-300 rounded-lg text-xs text-slate-800 focus:outline-none focus:ring-1 focus:ring-indigo-500">

        <div class="grid grid-cols-3 gap-1 bg-slate-200/70 p-0.5 rounded-lg text-[11px] font-bold" id="palette-status-tabs">
            <button type="button" data-filter="all" class="palette-tab-btn py-1 rounded-md bg-white text-indigo-700 shadow-2xs cursor-pointer transition">
                すべて
            </button>
            <button type="button" data-filter="unplaced" class="palette-tab-btn py-1 rounded-md text-slate-600 hover:text-slate-900 cursor-pointer transition">
                未配置
            </button>
            <button type="button" data-filter="placed" class="palette-tab-btn py-1 rounded-md text-slate-600 hover:text-slate-900 cursor-pointer transition">
                配置済
            </button>
        </div>
    </div>

    <div class="flex-1 overflow-y-auto p-2 space-y-2 text-xs" id="master-palette-list">
        @forelse($groupedMasters as $areaKey => $areaMasters)
            @php
                $areaObj = $areaKey !== 'unassigned' ? $areasById->get((int) $areaKey) : null;
                $areaLabel = $areaObj['name'] ?? ($areaMasters->first()['area_name'] ?? 'エリア未設定');
            @endphp
            <details open class="border border-slate-200 rounded-xl overflow-hidden bg-slate-50/40 master-area-group">
                <summary class="px-2.5 py-1.5 bg-slate-100/80 hover:bg-slate-200/60 cursor-pointer select-none flex items-center justify-between font-bold text-[11px] text-slate-700">
                    <span class="truncate">{{ $areaLabel }}</span>
                    <span class="font-mono text-[10px] text-slate-500 shrink-0">{{ $areaMasters->count() }}件</span>
                </summary>
                <div class="p-1.5 space-y-1 bg-white">
                    @foreach($areaMasters as $m)
                        @php
                            $pDayVal = $m['participation_days'] ?? 'both';
                            $pDayLabel = $m['participation_day_label'] ?? '両日';
                            $pDayBadge = $m['participation_day_badge'] ?? 'bg-indigo-50 text-indigo-700 border-indigo-200';
                            $searchKeywords = mb_strtolower(($m['code'] ?? '').' '.($m['display_name'] ?? '').' '.($m['category_label'] ?? '').' '.$areaLabel.' '.$pDayLabel);
                        @endphp
                        <div class="master-palette-item group flex items-center justify-between gap-1.5 p-1.5 rounded-lg border border-slate-200 bg-white hover:border-indigo-300 hover:bg-indigo-50/40 transition cursor-grab active:cursor-grabbing"
                            draggable="true"
                            data-master-id="{{ $m['id'] }}"
                            data-participation-days="{{ $pDayVal }}"
                            data-search="{{ $searchKeywords }}">
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center space-x-1">
                                    <span class="px-1 py-0.2 rounded font-mono text-[10px] font-bold bg-slate-100 border border-slate-300 text-slate-800 shrink-0">
                                        {{ $m['code'] }}
                                    </span>
                                    <span class="text-[11px] shrink-0" title="{{ $m['category_label'] ?? '' }}">{{ $m['category_icon'] ?? '🎪' }}</span>
                                    <span class="font-bold text-slate-800 truncate text-[11px]">{{ $m['display_name'] }}</span>
                                </div>
                                <div class="mt-0.5 flex items-center gap-1">
                                    <span class="px-1 py-0 rounded text-[9px] font-bold border {{ $pDayBadge }}">{{ $pDayLabel }}</span>
                                </div>
                            </div>
                            <span class="palette-placement-badge shrink-0 px-1.5 py-0.5 rounded text-[9px] font-bold bg-slate-100 text-slate-500 border border-slate-200">
                                未配置
                            </span>
                        </div>
                    @endforeach
                </div>
            </details>
        @empty
            <div class="p-6 text-center text-slate-400 space-y-2">
                <p class="font-bold">対象開催年次のブース・設備マスターが未登録です</p>
                <p class="text-[11px]">ブース・設備マスター画面から登録してください。</p>
                <a href="{{ route('booth-facility-masters.index', ['festival_edition_id' => $siteMap->festival_edition_id]) }}"
                    class="inline-flex items-center space-x-1 px-2.5 py-1 bg-indigo-600 text-white rounded-lg font-bold hover:bg-indigo-700 transition">
                    <span>🗂️</span>
                    <span>マスター台帳へ</span>
                </a>
            </div>
        @endforelse
    </div>

    <!-- 20m衛生監査アラートサマリー -->
    <div class="p-2.5 border-t border-slate-200 bg-slate-50 shrink-0 space-y-1.5" id="hygiene-audit-panel">
        <div class="flex items-center justify-between text-[11px] font-bold">
            <span class="text-slate-700 flex items-center space-x-1">
                <span>💧</span>
                <span>20m衛生チェック監査</span>
            </span>
            <span id="hygiene-status-pill" class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200 font-mono text-[10px]">
                OK
            </span>
        </div>
        <div id="hygiene-alerts-list" class="max-h-24 overflow-y-auto space-y-1 text-[10px] text-slate-600">
            <span class="text-slate-400">給水設備・屋外調理ブースを自動監査中...</span>
        </div>
    </div>
</aside>
