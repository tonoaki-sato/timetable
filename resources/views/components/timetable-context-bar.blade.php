@if($timetable)
@php
    $tabs = $subTabs();
    $alertSummary = isset($placementAlertSummary) ? $placementAlertSummary() : null;
    $alertTotal = (int) ($alertSummary['total'] ?? 0);
@endphp
<div class="space-y-2 print:hidden">
    @if($tabs !== [])
        <!-- フラット水平サブタブバー -->
        <nav aria-label="同グループ内サブナビゲーション"
            class="bg-white border border-slate-200 rounded-xl px-2.5 py-1.5 shadow-2xs flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-1">
                <a href="{{ route('timetables.show', $timetable) }}"
                    class="px-2.5 py-1 rounded-lg text-xs font-bold whitespace-nowrap transition flex items-center space-x-1 text-slate-600 hover:text-indigo-700 hover:bg-slate-100">
                    <span>🎛️</span>
                    <span>運行詳細</span>
                </a>
                <span class="text-slate-300 text-xs px-0.5">|</span>
                @foreach($tabs as $tab)
                    <a href="{{ $tab['url'] }}"
                        @if($active === $tab['key']) aria-current="page" @endif
                        class="px-2.5 py-1 rounded-lg text-xs font-bold whitespace-nowrap transition flex items-center space-x-1 {{ $active === $tab['key'] ? 'bg-indigo-600 text-white shadow-2xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
                        <span>{{ $tab['icon'] }}</span>
                        <span>{{ $tab['label'] }}</span>
                        @if($tab['key'] === 'goza-extinguishers' && $alertSummary !== null)
                            <span data-placement-alert-count
                                class="ml-0.5 px-1.5 py-0.2 rounded-full text-[10px] font-bold font-mono {{ $active === $tab['key'] ? 'bg-white/25 text-white' : 'bg-red-100 text-red-700' }} {{ $alertTotal > 0 ? '' : 'hidden' }}">{{ $alertTotal }}</span>
                        @endif
                    </a>
                @endforeach
            </div>

            <div class="flex items-center gap-2 shrink-0">
                @if($alertSummary !== null)
                    <a href="{{ route('timetables.goza.extinguishers.index', $timetable) }}"
                        data-placement-alert-badge
                        data-total="{{ $alertTotal }}"
                        data-avoid-count="{{ $alertSummary['avoid_count'] }}"
                        data-screen-warning-count="{{ $alertSummary['screen_warning_count'] }}"
                        data-prefer-unmet-count="{{ $alertSummary['prefer_unmet_count'] }}"
                        title="相性NG・三方幕不足・優先隣接未達の配置制約件数"
                        class="px-2.5 py-1 rounded-lg text-[11px] font-bold whitespace-nowrap transition inline-flex items-center space-x-1 border {{ $alertTotal > 0 ? 'bg-red-50 text-red-700 border-red-200 hover:bg-red-100' : 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100' }}">
                        @if($alertTotal > 0)
                            <span>⚠️ 制約 {{ $alertTotal }}件</span>
                        @else
                            <span>✓ 制約OK</span>
                        @endif
                    </a>
                @endif
                <div class="hidden sm:flex items-center space-x-1.5 text-[11px] text-slate-500 font-mono shrink-0">
                    <span>📅</span>
                    <span>{{ $timetable->target_date?->format('m/d') ?? '未定' }} {{ $timetable->name }}</span>
                </div>
            </div>
        </nav>
    @endif

    @if($timetable->isCompleted())
        <div class="bg-slate-100 border border-slate-300 rounded-xl px-3.5 py-2 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs text-slate-700 shadow-2xs">
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center space-x-1 px-2 py-0.5 rounded-md bg-slate-700 text-white font-bold text-[11px] shrink-0">
                    <span>📦</span>
                    <span>運行完了済みの記録（アーカイブ）を表示中</span>
                </span>
                @if($timetable->target_date)
                    <span class="font-mono font-bold text-slate-800">{{ $timetable->target_date->format('Y年m月d日') }}</span>
                @endif
                <span class="text-[11px] text-slate-600">過去の運行記録です。変更・操作を行う際は対象日程をご確認ください。</span>
            </div>
            <div class="flex items-center space-x-2 shrink-0">
                @if($active !== 'show')
                    <a href="{{ route('timetables.show', $timetable) }}"
                        class="px-2.5 py-1 bg-white hover:bg-indigo-50 text-indigo-700 border border-slate-300 hover:border-indigo-300 rounded-lg font-bold text-[11px] transition whitespace-nowrap">
                        運行情報ポータルへ →
                    </a>
                @endif
                <a href="{{ route('timetables.index', ['status' => 'completed']) }}"
                    class="px-2.5 py-1 bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 rounded-lg font-bold text-[11px] transition whitespace-nowrap">
                    運行情報一覧へ
                </a>
            </div>
        </div>
    @endif
</div>
@endif
