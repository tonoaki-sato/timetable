<!-- 3.5. 🧭 当運行計画 関連全画面ポータル（16画面横断リンク） -->
<div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs p-3.5 space-y-3">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1 pb-2 border-b border-slate-100">
        <div class="flex items-center space-x-2">
            <span class="text-base sm:text-lg shrink-0">🧭</span>
            <div>
                <h2 class="text-xs font-bold text-slate-900">この運行日に紐づく機能・計画・記録</h2>
                <p class="text-[10px] text-slate-500">「{{ $timetable->name }}」の進行・編成・会場配置・ござ市当日運用の全画面へ移動できます</p>
            </div>
        </div>
        <span class="inline-flex items-center self-start sm:self-auto text-[10px] font-mono font-bold text-slate-600 bg-slate-100 border border-slate-200 px-2 py-0.5 rounded-lg shrink-0">
            全16画面ポータル
        </span>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5">
        <!-- 1. 進行・タイムライン -->
        <div class="bg-slate-50/70 border border-slate-200/80 rounded-xl p-2.5 space-y-1.5">
            <div class="px-1.5 py-0.5 text-[11px] font-bold text-indigo-800 flex items-center justify-between">
                <span>⏱️ 進行・タイムライン</span>
                <span class="text-[9px] font-mono text-indigo-500">4画面</span>
            </div>
            <div class="space-y-1">
                <a href="{{ route('timetable.index', ['timetable_id' => $timetable->id]) }}"
                    class="flex items-center justify-between px-2.5 py-1.5 bg-white hover:bg-indigo-50 border border-slate-200/80 hover:border-indigo-300 rounded-lg text-xs transition group">
                    <span class="font-bold text-slate-800 group-hover:text-indigo-700 truncate flex items-center space-x-1.5">
                        <span>⏱️</span>
                        <span>当日進行表</span>
                    </span>
                    <span class="text-[10px] text-slate-400 group-hover:text-indigo-600 shrink-0 ml-1">→</span>
                </a>
                <a href="{{ route('timetables.lane-timeline', $timetable) }}"
                    class="flex items-center justify-between px-2.5 py-1.5 bg-white hover:bg-indigo-50 border border-slate-200/80 hover:border-indigo-300 rounded-lg text-xs transition group">
                    <span class="font-bold text-slate-800 group-hover:text-indigo-700 truncate flex items-center space-x-1.5">
                        <span>📊</span>
                        <span>班別タイムライン</span>
                    </span>
                    <span class="text-[10px] text-slate-400 group-hover:text-indigo-600 shrink-0 ml-1">→</span>
                </a>
                <a href="{{ route('timetables.staff-timeline', $timetable) }}"
                    class="flex items-center justify-between px-2.5 py-1.5 bg-white hover:bg-indigo-50 border border-slate-200/80 hover:border-indigo-300 rounded-lg text-xs transition group">
                    <span class="font-bold text-slate-800 group-hover:text-indigo-700 truncate flex items-center space-x-1.5">
                        <span>👥</span>
                        <span>スタッフタイムライン</span>
                    </span>
                    <span class="text-[10px] text-slate-400 group-hover:text-indigo-600 shrink-0 ml-1">→</span>
                </a>
                <a href="{{ route('timetables.logistics-timeline', $timetable) }}"
                    class="flex items-center justify-between px-2.5 py-1.5 bg-white hover:bg-indigo-50 border border-slate-200/80 hover:border-indigo-300 rounded-lg text-xs transition group">
                    <span class="font-bold text-slate-800 group-hover:text-indigo-700 truncate flex items-center space-x-1.5">
                        <span>🚚</span>
                        <span>搬出入タイムライン</span>
                    </span>
                    <span class="text-[10px] text-slate-400 group-hover:text-indigo-600 shrink-0 ml-1">→</span>
                </a>
            </div>
        </div>

        <!-- 2. 編成・計画 -->
        <div class="bg-slate-50/70 border border-slate-200/80 rounded-xl p-2.5 space-y-1.5">
            <div class="px-1.5 py-0.5 text-[11px] font-bold text-slate-800 flex items-center justify-between">
                <span>📋 編成・計画</span>
                <span class="text-[9px] font-mono text-slate-500">4画面</span>
            </div>
            <div class="space-y-1">
                <a href="{{ route('timetables.lanes.index', $timetable) }}"
                    class="flex items-center justify-between px-2.5 py-1.5 bg-white hover:bg-indigo-50 border border-slate-200/80 hover:border-indigo-300 rounded-lg text-xs transition group">
                    <span class="font-bold text-slate-800 group-hover:text-indigo-700 truncate flex items-center space-x-1.5">
                        <span>🏷️</span>
                        <span>担当班編成</span>
                    </span>
                    <span class="text-[10px] font-mono font-bold px-1.5 py-0.2 rounded bg-slate-100 text-slate-600 shrink-0 ml-1">{{ $overview->lanesCount }}班</span>
                </a>
                <a href="{{ route('timetables.tasks.index', $timetable) }}"
                    class="flex items-center justify-between px-2.5 py-1.5 bg-white hover:bg-indigo-50 border border-slate-200/80 hover:border-indigo-300 rounded-lg text-xs transition group">
                    <span class="font-bold text-slate-800 group-hover:text-indigo-700 truncate flex items-center space-x-1.5">
                        <span>📋</span>
                        <span>タスク計画</span>
                    </span>
                    <span class="text-[10px] font-mono font-bold px-1.5 py-0.2 rounded bg-slate-100 text-slate-600 shrink-0 ml-1">{{ $overview->totalTasks }}件</span>
                </a>
                <a href="{{ route('timetables.assignments', $timetable) }}"
                    class="flex items-center justify-between px-2.5 py-1.5 bg-white hover:bg-indigo-50 border border-slate-200/80 hover:border-indigo-300 rounded-lg text-xs transition group">
                    <span class="font-bold text-slate-800 group-hover:text-indigo-700 truncate flex items-center space-x-1.5">
                        <span>👥</span>
                        <span>人員事前配置</span>
                    </span>
                    <span class="text-[10px] font-mono font-bold px-1.5 py-0.2 rounded bg-slate-100 text-slate-600 shrink-0 ml-1">{{ $overview->totalAssignedPeople }}/{{ $overview->totalRequiredPeople }}名</span>
                </a>
                <a href="{{ route('timetables.logistics.index', $timetable) }}"
                    class="flex items-center justify-between px-2.5 py-1.5 bg-white hover:bg-indigo-50 border border-slate-200/80 hover:border-indigo-300 rounded-lg text-xs transition group">
                    <span class="font-bold text-slate-800 group-hover:text-indigo-700 truncate flex items-center space-x-1.5">
                        <span>🚚</span>
                        <span>搬出入計画</span>
                    </span>
                    <span class="text-[10px] font-mono font-bold px-1.5 py-0.2 rounded bg-slate-100 text-slate-600 shrink-0 ml-1">{{ $overview->totalLogisticsPlans }}件</span>
                </a>
            </div>
        </div>

        <!-- 3. 配置・図面 -->
        <div class="bg-slate-50/70 border border-slate-200/80 rounded-xl p-2.5 space-y-1.5">
            <div class="px-1.5 py-0.5 text-[11px] font-bold text-emerald-800 flex items-center justify-between">
                <span>🗺️ 配置・図面</span>
                <span class="text-[9px] font-mono text-emerald-600">4画面</span>
            </div>
            <div class="space-y-1">
                <a href="{{ route('timetables.layouts.index', $timetable) }}"
                    class="flex items-center justify-between px-2.5 py-1.5 bg-white hover:bg-indigo-50 border border-slate-200/80 hover:border-indigo-300 rounded-lg text-xs transition group">
                    <span class="font-bold text-slate-800 group-hover:text-indigo-700 truncate flex items-center space-x-1.5">
                        <span>🗺️</span>
                        <span>配置計画サマリー</span>
                    </span>
                    <span class="text-[10px] font-mono font-bold px-1.5 py-0.2 rounded bg-slate-100 text-slate-600 shrink-0 ml-1">{{ $overview->layoutItemsCount }}件</span>
                </a>
                <a href="{{ route('timetables.layouts.booths', $timetable) }}"
                    class="flex items-center justify-between px-2.5 py-1.5 bg-white hover:bg-indigo-50 border border-slate-200/80 hover:border-indigo-300 rounded-lg text-xs transition group">
                    <span class="font-bold text-slate-800 group-hover:text-indigo-700 truncate flex items-center space-x-1.5">
                        <span>📋</span>
                        <span>配置一覧（ブース・設備）</span>
                    </span>
                    <span class="text-[10px] font-mono font-bold px-1.5 py-0.2 rounded bg-slate-100 text-slate-600 shrink-0 ml-1">{{ $overview->layoutItemsCount }}件</span>
                </a>
                <a href="{{ route('timetables.site-maps.editor', $timetable) }}"
                    class="flex items-center justify-between px-2.5 py-1.5 bg-white hover:bg-indigo-50 border border-slate-200/80 hover:border-indigo-300 rounded-lg text-xs transition group">
                    <span class="font-bold text-slate-800 group-hover:text-indigo-700 truncate flex items-center space-x-1.5">
                        <span>🎨</span>
                        <span>白地図エディタ</span>
                    </span>
                    <span class="text-[10px] font-mono font-bold px-1.5 py-0.2 rounded bg-slate-100 text-slate-600 shrink-0 ml-1">{{ $overview->siteMapPlacementsCount }}配置</span>
                </a>
                <a href="{{ route('timetables.cone-maps.editor', $timetable) }}"
                    class="flex items-center justify-between px-2.5 py-1.5 bg-white hover:bg-indigo-50 border border-slate-200/80 hover:border-indigo-300 rounded-lg text-xs transition group">
                    <span class="font-bold text-slate-800 group-hover:text-indigo-700 truncate flex items-center space-x-1.5">
                        <span>🔺</span>
                        <span>カラーコーン配置エディタ</span>
                    </span>
                    <span class="text-[10px] font-mono font-bold px-1.5 py-0.2 rounded bg-slate-100 text-slate-600 shrink-0 ml-1">{{ $overview->coneMapObjectsCount }}件</span>
                </a>
            </div>
        </div>

        <!-- 4. ござ市・当日運用 -->
        <div class="bg-slate-50/70 border border-slate-200/80 rounded-xl p-2.5 space-y-1.5">
            <div class="px-1.5 py-0.5 text-[11px] font-bold text-orange-800 flex items-center justify-between">
                <span>🎪 ござ市・当日運用</span>
                <span class="text-[9px] font-mono text-orange-600">4画面</span>
            </div>
            <div class="space-y-1">
                <a href="{{ route('timetables.goza.extinguishers.index', $timetable) }}"
                    class="flex items-center justify-between px-2.5 py-1.5 bg-white hover:bg-indigo-50 border border-slate-200/80 hover:border-indigo-300 rounded-lg text-xs transition group">
                    <span class="font-bold text-slate-800 group-hover:text-indigo-700 truncate flex items-center space-x-1.5">
                        <span>🧯</span>
                        <span>区画配置＆消火器算定</span>
                    </span>
                    <span class="text-[10px] font-mono font-bold px-1.5 py-0.2 rounded bg-slate-100 text-slate-600 shrink-0 ml-1">{{ $overview->gozaExtinguishersCount }}本</span>
                </a>
                <a href="{{ route('timetables.goza.checkin.index', $timetable) }}"
                    class="flex items-center justify-between px-2.5 py-1.5 bg-white hover:bg-indigo-50 border border-slate-200/80 hover:border-indigo-300 rounded-lg text-xs transition group">
                    <span class="font-bold text-slate-800 group-hover:text-indigo-700 truncate flex items-center space-x-1.5">
                        <span>📋</span>
                        <span>本陣受付・集金・貸出返却</span>
                    </span>
                    <span class="text-[10px] font-mono font-bold px-1.5 py-0.2 rounded bg-slate-100 text-slate-600 shrink-0 ml-1">{{ $overview->gozaCheckinsCount }}件</span>
                </a>
                <a href="{{ route('timetables.goza.setup-patrol.index', $timetable) }}"
                    class="flex items-center justify-between px-2.5 py-1.5 bg-white hover:bg-indigo-50 border border-slate-200/80 hover:border-indigo-300 rounded-lg text-xs transition group">
                    <span class="font-bold text-slate-800 group-hover:text-indigo-700 truncate flex items-center space-x-1.5">
                        <span>🦺</span>
                        <span>設営巡回＆消火器持参配布</span>
                    </span>
                    <span class="text-[10px] text-slate-400 group-hover:text-indigo-600 shrink-0 ml-1">→</span>
                </a>
                <a href="{{ route('timetables.goza.incidents.index', $timetable) }}"
                    class="flex items-center justify-between px-2.5 py-1.5 bg-white hover:bg-indigo-50 border border-slate-200/80 hover:border-indigo-300 rounded-lg text-xs transition group">
                    <span class="font-bold text-slate-800 group-hover:text-indigo-700 truncate flex items-center space-x-1.5">
                        <span>🚨</span>
                        <span>現場インシデント記録</span>
                    </span>
                    <span class="text-[10px] font-mono font-bold px-1.5 py-0.2 rounded {{ $overview->gozaIncidentsCount > 0 ? 'bg-red-100 text-red-700' : 'bg-slate-100 text-slate-600' }} shrink-0 ml-1">{{ $overview->gozaIncidentsCount }}件</span>
                </a>
            </div>
        </div>
    </div>
</div>
