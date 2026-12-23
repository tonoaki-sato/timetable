<div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5">
    <!-- 1. 予定タスク KPI -->
    <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs p-3 flex flex-col justify-between">
        <div class="flex items-center justify-between text-xs">
            <span class="font-bold text-slate-700 flex items-center space-x-1">
                <span>📋</span>
                <span>予定タスク</span>
            </span>
            <span class="font-mono font-bold text-xs text-indigo-600">
                {{ $overview->totalTasks }}件
            </span>
        </div>
        <div class="flex items-center justify-between text-[11px] text-slate-500 font-mono mt-2">
            <span>定常: <strong class="text-sky-700">{{ $overview->routineTasksCount }}</strong></span>
            <span>スポット: <strong class="text-slate-700">{{ $overview->spotTasksCount }}</strong></span>
            @if($overview->criticalTasksCount > 0)
                <span class="text-red-600 font-bold text-[10px] bg-red-50 px-1 rounded">最優先: {{ $overview->criticalTasksCount }}</span>
            @endif
        </div>
    </div>

    <!-- 2. 班別人員体制 KPI -->
    <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs p-3 flex flex-col justify-between">
        <div class="flex items-center justify-between text-xs">
            <span class="font-bold text-slate-700 flex items-center space-x-1">
                <span>👥</span>
                <span>班別人員体制</span>
            </span>
            <span class="font-mono font-bold text-xs text-indigo-700">
                メンバー {{ $overview->memberStaffCount }}名
            </span>
        </div>
        <div class="flex items-center justify-between text-[11px] text-slate-500 font-mono mt-2">
            <span>担当班: <strong class="text-slate-700">{{ $overview->sectionsCount }}班</strong></span>
            <span>班長設定: <strong class="text-slate-700">{{ $overview->leadConfiguredCount }}班</strong></span>
            @if($overview->activeDispatchesCount > 0)
                <span class="text-amber-700 font-bold text-[10px] bg-amber-50 px-1 rounded">応援中: {{ $overview->activeDispatchesCount }}</span>
            @endif
        </div>
    </div>

    <!-- 3. 資材・物流配備 KPI -->
    <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs p-3 flex flex-col justify-between">
        <div class="flex items-center justify-between text-xs">
            <span class="font-bold text-slate-700 flex items-center space-x-1">
                <span>🚚</span>
                <span>資材物流配備</span>
            </span>
            <span class="font-mono font-bold text-xs text-sky-700">
                {{ $overview->completedLogisticsOperations }}/{{ $overview->totalLogisticsOperations }} <span class="text-[10px]">完了</span> ({{ $overview->logisticsProgressPercent }}%)
            </span>
        </div>
        <!-- プログレスバー -->
        <div class="w-full bg-slate-100 rounded-full h-1.5 overflow-hidden my-1.5">
            <div class="progress-bar-fill bg-sky-500 h-1.5 rounded-full transition-all duration-300"
                 data-percent="{{ $overview->logisticsProgressPercent }}"></div>
        </div>
        <div class="flex items-center justify-between text-[11px] text-slate-500 font-mono">
            <span>対象機材: <strong class="text-slate-800">{{ $overview->uniqueEquipmentCount }}種</strong></span>
            @if($overview->inProgressLogisticsOperations > 0)
                <span>作業中: <strong class="text-sky-600">{{ $overview->inProgressLogisticsOperations }}</strong></span>
            @endif
            @if($overview->witnessRequiredOperations > 0)
                <span class="text-red-600 font-bold text-[10px] bg-red-50 px-1 rounded">立会必須: {{ $overview->witnessRequiredOperations }}</span>
            @endif
        </div>
    </div>

    <!-- 4. 道路規制 ＆ 現場要請 KPI -->
    <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs p-3 flex flex-col justify-between">
        <div class="flex items-center justify-between text-xs">
            <span class="font-bold text-slate-700 flex items-center space-x-1">
                <span>🚧</span>
                <span>規制 ＆ 現場要請</span>
            </span>
            @if($overview->hasActiveRoadClosure)
                <span class="inline-flex items-center px-1.5 py-0.2 rounded text-[10px] font-bold bg-red-100 text-red-800 animate-pulse">
                    車両通行止め中
                </span>
            @elseif($overview->roadPeriodsCount > 0)
                <span class="text-[10px] font-mono font-bold text-red-700 bg-red-50 px-1.5 py-0.2 rounded border border-red-200">
                    {{ $overview->roadPeriodsCount }}件規制予定
                </span>
            @else
                <span class="text-[10px] font-mono text-slate-500 bg-slate-50 px-1.5 py-0.2 rounded">
                    規制なし
                </span>
            @endif
        </div>
        <div class="w-full bg-slate-100 rounded-full h-1.5 overflow-hidden my-1.5">
            <div class="progress-bar-fill {{ $overview->pendingSectionRequestsCount > 0 ? 'bg-amber-500' : 'bg-emerald-500' }} h-1.5 rounded-full transition-all duration-300"
                 data-percent="{{ $overview->pendingSectionRequestsCount > 0 ? 100 : 0 }}"></div>
        </div>
        <div class="flex items-center justify-between text-[11px] text-slate-600 font-mono">
            <span>現場要請: <strong class="{{ $overview->pendingSectionRequestsCount > 0 ? 'text-amber-600 font-bold' : 'text-slate-500' }}">{{ $overview->pendingSectionRequestsCount }}件未対応</strong></span>
            <span>まつり進行: <strong class="text-emerald-700">{{ $overview->festivalPeriodsCount }}枠</strong></span>
        </div>
    </div>
</div>

