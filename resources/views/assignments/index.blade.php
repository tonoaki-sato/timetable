<x-layouts.app :title="$edition ? $edition->name . ' - 人員割り当て・応援派遣' : '人員割り当て・応援派遣'">
    <div id="assignments-workspace"
         class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 space-y-4"
         data-initial-tab="{{ $initialTab ?? 'sections' }}">

        @if(!$edition)
            <x-page-header
                title="人員割り当て・応援派遣"
                icon="👥"
                description="計画配置・当日配置・タスクグループ年次担当・空き時間確認・応援派遣を統合管理します。" />
            <x-ui.empty-state
                icon="🗓️"
                title="開催回次がまだ登録されていません"
                description="まず「開催回次管理」から対象の開催回次を登録してください。" />
        @else
        {{-- ヘッダー --}}
        <x-page-header
            :title="$edition->name . ' 人員割り当て・応援派遣'"
            icon="👥"
            description="計画/当日の班所属、タスクグループ年次担当、空き時間確認、応援派遣を統合管理します。">
            <x-slot:breadcrumbs>
                <a href="{{ route('edition-sections.index', ['festival_edition_id' => $edition->id]) }}" class="hover:text-indigo-600 transition flex items-center space-x-1 shrink-0">
                    <span>🏷️</span>
                    <span>担当班体制</span>
                </a>
                <span class="text-slate-300">/</span>
                <span class="text-slate-700 font-bold truncate">👥 人員割り当て・応援派遣</span>
            </x-slot:breadcrumbs>

            <x-slot:actions>
                <x-ui.button variant="header-action" :href="route('edition-sections.index', ['festival_edition_id' => $edition->id])" title="開催回次別 担当班体制へ">
                    <span>🏷️</span>
                    <span>担当班体制</span>
                </x-ui.button>
                <x-ui.button variant="header-action" :href="route('assignments.print', ['festival_edition_id' => $edition->id, 'date' => $targetDateStr])" title="班別人員配置・応援一覧PDFをダウンロード">
                    <span>📄</span>
                    <span>配置表PDF</span>
                </x-ui.button>
                <x-ui.button variant="header-action" :href="route('assignments.roll-call-pdf', ['festival_edition_id' => $edition->id, 'date' => $targetDateStr])" title="全担当班の現場点呼表PDF（1班1ページ）を一括ダウンロード">
                    <span>📋</span>
                    <span>全班点呼表PDF</span>
                </x-ui.button>
            </x-slot:actions>
        </x-page-header>

        {{-- フラッシュメッセージ / バリデーションエラー --}}
        @if(session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-medium text-emerald-800">
                {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-medium text-rose-800">
                {{ session('error') }}
            </div>
        @endif
        @if($errors->any())
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-800">
                <p class="font-bold mb-1">入力内容を確認してください</p>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- サマリーバー & 対象日切替 --}}
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs shadow-2xs">
            <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
                <div class="flex items-center gap-1.5">
                    <span class="text-slate-400">班配置人数</span>
                    <span class="font-bold text-slate-900 font-mono">{{ $totalAssignedUniqueStaffCount }}名</span>
                </div>
                <span class="text-slate-300">|</span>
                <div class="flex items-center gap-1.5">
                    <span class="text-slate-400">未配置</span>
                    <span class="font-bold font-mono {{ $unassignedStaffCount > 0 ? 'text-amber-700' : 'text-slate-700' }}">{{ $unassignedStaffCount }}名</span>
                </div>
                <span class="text-slate-300">|</span>
                <div class="flex items-center gap-1.5">
                    <span class="text-slate-400">TG担当</span>
                    <span class="font-bold text-indigo-700 font-mono">{{ $taskGroupAssignedUniqueStaffCount }}名</span>
                </div>
                <span class="text-slate-300">|</span>
                <div class="flex items-center gap-1.5">
                    <span class="text-slate-400">本部待機</span>
                    <span class="font-bold text-emerald-700 font-mono">{{ $hqStandbyCount }}名</span>
                </div>
                <div class="flex items-center gap-1.5">
                    <span class="text-slate-400">空き応援可</span>
                    <span class="font-bold text-sky-700 font-mono">{{ $availableOtherSectionCount }}名</span>
                </div>
                <div class="flex items-center gap-1.5">
                    <span class="text-slate-400">派遣中</span>
                    <span class="font-bold font-mono {{ $activeDispatchCount > 0 ? 'text-orange-700' : 'text-slate-700' }}">{{ $activeDispatchCount }}名</span>
                </div>
                @if(($availabilityReport['conflictCount'] ?? 0) > 0)
                    <div class="flex items-center gap-1 rounded-full border border-amber-300 bg-amber-50 px-2 py-0.5 text-amber-800 font-bold">
                        <span>⚠️ 兼務重複 {{ $availabilityReport['conflictCount'] }}件</span>
                    </div>
                @endif
                @if($pendingStaffingRequestsCount > 0)
                    <div class="flex items-center gap-1 rounded-full border border-rose-200 bg-rose-50 px-2 py-0.5 text-rose-700 font-bold">
                        <span>🚨 増員要請 {{ $pendingStaffingRequestsCount }}件</span>
                    </div>
                @endif
            </div>

            @if($editionTimetables->isNotEmpty())
                <form method="GET" action="{{ route('assignments.index') }}" class="flex items-center gap-2">
                    <input type="hidden" name="festival_edition_id" value="{{ $edition->id }}">
                    <input type="hidden" name="tab" id="assignments-date-tab-input" value="{{ $initialTab ?? 'sections' }}">
                    <label for="assignments-date-select" class="text-[11px] font-bold text-slate-500 whitespace-nowrap">対象日:</label>
                    <select id="assignments-date-select" name="date"
                            class="js-auto-submit-select rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs font-bold text-slate-800">
                        @foreach($editionTimetables as $tt)
                            @if($tt->target_date)
                                <option value="{{ $tt->target_date->toDateString() }}" @selected($tt->target_date->toDateString() === $targetDateStr)>
                                    {{ $tt->target_date->format('n/j') }} {{ $tt->name }}
                                </option>
                            @endif
                        @endforeach
                    </select>
                </form>
            @endif
        </div>

        {{-- タブバー（4タブ） --}}
        <div class="flex flex-wrap items-center gap-1 border-b border-slate-200">
            <button type="button"
                    data-tab-target="task_groups"
                    class="js-workspace-tab px-3.5 py-2.5 text-xs font-bold border-b-2 transition cursor-pointer flex items-center gap-1.5">
                <span>📋 タスクグループ担当（計画）</span>
                <span class="rounded-full bg-indigo-50 px-1.5 py-0.5 text-[10px] font-mono text-indigo-700">{{ $taskGroupAssignedUniqueStaffCount }}名</span>
            </button>
            <button type="button"
                    data-tab-target="sections"
                    class="js-workspace-tab px-3.5 py-2.5 text-xs font-bold border-b-2 transition cursor-pointer flex items-center gap-1.5">
                <span>👥 班所属配置（計画・当日）</span>
                @if($unassignedStaffCount > 0)
                    <span class="rounded-full bg-amber-100 px-1.5 py-0.5 text-[10px] font-mono text-amber-800">未配置{{ $unassignedStaffCount }}</span>
                @endif
            </button>
            <button type="button"
                    data-tab-target="availability"
                    class="js-workspace-tab px-3.5 py-2.5 text-xs font-bold border-b-2 transition cursor-pointer flex items-center gap-1.5">
                <span>⏱️ 空き時間タイムライン</span>
                @if(($availabilityReport['conflictCount'] ?? 0) > 0)
                    <span class="rounded-full bg-amber-100 px-1.5 py-0.5 text-[10px] font-mono text-amber-800">重複{{ $availabilityReport['conflictCount'] }}</span>
                @endif
            </button>
            <button type="button"
                    data-tab-target="dispatch"
                    class="js-workspace-tab px-3.5 py-2.5 text-xs font-bold border-b-2 transition cursor-pointer flex items-center gap-1.5">
                <span>🚐 当日応援派遣（{{ $targetDate->format('n/j') }}）</span>
                <span class="rounded-full bg-emerald-50 px-1.5 py-0.5 text-[10px] font-mono text-emerald-700">
                    待機{{ $hqStandbyCount }}+空{{ $availableOtherSectionCount }}
                </span>
            </button>
        </div>

        {{-- TAB 1: タスクグループ担当（計画・年次別・疎結合） --}}
        @include('assignments.partials.tab-task-groups')

        {{-- TAB 2: 班所属配置（計画・当日・流動性） --}}
        @include('assignments.partials.tab-sections')

        {{-- TAB 3: 空き時間タイムライン --}}
        @include('assignments.partials.tab-availability')

        {{-- TAB 4: 当日応援派遣 --}}
        @include('assignments.partials.tab-dispatch')
        @endif
    </div>

    @vite(['resources/js/timetable-assignments.js'])
</x-layouts.app>
