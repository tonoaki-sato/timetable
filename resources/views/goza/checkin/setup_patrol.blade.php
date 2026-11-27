<x-layouts.app :title="$timetable->name . ' 設営確認＆消火器持参配布'">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3.5 space-y-4">

        <!-- ページヘッダー -->
        <x-page-header
            :title="$timetable->name . ' 設営確認 ＆ 消火器持参配布（10:00〜11:00）'"
            icon="🧯"
            description="設営安全確認（ウエイト・三方幕・許可証掲示）および実行委員による対象ブースへの消火器持参配布・17:00回収を記録します。">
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

            <x-slot:actions>
                <x-ui.button variant="header-action" :href="route('timetables.goza.checkin.index', $timetable)">
                    <span>📋</span>
                    <span>本陣受付へ</span>
                </x-ui.button>
                <x-ui.button variant="header-action" :href="route('timetables.goza.extinguishers.index', $timetable)">
                    <span>🧮</span>
                    <span>消火器算定表へ</span>
                </x-ui.button>
            </x-slot:actions>
        </x-page-header>

        <x-timetable-context-bar :timetable="$timetable" active="goza-setup-patrol" />

        <x-ui.validation-errors title="入力内容をご確認ください" />

        <!-- KPI サマリー -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <div class="text-[11px] font-bold text-slate-500">設営確認完了</div>
                <div class="mt-1 font-mono">
                    <span class="text-2xl font-bold text-emerald-700">{{ $summary['patrol_completed'] }}</span>
                    <span class="text-xs text-slate-500">/ {{ $summary['patrol_total'] }} ブース</span>
                </div>
            </div>
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <div class="text-[11px] font-bold text-slate-500">消火器 ブース持参配布済</div>
                <div class="mt-1 font-mono">
                    <span class="text-2xl font-bold text-amber-700">{{ $summary['extinguisher_distributed'] }}</span>
                    <span class="text-xs text-slate-500">/ {{ $summary['extinguisher_total'] }} 本</span>
                </div>
            </div>
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <div class="text-[11px] font-bold text-slate-500">消火器 17:00〜回収完了</div>
                <div class="mt-1 font-mono">
                    <span class="text-2xl font-bold text-indigo-700">{{ $summary['extinguisher_collected'] }}</span>
                    <span class="text-xs text-slate-500">/ {{ $summary['extinguisher_total'] }} 本</span>
                </div>
            </div>
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <div class="text-[11px] font-bold text-slate-500">欠席による持参不要分</div>
                <div class="mt-1 font-mono">
                    <span class="text-2xl font-bold text-slate-700">{{ $summary['extinguisher_absent_skip'] }}</span>
                    <span class="text-xs text-slate-500">本</span>
                </div>
            </div>
        </div>

        <!-- セクション1: 消火器ブース持参配布・回収（10:00〜11:00／17:00〜） -->
        <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-200 bg-slate-50 flex flex-col sm:flex-row sm:items-center justify-between gap-1 text-xs">
                <span class="font-bold text-slate-800 flex items-center space-x-1.5">
                    <span>🧯</span>
                    <span>消火器 実行委員ブース持参配布（10:00〜11:00）／ 回収リスト（17:00〜）</span>
                </span>
                <span class="text-[11px] text-slate-500">当日欠席ブースは「欠席のため持参不要」と自動判定されます</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="bg-slate-50/80 border-b border-slate-200 text-slate-600 font-semibold">
                            <th class="py-2.5 px-3">消火器番号</th>
                            <th class="py-2.5 px-3">対象ブース・当日出欠</th>
                            <th class="py-2.5 px-3">現場持参判定</th>
                            <th class="py-2.5 px-3">配布・回収状況</th>
                            <th class="py-2.5 px-3 text-right">現場記録ボタン</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($extinguisherTasks as $task)
                            @php
                                /** @var App\Models\GozaExtinguisherAllocation $alloc */
                                $alloc = $task['allocation'];
                            @endphp
                            <tr class="hover:bg-slate-50/60 transition {{ $task['delivery_state'] === 'absent_skip' ? 'bg-slate-50/80 text-slate-500' : '' }}">
                                <td class="py-2.5 px-3 font-mono font-bold whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded bg-red-50 text-red-800 border border-red-200">{{ $alloc->extinguisher_code }}</span>
                                    <div class="text-[10px] text-slate-500 mt-0.5">{{ $alloc->allocation_type_enum->label() }}</div>
                                </td>

                                <td class="py-2.5 px-3 space-y-1">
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
                                </td>

                                <td class="py-2.5 px-3 whitespace-nowrap">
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
                                </td>

                                <td class="py-2.5 px-3 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded text-[11px] font-bold border {{ $alloc->distribution_status_enum->badgeClasses() }}">
                                        {{ $alloc->distribution_status_enum->label() }}
                                    </span>
                                    <div class="text-[10px] text-slate-500 font-mono mt-0.5">
                                        @if($alloc->distributed_at)
                                            配布 {{ $alloc->distributed_at->format('H:i') }}
                                        @endif
                                        @if($alloc->collected_at)
                                            ／ 回収 {{ $alloc->collected_at->format('H:i') }}
                                        @endif
                                    </div>
                                </td>

                                <td class="py-2.5 px-3 text-right whitespace-nowrap space-x-1">
                                    @can('update', $alloc)
                                        <form method="POST" action="{{ route('timetables.goza.setup-patrol.extinguishers', [$timetable, $alloc]) }}" class="inline">
                                            @csrf
                                            <input type="hidden" name="action" value="distribute">
                                            <button type="submit" class="px-2.5 py-1 bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 rounded-lg text-xs font-bold transition cursor-pointer">
                                                🚚 持参配布済
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('timetables.goza.setup-patrol.extinguishers', [$timetable, $alloc]) }}" class="inline">
                                            @csrf
                                            <input type="hidden" name="action" value="collect">
                                            <button type="submit" class="px-2.5 py-1 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 rounded-lg text-xs font-bold transition cursor-pointer">
                                                ✓ 17時回収済
                                            </button>
                                        </form>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-6 text-center text-slate-400">この運行日の消火器配布計画が未生成です。消火器算定画面で自動算定してください。</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- セクション2: 設営確認巡回チェックリスト -->
        <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-200 bg-slate-50 flex items-center justify-between text-xs">
                <span class="font-bold text-slate-800">🦺 設営安全・許可証掲示 巡回チェックリスト（コマ番号順）</span>
                <span class="text-[11px] text-slate-500">チェックを入れて「保存」を押してください</span>
            </div>

            <div class="divide-y divide-slate-100">
                @forelse($patrolBooths as $row)
                    @php
                        /** @var App\Models\GozaApplication $app */
                        $app = $row['application'];
                    @endphp
                    <form method="POST" action="{{ route('timetables.goza.setup-patrol.check', [$timetable, $app]) }}"
                        class="p-3 flex flex-col md:flex-row md:items-center justify-between gap-2.5 text-xs {{ $row['is_absent'] ? 'bg-slate-50 text-slate-400' : 'hover:bg-slate-50/50' }}">
                        @csrf
                        <div class="flex flex-wrap items-center gap-2 min-w-0">
                            <span class="font-mono font-bold px-2 py-0.5 rounded bg-slate-100 border border-slate-300 text-slate-800">
                                {{ implode(', ', $row['codes']) }}
                            </span>
                            <span class="font-bold text-slate-900">{{ $app->vendor?->name ?? $app->application_code }}</span>
                            <span class="text-[11px] text-slate-500">({{ $row['area_name'] }})</span>
                            <span class="px-1.5 py-0.2 rounded text-[10px] font-bold border {{ $row['attendance_enum']->badgeClasses() }}">
                                {{ $row['attendance_enum']->label() }}
                            </span>
                        </div>

                        <div class="flex flex-wrap items-center gap-3 shrink-0">
                            <label class="flex items-center space-x-1.5 font-bold text-slate-700 cursor-pointer">
                                <input type="checkbox" name="weight_checked" value="1" {{ $row['weight_checked'] ? 'checked' : '' }} class="rounded border-slate-300 text-indigo-600">
                                <span>⚖️ ウエイト養生</span>
                            </label>
                            <label class="flex items-center space-x-1.5 font-bold {{ $row['needs_screen'] ? 'text-red-700' : 'text-slate-600' }} cursor-pointer">
                                <input type="checkbox" name="screen_checked" value="1" {{ $row['screen_checked'] ? 'checked' : '' }} class="rounded border-slate-300 text-indigo-600">
                                <span>⛺ 三方幕{{ $row['needs_screen'] ? '(必須)' : '' }}</span>
                            </label>
                            <label class="flex items-center space-x-1.5 font-bold text-slate-700 cursor-pointer">
                                <input type="checkbox" name="permit_displayed" value="1" {{ $row['permit_displayed'] ? 'checked' : '' }} class="rounded border-slate-300 text-indigo-600">
                                <span>🪪 許可証掲示</span>
                            </label>
                            @can('update', App\Models\GozaDayCheckin::class)
                                <button type="submit" class="px-3 py-1 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg font-bold transition cursor-pointer">
                                    保存
                                </button>
                            @endcan
                        </div>
                    </form>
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
