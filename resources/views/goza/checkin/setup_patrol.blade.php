<x-layouts.app :title="$timetable->name . ' 設営確認＆消火器持参配布'">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3.5 space-y-4">

        <!-- ページヘッダー -->
        <x-page-header
            :title="$timetable->name . ' 設営確認 ＆ 消火器持参配布（10:00〜11:00）'"
            icon="🧯"
            description="設営安全確認（ウエイト・三方幕・許可証掲示）および実行委員による対象ブースへの消火器持参配布・17:00回収を即時記録します。">
            <x-slot:breadcrumbs>
                <a href="{{ route('timetables.show', $timetable) }}" class="hover:text-indigo-600 transition flex items-center space-x-1 shrink-0">
                    <span>📅</span>
                    <span>{{ $timetable->name }}</span>
                </a>
                <span class="text-slate-300">/</span>
                <a href="{{ route('timetables.goza.checkin.index', $timetable) }}" class="hover:text-indigo-600 transition flex items-center space-x-1 shrink-0">
                    <span>📋</span>
                    <span>当日受付</span>
                </a>
                <span class="text-slate-300">/</span>
                <span class="text-slate-700 font-bold truncate">🧯 設営巡回・消火器持参</span>
            </x-slot:breadcrumbs>
        </x-page-header>

        <x-timetable-context-bar :timetable="$timetable" active="goza-setup-patrol" />

        <x-ui.validation-errors title="入力内容をご確認ください" />

        <!-- KPI サマリー -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <div class="text-[11px] font-bold text-slate-500">設営確認完了</div>
                <div class="mt-1 font-mono">
                    <span data-patrol-kpi="patrol_completed" class="text-2xl font-bold text-emerald-700">{{ $summary['patrol_completed'] }}</span>
                    <span class="text-xs text-slate-500">/ <span data-patrol-kpi="patrol_total">{{ $summary['patrol_total'] }}</span> ブース</span>
                </div>
            </div>
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <div class="text-[11px] font-bold text-slate-500">消火器 ブース持参配布済</div>
                <div class="mt-1 font-mono">
                    <span data-patrol-kpi="extinguisher_distributed" class="text-2xl font-bold text-amber-700">{{ $summary['extinguisher_distributed'] }}</span>
                    <span class="text-xs text-slate-500">/ <span data-patrol-kpi="extinguisher_total">{{ $summary['extinguisher_total'] }}</span> 本</span>
                </div>
            </div>
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <div class="text-[11px] font-bold text-slate-500">消火器 17:00〜回収完了</div>
                <div class="mt-1 font-mono">
                    <span data-patrol-kpi="extinguisher_collected" class="text-2xl font-bold text-indigo-700">{{ $summary['extinguisher_collected'] }}</span>
                    <span class="text-xs text-slate-500">/ {{ $summary['extinguisher_total'] }} 本</span>
                </div>
            </div>
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <div class="text-[11px] font-bold text-slate-500">欠席による持参不要分</div>
                <div class="mt-1 font-mono">
                    <span data-patrol-kpi="extinguisher_absent_skip" class="text-2xl font-bold text-slate-700">{{ $summary['extinguisher_absent_skip'] }}</span>
                    <span class="text-xs text-slate-500">本</span>
                </div>
            </div>
        </div>

        <!-- 巡回ライブ検索＆状態フィルタ -->
        <div class="bg-slate-50 border border-slate-200 rounded-xl p-3 shadow-2xs space-y-2 text-xs">
            <div class="flex flex-wrap items-center gap-2">
                <div class="flex-1 min-w-[220px]">
                    <input type="text" id="patrolSearchInput" placeholder="消火器番号・コマ番号・店舗名で即時絞り込み..."
                        class="w-full bg-white border border-slate-300 rounded-lg py-1.5 px-3 text-slate-800 focus:ring-1 focus:ring-indigo-500">
                </div>
                <button type="button" id="patrolClearFilterBtn" class="hidden px-2.5 py-1.5 bg-white border border-slate-300 text-slate-600 rounded-lg hover:bg-slate-100 font-medium cursor-pointer">
                    クリア
                </button>
            </div>
            <div class="flex flex-wrap items-center gap-1.5">
                <button type="button" data-patrol-filter="all" class="px-3 py-1.5 rounded-lg text-xs font-bold bg-indigo-600 text-white border border-indigo-600 transition cursor-pointer">すべて</button>
                <button type="button" data-patrol-filter="patrol_incomplete" class="px-3 py-1.5 rounded-lg text-xs font-bold bg-white text-slate-700 border border-slate-300 hover:bg-slate-100 transition cursor-pointer">設営未完了</button>
                <button type="button" data-patrol-filter="ext_undistributed" class="px-3 py-1.5 rounded-lg text-xs font-bold bg-white text-slate-700 border border-slate-300 hover:bg-slate-100 transition cursor-pointer">消火器未配布</button>
                <button type="button" data-patrol-filter="ext_uncollected" class="px-3 py-1.5 rounded-lg text-xs font-bold bg-white text-slate-700 border border-slate-300 hover:bg-slate-100 transition cursor-pointer">消火器未回収</button>
                <button type="button" data-patrol-filter="absent_related" class="px-3 py-1.5 rounded-lg text-xs font-bold bg-white text-slate-700 border border-slate-300 hover:bg-slate-100 transition cursor-pointer">欠席・片方欠席</button>
            </div>
        </div>

        <!-- セクション1: 消火器ブース持参配布・回収（単一レスポンシブDOM） -->
        <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-200 bg-slate-50 flex flex-col sm:flex-row sm:items-center justify-between gap-1 text-xs">
                <span class="font-bold text-slate-800 flex items-center space-x-1.5">
                    <span>🧯</span>
                    <span>消火器 実行委員ブース持参配布（10:00〜11:00）／ 回収リスト（17:00〜）</span>
                </span>
                <span class="text-[11px] text-slate-500">当日欠席ブースは「欠席のため持参不要」と自動判定されます</span>
            </div>

            <div id="patrolExtinguisherList" class="divide-y divide-slate-100">
                @forelse($extinguisherTasks as $task)
                @php
                /** @var App\Models\GozaExtinguisherAllocation $alloc */
                $alloc = $task['allocation'];
                $extSearch = trim(implode(' ', [
                $alloc->extinguisher_code,
                collect($task['booth_states'])->map(fn ($bs) => $bs['item']->code.' '.$bs['item']->presenter()->displayName())->implode(' '),
                ]));
                @endphp
                <article
                    data-extinguisher-row
                    data-extinguisher-id="{{ $alloc->id }}"
                    data-update-url="{{ route('timetables.goza.setup-patrol.extinguishers', [$timetable, $alloc]) }}"
                    data-search="{{ $extSearch }}"
                    data-distribution-status="{{ $alloc->distribution_status }}"
                    data-delivery-state="{{ $task['delivery_state'] }}"
                    class="p-3 md:px-4 md:py-2.5 md:grid md:grid-cols-12 md:gap-2 md:items-center space-y-2 md:space-y-0 text-xs transition {{ $task['delivery_state'] === 'absent_skip' ? 'bg-slate-50/80 text-slate-500' : 'hover:bg-slate-50/60' }}">

                    <div class="md:col-span-2 font-mono font-bold">
                        <span class="px-2 py-0.5 rounded bg-red-50 text-red-800 border border-red-200">{{ $alloc->extinguisher_code }}</span>
                        <div class="text-[10px] text-slate-500 mt-0.5">{{ $alloc->allocation_type_enum->label() }}</div>
                    </div>

                    <div class="md:col-span-4 space-y-1">
                        @foreach($task['booth_states'] as $bs)
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="font-mono font-bold px-1.5 py-0.2 rounded bg-slate-100 border border-slate-300 text-slate-800">{{ $bs['item']->code }}</span>
                            <span class="font-bold text-slate-800">{{ $bs['item']->presenter()->displayName() }}</span>
                            <span class="px-1.5 py-0.2 rounded text-[10px] font-bold border {{ $bs['attendance_enum']->badgeClasses() }}">
                                {{ $bs['attendance_enum']->label() }}
                            </span>
                        </div>
                        @endforeach
                        @if($alloc->notes)
                        <div class="text-[10px] text-slate-500">メモ: {{ $alloc->notes }}</div>
                        @endif
                    </div>

                    <div class="md:col-span-2">
                        @if($task['delivery_state'] === 'absent_skip')
                        <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-slate-100 text-slate-600 border border-slate-300">
                            ➖ {{ $task['delivery_label'] }}
                        </span>
                        @elseif($task['delivery_state'] === 'single_attending')
                        <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                            ⚠️ {{ $task['delivery_label'] }}
                        </span>
                        @else
                        <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-indigo-50 text-indigo-800 border border-indigo-200">
                            🔥 {{ $task['delivery_label'] }}
                        </span>
                        @endif
                    </div>

                    <div class="md:col-span-2">
                        <span data-role="ext-status-badge" class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold border {{ $alloc->distribution_status_enum->badgeClasses() }}">
                            {{ $alloc->distribution_status_enum->label() }}
                        </span>
                        <div data-role="ext-times" class="text-[10px] text-slate-500 font-mono mt-0.5">
                            @if($alloc->distributed_at)
                            配布 {{ $alloc->distributed_at->format('H:i') }}
                            @endif
                            @if($alloc->collected_at)
                            ／ 回収 {{ $alloc->collected_at->format('H:i') }}
                            @endif
                        </div>
                    </div>

                    <div class="md:col-span-2 flex flex-wrap md:justify-end gap-1">
                        @can('update', $alloc)
                        <button type="button" data-extinguisher-action="distribute"
                            class="px-2.5 py-1.5 md:py-1 bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 rounded-lg text-xs font-bold transition cursor-pointer">
                            🚚 持参配布済
                        </button>
                        <button type="button" data-extinguisher-action="collect"
                            class="px-2.5 py-1.5 md:py-1 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 rounded-lg text-xs font-bold transition cursor-pointer">
                            ✓ 17時回収済
                        </button>
                        <button type="button" data-extinguisher-action="reset" title="配布予定へ戻す"
                            class="px-2 py-1.5 md:py-1 bg-white hover:bg-slate-100 text-slate-600 border border-slate-300 rounded-lg text-[11px] font-medium transition cursor-pointer">
                            ↺
                        </button>
                        @endcan
                    </div>
                </article>
                @empty
                <div class="py-6 text-center text-xs text-slate-400">
                    この運行日の消火器配布計画が未生成です。消火器算定画面で自動算定してください。
                </div>
                @endforelse
            </div>
        </div>

        <!-- セクション2: 設営確認巡回チェックリスト（即時自動保存＋1タップ全項目OK） -->
        <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-200 bg-slate-50 flex flex-col sm:flex-row sm:items-center justify-between gap-1 text-xs">
                <span class="font-bold text-slate-800">🦺 設営安全・許可証掲示 巡回チェックリスト（コマ番号順）</span>
                <span class="text-[11px] text-slate-500">チェック変更と同時に即時自動保存されます</span>
            </div>

            <div id="patrolBoothList" class="divide-y divide-slate-100">
                @forelse($patrolBooths as $row)
                @php
                /** @var App\Models\GozaApplication $app */
                $app = $row['application'];
                $canUpdateCheck = auth()->user()?->can('update', App\Models\GozaDayCheckin::class) ?? false;
                $boothSearch = trim(implode(' ', [
                implode(' ', $row['codes']),
                $app->vendor?->name ?? '',
                $app->application_code,
                $row['area_name'],
                ]));
                @endphp
                <article
                    data-patrol-row
                    data-application-id="{{ $app->id }}"
                    data-check-url="{{ route('timetables.goza.setup-patrol.check', [$timetable, $app]) }}"
                    data-search="{{ $boothSearch }}"
                    data-needs-screen="{{ $row['needs_screen'] ? '1' : '0' }}"
                    data-completed="{{ $row['is_completed'] ? '1' : '0' }}"
                    data-absent="{{ $row['is_absent'] ? '1' : '0' }}"
                    class="p-3 flex flex-col md:flex-row md:items-center justify-between gap-2.5 text-xs transition {{ $row['is_absent'] ? 'bg-slate-50 text-slate-400' : 'hover:bg-slate-50/50' }}">

                    <div class="flex flex-wrap items-center gap-2 min-w-0">
                        <span class="font-mono font-bold px-2 py-0.5 rounded bg-slate-100 border border-slate-300 text-slate-800">
                            {{ implode(', ', $row['codes']) }}
                        </span>
                        <span class="font-bold text-slate-900">{{ $app->vendor?->name ?? $app->application_code }}</span>
                        <span class="text-[11px] text-slate-500">({{ $row['area_name'] }})</span>
                        <span class="px-1.5 py-0.2 rounded text-[10px] font-bold border {{ $row['attendance_enum']->badgeClasses() }}">
                            {{ $row['attendance_enum']->label() }}
                        </span>
                        <span data-setup-status class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold border {{ $row['is_completed'] ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-amber-50 text-amber-700 border-amber-200' }}">
                            {{ $row['is_completed'] ? ($row['checked_at'] ? '✓ '.$row['checked_at'].' 確認済' : '✓ 確認済') : '未完了' }}
                        </span>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                        <label class="inline-flex items-center space-x-1.5 font-bold text-slate-700 px-2 py-1 rounded-lg bg-slate-50 border border-slate-200 cursor-pointer">
                            <input type="checkbox" data-field="weight_checked" value="1" {{ $row['weight_checked'] ? 'checked' : '' }} {{ $canUpdateCheck ? '' : 'disabled' }} class="rounded border-slate-300 text-indigo-600">
                            <span>⚖️ ウエイト養生</span>
                        </label>
                        <label class="inline-flex items-center space-x-1.5 font-bold {{ $row['needs_screen'] ? 'text-red-700 bg-red-50/60 border-red-200' : 'text-slate-600 bg-slate-50 border-slate-200' }} px-2 py-1 rounded-lg border cursor-pointer">
                            <input type="checkbox" data-field="screen_checked" value="1" {{ $row['screen_checked'] ? 'checked' : '' }} {{ $canUpdateCheck ? '' : 'disabled' }} class="rounded border-slate-300 text-indigo-600">
                            <span>⛺ 三方幕{{ $row['needs_screen'] ? '(必須)' : '' }}</span>
                        </label>
                        <label class="inline-flex items-center space-x-1.5 font-bold text-slate-700 px-2 py-1 rounded-lg bg-slate-50 border border-slate-200 cursor-pointer">
                            <input type="checkbox" data-field="permit_displayed" value="1" {{ $row['permit_displayed'] ? 'checked' : '' }} {{ $canUpdateCheck ? '' : 'disabled' }} class="rounded border-slate-300 text-indigo-600">
                            <span>🪪 許可証掲示</span>
                        </label>

                        @if($canUpdateCheck)
                        <button type="button" data-action="setup-complete-all"
                            class="{{ $row['is_completed'] ? 'hidden' : '' }} px-2.5 py-1 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg font-bold transition cursor-pointer">
                            ✓ 全項目OK
                        </button>
                        @endif

                        <a href="{{ route('timetables.goza.incidents.index', [$timetable, 'goza_application_id' => $app->id]) }}"
                            title="この店舗のインシデントを記録"
                            class="inline-flex items-center px-2 py-1 bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 rounded-lg font-bold transition">
                            🚨
                        </a>
                    </div>
                </article>
                @empty
                <div class="py-8 text-center text-xs text-slate-400">
                    ござ市申込に紐づく確定ブース配置がありません。配置一覧でござ市申込をコマへ割り当ててください。
                </div>
                @endforelse
            </div>
        </div>
    </div>

    @vite(['resources/js/goza-setup-patrol.js'])
</x-layouts.app>