<div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs p-3 space-y-2.5">
    <div class="flex items-center justify-between pb-2 border-b border-slate-100">
        <h3 class="font-bold text-xs text-slate-900 flex items-center space-x-1.5">
            <span>🎪</span>
            <span>ござ市 募集・審査・精算状況</span>
        </h3>
        @if($edition)
            <span class="text-[10px] font-mono px-1.5 py-0.2 rounded bg-orange-50 text-orange-800 border border-orange-200 font-bold">
                {{ $edition->year }}年
            </span>
        @endif
    </div>

    @if($edition)
        <div class="grid grid-cols-2 gap-2 text-xs">
            <div class="p-2 bg-slate-50 rounded-lg border border-slate-200/70">
                <div class="text-[10px] text-slate-500 font-bold">📝 出店確定 ／ 申込</div>
                <div class="text-sm font-bold font-mono text-indigo-700 mt-0.5">
                    {{ $approvedApplications }}<span class="text-[10px] text-slate-500 font-normal"> / {{ $totalApplications }}件</span>
                </div>
                <div class="text-[10px] mt-0.5 {{ $pendingReviewApplications > 0 ? 'text-amber-700 font-bold' : 'text-slate-500' }}">
                    審査待ち: {{ $pendingReviewApplications }}件
                </div>
            </div>

            <div class="p-2 bg-slate-50 rounded-lg border border-slate-200/70">
                <div class="text-[10px] text-slate-500 font-bold">🔔 未確認 ／ 当落未通知</div>
                <div class="text-sm font-bold font-mono mt-0.5 {{ $unconfirmedApplications > 0 ? 'text-orange-700' : 'text-slate-800' }}">
                    {{ $unconfirmedApplications }}<span class="text-[10px] text-slate-500 font-normal ml-0.5">件</span>
                </div>
                <div class="text-[10px] mt-0.5 {{ $pendingNotificationApplications > 0 ? 'text-amber-700 font-bold' : 'text-slate-500' }}">
                    未通知: {{ $pendingNotificationApplications }}件
                </div>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-1.5 text-[11px] pt-1">
            <a href="{{ route('goza.applications.index', ['festival_edition_id' => $edition->id]) }}"
                class="p-1.5 bg-slate-50 hover:bg-indigo-50 border border-slate-200 hover:border-indigo-200 rounded-lg font-bold text-slate-700 hover:text-indigo-700 transition text-center">
                📝 申込・審査台帳
            </a>
            <a href="{{ route('goza.settlement.index', ['festival_edition_id' => $edition->id]) }}"
                class="p-1.5 bg-slate-50 hover:bg-indigo-50 border border-slate-200 hover:border-indigo-200 rounded-lg font-bold text-slate-700 hover:text-indigo-700 transition text-center">
                📊 事後精算・評価確定
            </a>
        </div>
    @else
        <div class="p-2.5 bg-slate-50 rounded-lg border border-slate-200 text-[11px] text-slate-500">
            開催回次が未登録です。<a href="{{ route('festival-editions.index') }}" class="text-indigo-600 underline font-bold">開催回次管理</a>から登録してください。
        </div>
    @endif
</div>
