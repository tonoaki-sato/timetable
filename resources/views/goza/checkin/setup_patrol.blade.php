<x-layouts.app :title="$timetable->name . ' 設営確認巡回'">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3.5 space-y-4">

        <!-- ページヘッダー -->
        <x-page-header
            :title="$timetable->name . ' 設営確認巡回（10:00〜11:00）'"
            icon="🦺"
            description="設営安全確認（ウエイト・三方幕・許可証掲示）の巡回チェックを即時記録します。">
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
                <span class="text-slate-700 font-bold truncate">🦺 設営確認巡回</span>
            </x-slot:breadcrumbs>
        </x-page-header>

        <x-timetable-context-bar :timetable="$timetable" active="goza-setup-patrol" />

        <x-ui.validation-errors title="入力内容をご確認ください" />

        <!-- KPI サマリー -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <div class="text-[11px] font-bold text-slate-500">設営確認完了</div>
                <div class="mt-1 font-mono">
                    <span data-patrol-kpi="patrol_completed" class="text-2xl font-bold text-emerald-700">{{ $summary['patrol_completed'] }}</span>
                    <span class="text-xs text-slate-500">/ <span data-patrol-kpi="patrol_total">{{ $summary['patrol_total'] }}</span> ブース</span>
                </div>
            </div>
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <div class="text-[11px] font-bold text-slate-500">設営確認 未完了</div>
                <div class="mt-1 font-mono">
                    <span data-patrol-kpi="patrol_incomplete" class="text-2xl font-bold text-amber-700">{{ $summary['patrol_incomplete'] }}</span>
                    <span class="text-xs text-slate-500">ブース</span>
                </div>
            </div>
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <div class="text-[11px] font-bold text-slate-500">当日欠席・キャンセル</div>
                <div class="mt-1 font-mono">
                    <span data-patrol-kpi="patrol_absent" class="text-2xl font-bold text-slate-700">{{ $summary['patrol_absent'] }}</span>
                    <span class="text-xs text-slate-500">ブース</span>
                </div>
            </div>
        </div>

        <!-- 巡回ライブ検索＆状態フィルタ -->
        <div class="bg-slate-50 border border-slate-200 rounded-xl p-3 shadow-2xs space-y-2 text-xs">
            <div class="flex flex-wrap items-center gap-2">
                <div class="flex-1 min-w-[220px]">
                    <input type="text" id="patrolSearchInput" placeholder="コマ番号・店舗名・申込番号で即時絞り込み..."
                        class="w-full bg-white border border-slate-300 rounded-lg py-1.5 px-3 text-slate-800 focus:ring-1 focus:ring-indigo-500">
                </div>
                <button type="button" id="patrolClearFilterBtn" class="hidden px-2.5 py-1.5 bg-white border border-slate-300 text-slate-600 rounded-lg hover:bg-slate-100 font-medium cursor-pointer">
                    クリア
                </button>
            </div>
            <div class="flex flex-wrap items-center gap-1.5">
                <button type="button" data-patrol-filter="all" class="px-3 py-1.5 rounded-lg text-xs font-bold bg-indigo-600 text-white border border-indigo-600 transition cursor-pointer">すべて</button>
                <button type="button" data-patrol-filter="patrol_incomplete" class="px-3 py-1.5 rounded-lg text-xs font-bold bg-white text-slate-700 border border-slate-300 hover:bg-slate-100 transition cursor-pointer">設営未完了</button>
                <button type="button" data-patrol-filter="absent_related" class="px-3 py-1.5 rounded-lg text-xs font-bold bg-white text-slate-700 border border-slate-300 hover:bg-slate-100 transition cursor-pointer">欠席・キャンセル</button>
            </div>
        </div>

        <!-- 設営確認巡回チェックリスト（即時自動保存＋1タップ全項目OK） -->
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