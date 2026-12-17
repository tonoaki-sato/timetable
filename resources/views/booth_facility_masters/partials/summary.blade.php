<details class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden group">
    <summary class="px-4 py-2.5 bg-slate-50 hover:bg-slate-100/70 transition flex flex-wrap items-center justify-between gap-2 cursor-pointer select-none text-xs">
        <div class="flex items-center space-x-2 font-bold text-slate-800">
            <span class="w-4 text-center text-slate-400 group-open:rotate-90 transition-transform duration-150 inline-block">▶</span>
            <span>📊</span>
            <span>区分別・参加日程別・エリア別サマリー（クリックで展開・一覧絞り込み）</span>
        </div>
        <div class="flex flex-wrap items-center gap-1.5 text-[11px] font-mono font-bold">
            <span class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200">
                🗺️ 図面配置済 {{ $summary->placedCount }} / {{ $summary->totalMasters }}件
            </span>
            @if($unassignedApprovedCount > 0)
                <span class="px-2 py-0.5 rounded-md bg-amber-50 text-amber-800 border border-amber-200">
                    🎪 未割当の承認済申込 {{ $unassignedApprovedCount }}件
                </span>
            @endif
            <span class="px-2 py-0.5 rounded-md bg-indigo-50 text-indigo-700 border border-indigo-200">
                🎪 出店ブース {{ $summary->totalBooths }}件
            </span>
            <span class="px-2 py-0.5 rounded-md bg-cyan-50 text-cyan-800 border border-cyan-200">
                🚰 現場設備 {{ $summary->totalFacilities }}箇所
            </span>
            @foreach($participationDays as $pDay)
                <span class="px-2 py-0.5 rounded-md border {{ $pDay->badgeClasses() }}">
                    {{ $pDay->icon() }} {{ $pDay->label() }} {{ $summary->participationDayCounts[$pDay->value] ?? 0 }}件
                </span>
            @endforeach
            <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 border border-slate-200">
                📐 {{ $areas->count() }}エリア
            </span>
        </div>
    </summary>

    <div class="p-4 border-t border-slate-200 space-y-4 bg-slate-50/40">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            <!-- 出店ブース区分サマリー -->
            <div class="bg-white border border-slate-200 rounded-xl p-3.5 shadow-2xs">
                <div class="flex items-center justify-between mb-2 pb-1.5 border-b border-slate-100">
                    <span class="text-xs font-bold text-slate-700 flex items-center space-x-1">
                        <span>🎪</span>
                        <span>出店ブース区分 (全{{ $summary->totalBooths }}件)</span>
                    </span>
                    <a href="{{ route('booth-facility-masters.index', ['festival_edition_id' => $edition->id, 'group' => 'booth']) }}"
                        class="text-[11px] font-bold text-indigo-600 hover:text-indigo-800 hover:underline transition">
                        ブースのみ表示 →
                    </a>
                </div>
                <div class="grid grid-cols-2 gap-1.5 text-xs">
                    @foreach($summary->boothCategories as $key => $cat)
                        <a href="{{ route('booth-facility-masters.index', ['festival_edition_id' => $edition->id, 'group' => 'booth', 'category' => $cat['key'] ?? $key]) }}"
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

            <!-- 現場設備区分サマリー -->
            <div class="bg-white border border-slate-200 rounded-xl p-3.5 shadow-2xs">
                <div class="flex items-center justify-between mb-2 pb-1.5 border-b border-slate-100">
                    <span class="text-xs font-bold text-slate-700 flex items-center space-x-1">
                        <span>🚰</span>
                        <span>現場設備区分 (全{{ $summary->totalFacilities }}箇所)</span>
                    </span>
                    <a href="{{ route('booth-facility-masters.index', ['festival_edition_id' => $edition->id, 'group' => 'facility']) }}"
                        class="text-[11px] font-bold text-indigo-600 hover:text-indigo-800 hover:underline transition">
                        設備のみ表示 →
                    </a>
                </div>
                <div class="grid grid-cols-2 gap-1.5 text-xs">
                    @foreach($summary->facilityCategories as $key => $fac)
                        <a href="{{ route('booth-facility-masters.index', ['festival_edition_id' => $edition->id, 'group' => 'facility', 'category' => $fac['key'] ?? $key]) }}"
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

        <!-- エリア別 設置形態内訳 -->
        <div class="space-y-2">
            <div class="text-xs font-bold text-slate-700 flex items-center space-x-1">
                <span>⛺</span>
                <span>エリア別内訳</span>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                @foreach($summary->areaBoothTypes as $abt)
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
                                <a href="{{ route('booth-facility-masters.index', ['festival_edition_id' => $edition->id, 'area_id' => $abt['area_id']]) }}"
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
                                <div class="text-[11px] text-slate-400 py-1 text-center">（登録なし）</div>
                            @endforelse
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</details>
