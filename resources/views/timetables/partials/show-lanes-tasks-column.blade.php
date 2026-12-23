<!-- 左カラム (lg:col-span-4): 担当班体制（回次共通） ＆ タスク進捗 -->
<div class="lg:col-span-4 space-y-3">
    @php
        $orderedLanes = $editionLanes ?? collect();
        $orderedLaneIds = $orderedLanes->pluck('lane_id')->map(static fn ($id): int => (int) $id)->all();
    @endphp
    <!-- 担当班体制状況 -->
    <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs p-3 space-y-2.5">
        <div class="flex items-center justify-between pb-2 border-b border-slate-100">
            <h3 class="font-bold text-xs text-slate-900 flex items-center space-x-1.5">
                <span>🏷️</span>
                <span>担当班体制（{{ $orderedLanes->count() }}班・回次共通）</span>
            </h3>
            <a href="{{ route('edition-lanes.index', array_filter(['festival_edition_id' => $timetable->festival_edition_id])) }}"
                class="px-2 py-0.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 rounded text-[11px] font-bold transition flex items-center space-x-0.5">
                <span>体制を開く</span>
                <span>→</span>
            </a>
        </div>

        <div class="grid grid-cols-2 gap-1.5 max-h-56 overflow-y-auto pr-0.5">
            @forelse($orderedLanes as $lane)
            @php
                $parentMasterId = $lane->lane?->parent_lane_id;
                $isChildItem = $parentMasterId !== null && in_array((int) $parentMasterId, $orderedLaneIds, true);
            @endphp
            <div class="p-2 rounded-lg border border-slate-100 {{ $isChildItem ? 'bg-slate-50/40 pl-3' : 'bg-slate-50/80' }} space-y-0.5">
                <div class="flex items-center justify-between gap-1">
                    <span class="inline-flex items-center text-xs font-bold text-slate-800 truncate">
                        @if($isChildItem)
                            <span class="text-slate-400 mr-1 shrink-0 font-mono">└</span>
                        @endif
                        <span class="mr-1 shrink-0">{{ $lane->presenter()->iconLabel() }}</span>
                        <span class="truncate">{{ $lane->name }}</span>
                    </span>
                    <span class="px-1 py-0.2 rounded text-[9px] font-bold border shrink-0 {{ $lane->presenter()->laneTypeBadgeClasses() }}">
                        {{ $lane->presenter()->laneTypeShortLabel() }}
                    </span>
                </div>
                <div class="text-[10px] text-slate-600 truncate flex items-center justify-between gap-1">
                    <span class="truncate">
                        <span class="text-slate-400">{{ $lane->leadRoleLabel() }}:</span>
                        <strong class="font-medium {{ $lane->leadStaff ? 'text-indigo-700' : 'text-slate-400' }}">
                            {{ $lane->leadStaff ? $lane->leadStaff->name : '未設定' }}
                        </strong>
                    </span>
                    <span class="text-[9px] font-mono text-slate-400 shrink-0">{{ $lane->staffAssignmentsForDate($timetable->target_date)->count() }}名</span>
                </div>
            </div>
            @empty
            <div class="col-span-2 py-4 text-center text-slate-400 text-xs">
                担当班体制が登録されていません。
            </div>
            @endforelse
        </div>
    </div>

    <!-- 作業タスク・班別配置サマリー -->
    <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs p-3 space-y-2.5">
        <div class="flex items-center justify-between pb-2 border-b border-slate-100">
            <h3 class="font-bold text-xs text-slate-900 flex items-center space-x-1.5">
                <span>📋</span>
                <span>作業タスク・班別配置サマリー</span>
            </h3>
            <a href="{{ route('tasks.index', array_filter(['date' => $timetable->target_date?->toDateString()])) }}"
                class="px-2 py-0.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded text-[11px] font-bold transition flex items-center space-x-0.5 shadow-2xs">
                <span>タスク管理へ</span>
                <span>→</span>
            </a>
        </div>

        <div class="grid grid-cols-2 gap-2">
            <div class="p-2 bg-slate-50 rounded-lg border border-slate-100">
                <span class="text-[10px] font-bold text-slate-500 block">登録タスク総数</span>
                <div class="flex items-baseline space-x-1">
                    <strong class="text-base font-bold font-mono text-slate-900">{{ $overview->totalTasks }}</strong>
                    <span class="text-[10px] text-slate-500">件</span>
                </div>
            </div>

            <div class="p-2 bg-slate-50 rounded-lg border border-slate-100">
                <span class="text-[10px] font-bold text-slate-500 block">最優先タスク</span>
                <div class="flex items-baseline space-x-1">
                    <strong class="text-base font-bold font-mono {{ $overview->criticalTasksCount > 0 ? 'text-rose-700' : 'text-slate-800' }}">{{ $overview->criticalTasksCount }}</strong>
                    <span class="text-[10px] text-slate-500">件</span>
                </div>
            </div>

            <div class="p-2 bg-slate-50 rounded-lg border border-slate-100">
                <span class="text-[10px] font-bold text-slate-500 block">各班メンバー数</span>
                <div class="flex items-baseline space-x-1">
                    <strong class="text-base font-bold font-mono text-indigo-700">{{ $overview->memberStaffCount }}</strong>
                    <span class="text-[10px] text-slate-500">人</span>
                </div>
            </div>

            <div class="p-2 bg-slate-50 rounded-lg border border-slate-100">
                <span class="text-[10px] font-bold text-slate-500 block">応援派遣中</span>
                <div class="flex items-baseline space-x-1">
                    <strong class="text-base font-bold font-mono {{ $overview->activeDispatchesCount > 0 ? 'text-amber-700' : 'text-slate-700' }}">
                        {{ $overview->activeDispatchesCount }}
                    </strong>
                    <span class="text-[10px] text-slate-500">人</span>
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end">
            <a href="{{ route('assignments.index', array_filter(['festival_edition_id' => $timetable->festival_edition_id, 'date' => $timetable->target_date?->toDateString()])) }}" class="text-indigo-700 font-bold hover:underline text-[11px]">
                人員割り当て・応援派遣へ →
            </a>
        </div>
    </div>
</div>
