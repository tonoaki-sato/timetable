<div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-3">
    <!-- 班別配置・本部応援状況 -->
    <a href="{{ route('assignments.index', array_filter(['festival_edition_id' => $tt->festival_edition_id, 'date' => $tt->target_date?->toDateString()])) }}" class="bg-white rounded-xl border border-slate-200/90 shadow-2xs p-3 hover:border-emerald-400 transition flex flex-col justify-between">
        <div class="flex items-center justify-between text-[11px] font-bold text-slate-500">
            <span>👥 班別配置・本部応援</span>
            <span class="font-mono text-indigo-700 bg-indigo-50 border border-indigo-200 px-1.5 py-0.2 rounded text-[10px]">
                配置 <span id="ops-staff-assigned-count">{{ $operations->assignedStaffCount }}</span>名
            </span>
        </div>
        <div class="mt-1 flex items-baseline justify-between">
            <div class="text-lg font-black text-slate-900 font-mono">
                <span class="text-xs font-normal text-slate-500">待機 </span><span id="ops-hq-standby-count">{{ $operations->hqStandbyCount }}</span><span class="text-xs font-normal text-slate-500">名</span>
            </div>
            <span class="text-[10px] font-bold text-emerald-700">班別配置 →</span>
        </div>
        <div class="mt-1 text-[10px] text-slate-500 truncate">
            本部応援派遣中: <strong id="ops-active-dispatches-count" class="text-amber-700 font-mono">{{ $operations->activeDispatchesCount }}</strong>名
        </div>
    </a>

    <!-- 本日の予定タスク ＆ 本部応援状況 -->
    <a href="{{ route('timetable.index', ['timetable_id' => $tt->id]) }}" class="bg-white rounded-xl border border-slate-200/90 shadow-2xs p-3 hover:border-indigo-400 transition flex flex-col justify-between">
        <div class="flex items-center justify-between text-[11px] font-bold text-slate-500">
            <span>⚡ NOW / 運行タスク</span>
            <span class="font-mono text-indigo-700 bg-indigo-50 border border-indigo-200 px-1.5 py-0.2 rounded text-[10px]">
                進行中 <span id="ops-now-tasks-count">{{ $operations->nowTasks->count() }}</span>件
            </span>
        </div>
        <div class="mt-1 flex items-baseline justify-between">
            <div class="text-lg font-black text-slate-900 font-mono">
                {{ $operations->totalTasks }}
                <span class="text-xs font-normal text-slate-500">件予定</span>
            </div>
            <span class="text-[10px] font-bold text-indigo-700">進行表 →</span>
        </div>
        <div class="mt-1 text-[10px] text-slate-500 truncate">
            本部応援派遣中: <strong class="text-amber-700 font-mono">{{ $operations->activeDispatchesCount }}名</strong>
        </div>
    </a>

    <!-- 未対応の班長現場要請 -->
    <div class="bg-white rounded-xl border {{ $operations->pendingSectionRequestsCount > 0 ? 'border-red-300 bg-red-50/20' : 'border-slate-200/90' }} shadow-2xs p-3 flex flex-col justify-between">
        <div class="flex items-center justify-between text-[11px] font-bold text-slate-500">
            <span>🔔 未対応 現場要請</span>
            <span class="font-mono px-1.5 py-0.2 rounded text-[10px] border {{ $operations->pendingSectionRequestsCount > 0 ? 'bg-red-100 text-red-800 border-red-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200' }}">
                {{ $operations->pendingSectionRequestsCount > 0 ? '要対応' : '対応完了' }}
            </span>
        </div>
        <div class="mt-1 flex items-baseline justify-between">
            <div class="text-lg font-black font-mono {{ $operations->pendingSectionRequestsCount > 0 ? 'text-red-700' : 'text-slate-900' }}">
                <span id="ops-pending-requests-count" data-section-request-count="timetable">{{ $operations->pendingSectionRequestsCount }}</span>
                <span class="text-xs font-normal text-slate-500">件</span>
            </div>
            <a href="{{ route('timetables.show', $tt) }}" class="text-[10px] font-bold text-indigo-700 hover:underline">運行詳細 →</a>
        </div>
        <div class="mt-1 text-[10px] text-slate-500 truncate">班長からの応援・機材要請</div>
    </div>

    <!-- ござ市 当日受付・集金・インシデント -->
    <a href="{{ route('goza.checkin.index', array_filter(['festival_edition_id' => $tt->festival_edition_id])) }}" class="bg-white rounded-xl border border-slate-200/90 shadow-2xs p-3 hover:border-orange-400 transition flex flex-col justify-between">
        <div class="flex items-center justify-between text-[11px] font-bold text-slate-500">
            <span>🧾 ござ市 当日受付</span>
            <span class="font-mono px-1.5 py-0.2 rounded text-[10px] border {{ $unpaidGoza > 0 ? 'bg-amber-50 text-amber-800 border-amber-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200' }}">
                未集金 <span id="ops-goza-unpaid-count">{{ $unpaidGoza }}</span>件
            </span>
        </div>
        <div class="mt-1 flex items-baseline justify-between">
            <div class="text-lg font-black text-slate-900 font-mono">
                <span id="ops-goza-checkedin-count">{{ $checkedInGoza }}</span>
                <span class="text-xs font-normal text-slate-500">/ {{ $approvedGoza }}店</span>
            </div>
            <span class="text-[10px] font-bold text-orange-700">受付画面 →</span>
        </div>
        <div class="mt-1 text-[10px] text-slate-500">
            本日現金: <span class="font-mono font-bold text-emerald-700">¥{{ number_format($totalCashGoza) }}</span> ／ 事案: <span id="ops-goza-incidents-count">{{ $operations->recentGozaIncidents->count() }}</span>件
        </div>
    </a>
</div>
