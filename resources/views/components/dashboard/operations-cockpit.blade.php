@props([
    'operations',
    'workspaceContext' => null,
])

@php
    $tt = $operations->timetable;
    $edition = $workspaceContext?->edition;
    $editionTimetables = $workspaceContext?->editionTimetables ?? collect();
    $goza = $operations->gozaReceptionSummary;
    $approvedGoza = (int) ($goza['approved_count'] ?? 0);
    $checkedInGoza = (int) ($goza['checked_in_count'] ?? 0);
    $unpaidGoza = (int) ($goza['unpaid_all_count'] ?? 0);
    $totalCashGoza = (int) ($goza['total_cash_today_amount'] ?? 0);
@endphp

<div id="dashboard-realtime-root"
    data-realtime-url="{{ route('dashboard.realtime') }}"
    class="space-y-3">

    @if($editionTimetables->isNotEmpty())
        <!-- 当日モード 運行日切替バー（選択中回次内の運行日） -->
        <div id="ops-timetable-day-switcher"
            class="bg-white rounded-xl border border-emerald-200/90 shadow-2xs px-3.5 py-2 flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2 text-xs">
                <span class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-800 border border-emerald-200 font-bold">
                    🗓️ {{ $edition?->name ?? '対象運行日' }}
                </span>
                <span class="text-slate-500 font-bold text-[11px]">表示中の運行日:</span>
            </div>

            <div class="flex flex-wrap items-center gap-1.5">
                @foreach($editionTimetables as $day)
                    @php $isCurrentDay = $tt?->id === $day->id; @endphp
                    <form action="{{ route('workspace-context.update') }}" method="POST" class="inline">
                        @csrf
                        <input type="hidden" name="changed_field" value="timetable">
                        <input type="hidden" name="timetable_id" value="{{ $day->id }}">
                        <input type="hidden" name="current_url" value="{{ route('dashboard') }}">
                        <button type="submit"
                            @if($isCurrentDay) aria-current="true" @endif
                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-bold border transition cursor-pointer whitespace-nowrap {{ $isCurrentDay ? 'bg-emerald-600 text-white border-emerald-600 shadow-2xs' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-emerald-50 hover:text-emerald-800 hover:border-emerald-300' }}">
                            <span>{{ $day->isCompleted() ? '📦' : ($day->is_active ? '🟢' : '⏱️') }}</span>
                            <span>{{ $day->target_date ? $day->target_date->format('m/d') . ' ' : '' }}{{ $day->name }}</span>
                        </button>
                    </form>
                @endforeach
            </div>
        </div>
    @endif

    @if(! $tt)
        <div class="bg-white rounded-xl border border-slate-200 p-8 text-center space-y-3 shadow-2xs">
            <div class="text-3xl">⏱️</div>
            <h2 class="text-sm font-bold text-slate-900">当日モードの対象運行日が登録されていません</h2>
            <p class="text-xs text-slate-500">
                選択中の開催回次（{{ $edition?->name ?? '未設定' }}）に運行日程が登録されていません。運行日程管理から開催日を登録してください。
            </p>
            <a href="{{ route('timetables.index') }}" class="inline-flex items-center px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold transition">
                運行日程管理へ →
            </a>
        </div>
    @else
        @include('components.dashboard.partials.ops-kpi-strip')

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-3 items-start">
            @include('components.dashboard.partials.ops-timeline-column')
            @include('components.dashboard.partials.ops-requests-and-actions')
        </div>
    @endif
</div>
