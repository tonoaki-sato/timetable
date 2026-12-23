<x-layouts.app :title="$edition ? $edition->name . ' - 人員配置' : '人員配置'">
    <div id="assignments-workspace"
         class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3.5 space-y-3.5"
         data-initial-tab="{{ $initialTab ?? 'planning' }}"
         data-edition-id="{{ $edition?->id ?? '' }}"
         data-target-date="{{ $targetDateStr ?? '' }}"
         data-checkin-url="{{ $edition ? route('assignments.checkins.upsert') : '' }}"
         data-walk-in-url="{{ $edition ? route('assignments.walk-in.store') : '' }}"
         data-qr-url-template="{{ route('staff.qr', ['staff' => '__STAFF_ID__']) }}">

        @if(!$edition)
            <x-page-header
                title="人員配置"
                icon="👥"
                description="担当班編成・計画配置・当日受付（飛び込み登録）・空き時間確認・応援派遣を統合管理します。" />
            <x-ui.empty-state
                icon="🗓️"
                title="開催回次がまだ登録されていません"
                description="まず「開催回次管理」から対象の開催回次を登録してください。" />
        @else
            {{-- 1行ヘッダー（ui-list-and-nav-standards 準拠） --}}
            <x-page-header
                :title="$edition->name . ' 人員配置'"
                icon="👥"
                description="班編成・計画配置、当日受付・飛び込み登録、空き時間確認・応援派遣を1画面で統合管理します。">
                <x-slot:breadcrumbs>
                    <span class="text-slate-500">⏱️ 運行・人員</span>
                    <span class="text-slate-300">/</span>
                    <span class="text-slate-700 font-bold truncate">👥 {{ $edition->name }} 人員配置</span>
                </x-slot:breadcrumbs>

                <x-slot:badges>
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-mono font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                        {{ $edition->year }}年
                    </span>
                </x-slot:badges>

                <x-slot:actions>
                    <x-ui.button variant="header-action" :href="route('sections.index')" title="担当班マスター管理へ">
                        <span>⚙️</span>
                        <span>担当班マスター</span>
                    </x-ui.button>
                    <x-ui.button variant="header-action" :href="route('assignments.sections-pdf', ['festival_edition_id' => $edition->id])" target="_blank" title="担当班体制一覧PDFをダウンロード">
                        <span>🖨️</span>
                        <span>体制PDF</span>
                    </x-ui.button>
                    <x-ui.button variant="header-action" :href="route('assignments.print', ['festival_edition_id' => $edition->id, 'date' => $targetDateStr])" title="班別人員配置・応援一覧PDFをダウンロード">
                        <span>📄</span>
                        <span>配置表PDF</span>
                    </x-ui.button>
                    <x-ui.button variant="header-action" :href="route('assignments.roll-call-pdf', ['festival_edition_id' => $edition->id, 'date' => $targetDateStr])" title="全担当班の現場点呼表PDF（1班1ページ）を一括ダウンロード">
                        <span>📋</span>
                        <span>全班点呼表PDF</span>
                    </x-ui.button>
                    @can('create', App\Models\EditionSection::class)
                        @if(($copySourceEditions ?? collect())->isNotEmpty())
                            <x-ui.button variant="header-action" id="btn-open-section-copy">
                                <span>📋</span>
                                <span>過去回次コピー</span>
                            </x-ui.button>
                        @endif
                        <x-ui.button variant="header-action" id="btn-open-section-add">
                            <span>➕</span>
                            <span>班を追加</span>
                        </x-ui.button>
                    @endcan
                </x-slot:actions>
            </x-page-header>

            <x-ui.validation-errors title="入力内容を確認してください" />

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

            {{-- 非同期操作用トースト --}}
            <div id="assignments-toast" class="hidden rounded-xl border px-4 py-2.5 text-xs font-bold shadow-xs"></div>

            {{-- コンパクトKPIサマリーバー & 対象日切替 --}}
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs shadow-2xs">
                <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5">
                    <div class="flex items-center gap-1.5">
                        <span class="text-slate-400">編成班</span>
                        <span class="font-bold text-slate-900 font-mono">{{ $editionSections->count() }}班</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="text-slate-400">班長設定</span>
                        <span class="font-bold font-mono {{ $leadersConfiguredCount < $editionSections->count() ? 'text-amber-700' : 'text-emerald-700' }}">
                            {{ $leadersConfiguredCount }}/{{ $editionSections->count() }}
                        </span>
                    </div>
                    <span class="text-slate-300">|</span>
                    <div class="flex items-center gap-1.5">
                        <span class="text-slate-400">配置人数</span>
                        <span class="font-bold text-slate-900 font-mono">{{ $totalAssignedUniqueStaffCount }}名</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="text-slate-400">未配置</span>
                        <span class="font-bold font-mono {{ $unassignedStaffCount > 0 ? 'text-amber-700' : 'text-slate-700' }}">{{ $unassignedStaffCount }}名</span>
                    </div>
                    <span class="text-slate-300">|</span>
                    <div class="flex items-center gap-1.5">
                        <span class="text-slate-400">当日受付</span>
                        <span class="font-bold text-emerald-700 font-mono">
                            {{ ($checkinSummary['present_count'] ?? 0) + ($checkinSummary['late_count'] ?? 0) }}/{{ ($checkinSummary['planned_count'] ?? 0) + ($checkinSummary['day_of_count'] ?? 0) }}
                        </span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="text-slate-400">応援可</span>
                        <span class="font-bold text-sky-700 font-mono">待機{{ $hqStandbyCount }}+空{{ $availableOtherSectionCount }}</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="text-slate-400">派遣中</span>
                        <span class="font-bold font-mono {{ $activeDispatchCount > 0 ? 'text-orange-700' : 'text-slate-700' }}">{{ $activeDispatchCount }}名</span>
                    </div>
                    @if(($availabilityReport['conflictCount'] ?? 0) > 0)
                        <span class="inline-flex items-center rounded-full border border-amber-300 bg-amber-50 px-2 py-0.5 text-[11px] font-bold text-amber-800">
                            ⚠️ 兼務重複 {{ $availabilityReport['conflictCount'] }}件
                        </span>
                    @endif
                    @if($pendingStaffingRequestsCount > 0)
                        <span class="inline-flex items-center rounded-full border border-rose-200 bg-rose-50 px-2 py-0.5 text-[11px] font-bold text-rose-700">
                            🚨 増員要請 {{ $pendingStaffingRequestsCount }}件
                        </span>
                    @endif
                </div>

                @if($editionTimetables->isNotEmpty())
                    <form method="GET" action="{{ route('assignments.index') }}" class="flex items-center gap-2 shrink-0">
                        <input type="hidden" name="festival_edition_id" value="{{ $edition->id }}">
                        <input type="hidden" name="tab" id="assignments-date-tab-input" value="{{ $initialTab ?? 'planning' }}">
                        <label for="assignments-date-select" class="text-[11px] font-bold text-slate-500 whitespace-nowrap">対象日:</label>
                        <select id="assignments-date-select" name="date"
                                class="js-auto-submit-select rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs font-bold text-slate-800">
                            <option value="all" @selected($allDatesScope ?? false)>全日程共通</option>
                            @foreach($editionTimetables as $tt)
                                @if($tt->target_date)
                                    <option value="{{ $tt->target_date->toDateString() }}" @selected(! ($allDatesScope ?? false) && $tt->target_date->toDateString() === $targetDateStr)>
                                        {{ $tt->target_date->format('n/j') }} {{ $tt->name }}
                                    </option>
                                @endif
                            @endforeach
                        </select>
                    </form>
                @endif
            </div>

            {{-- 3フェーズ統合タブバー --}}
            <div class="flex flex-wrap items-center gap-1 border-b border-slate-200" role="tablist" aria-label="人員配置ワークスペース">
                <button type="button"
                        role="tab"
                        data-tab-target="planning"
                        class="js-workspace-tab px-4 py-2.5 text-xs font-bold border-b-2 transition cursor-pointer flex items-center gap-1.5">
                    <span>📋 編成・計画配置</span>
                    @if($unassignedStaffCount > 0)
                        <span class="rounded-full bg-amber-100 px-1.5 py-0.5 text-[10px] font-mono text-amber-800">未配置{{ $unassignedStaffCount }}</span>
                    @endif
                </button>
                <button type="button"
                        role="tab"
                        data-tab-target="checkin"
                        class="js-workspace-tab px-4 py-2.5 text-xs font-bold border-b-2 transition cursor-pointer flex items-center gap-1.5">
                    <span>🧾 当日受付・飛び込み</span>
                    @if(($checkinSummary['unconfirmed_count'] ?? 0) > 0)
                        <span class="rounded-full bg-slate-100 px-1.5 py-0.5 text-[10px] font-mono text-slate-700">未{{ $checkinSummary['unconfirmed_count'] }}</span>
                    @endif
                    @if(($checkinSummary['day_of_count'] ?? 0) > 0)
                        <span class="rounded-full bg-emerald-50 border border-emerald-200 px-1.5 py-0.5 text-[10px] font-mono text-emerald-700">+{{ $checkinSummary['day_of_count'] }}</span>
                    @endif
                </button>
                <button type="button"
                        role="tab"
                        data-tab-target="dispatch"
                        class="js-workspace-tab px-4 py-2.5 text-xs font-bold border-b-2 transition cursor-pointer flex items-center gap-1.5">
                    <span>🚐 空き時間・応援派遣</span>
                    <span class="rounded-full bg-emerald-50 px-1.5 py-0.5 text-[10px] font-mono text-emerald-700">
                        待機{{ $hqStandbyCount }}+空{{ $availableOtherSectionCount }}
                    </span>
                    @if($pendingStaffingRequestsCount > 0)
                        <span class="rounded-full bg-rose-500 px-1.5 py-0.5 text-[10px] font-mono text-white">要請{{ $pendingStaffingRequestsCount }}</span>
                    @endif
                </button>
            </div>

            {{-- TAB 1: 編成・計画配置 --}}
            @include('assignments.partials.tab-planning')

            {{-- TAB 2: 当日受付・飛び込み --}}
            @include('assignments.partials.tab-checkin')

            {{-- TAB 3: 空き時間・応援派遣 --}}
            @include('assignments.partials.tab-dispatch')

            {{-- モーダル群 --}}
            @include('assignments.partials.modal-section-add')
            @include('assignments.partials.modal-section-edit')
            @include('assignments.partials.modal-section-copy')
            @include('assignments.partials.modal-section-delete')
            @include('assignments.partials.modal-walk-in')
            @include('assignments.partials.modal-staff-qr')
        @endif
    </div>

    @vite(['resources/js/assignments.js'])
</x-layouts.app>
