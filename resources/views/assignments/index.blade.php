<x-layouts.app :title="$edition ? $edition->name . ' - 班別配置・本部応援' : '班別配置・本部応援'">
    <div id="assignments-workspace"
         class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 space-y-4"
         data-initial-tab="{{ $initialTab ?? 'fixed' }}">

        @if(!$edition)
            <x-page-header
                title="班別固定配置・本部応援"
                icon="👥"
                description="開催回次ごとに固定メンバーを配置し、当日は本部からの一時応援派遣・返却を管理します。" />
            <x-ui.empty-state
                icon="🗓️"
                title="開催回次がまだ登録されていません"
                description="まず「開催回次管理」から対象の開催回次を登録してください。" />
        @else
        {{-- ヘッダー --}}
        <x-page-header
            :title="$edition->name . ' 班別固定配置・本部応援'"
            icon="👥"
            description="回次共通の固定メンバーを配置し、実施日ごとの本部一時応援派遣・返却を管理します。">
            <x-slot:breadcrumbs>
                <a href="{{ route('edition-lanes.index', ['festival_edition_id' => $edition->id]) }}" class="hover:text-indigo-600 transition flex items-center space-x-1 shrink-0">
                    <span>🏷️</span>
                    <span>担当班体制</span>
                </a>
                <span class="text-slate-300">/</span>
                <span class="text-slate-700 font-bold truncate">👥 班別配置・本部応援</span>
            </x-slot:breadcrumbs>

            <x-slot:actions>
                <x-ui.button variant="header-action" :href="route('edition-lanes.index', ['festival_edition_id' => $edition->id])" title="開催回次別 担当班体制へ">
                    <span>🏷️</span>
                    <span>担当班体制</span>
                </x-ui.button>
                <x-ui.button variant="header-action" :href="route('assignments.print', ['festival_edition_id' => $edition->id, 'date' => $targetDateStr])" title="班別固定配置・本部応援一覧PDFをダウンロード">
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

        {{-- サマリーバー --}}
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs shadow-2xs">
            <div class="flex flex-wrap items-center gap-x-5 gap-y-2">
                <div class="flex items-center gap-1.5">
                    <span class="text-slate-400">固定配置スタッフ（回次共通）</span>
                    <span class="font-bold text-slate-900 font-mono">{{ $totalAssignedUniqueStaffCount }}名</span>
                </div>
                <span class="text-slate-300">|</span>
                <div class="flex items-center gap-1.5">
                    <span class="text-slate-400">未配置スタッフ</span>
                    <span class="font-bold font-mono {{ $unassignedStaffCount > 0 ? 'text-amber-700' : 'text-slate-700' }}">{{ $unassignedStaffCount }}名</span>
                </div>
                <span class="text-slate-300">|</span>
                <div class="flex items-center gap-1.5">
                    <span class="text-slate-400">本部待機（{{ $targetDate->format('n/j') }}）</span>
                    <span class="font-bold text-indigo-700 font-mono">{{ $hqStandbyCount }}名</span>
                </div>
                <div class="flex items-center gap-1.5">
                    <span class="text-slate-400">応援派遣中</span>
                    <span class="font-bold font-mono {{ $activeDispatchCount > 0 ? 'text-amber-700' : 'text-slate-700' }}">{{ $activeDispatchCount }}名</span>
                </div>
                @if($pendingStaffingRequestsCount > 0)
                    <span class="text-slate-300">|</span>
                    <div class="flex items-center gap-1.5 rounded-full border border-rose-200 bg-rose-50 px-2.5 py-0.5 text-rose-700 font-bold">
                        <span>⚠️ 増員要請 {{ $pendingStaffingRequestsCount }}件</span>
                    </div>
                @endif
            </div>
        </div>

        {{-- タブバー --}}
        <div class="flex items-center gap-2 border-b border-slate-200">
            <button type="button"
                    data-tab-target="fixed"
                    class="js-workspace-tab px-4 py-2.5 text-xs font-bold border-b-2 transition cursor-pointer">
                👥 各班固定メンバー配置（回次共通）
            </button>
            <button type="button"
                    data-tab-target="dispatch"
                    class="js-workspace-tab px-4 py-2.5 text-xs font-bold border-b-2 transition flex items-center gap-1.5 cursor-pointer">
                <span>🚐 本部応援・一時派遣（{{ $targetDate->format('n/j') }}）</span>
                @if($activeDispatchCount > 0 || $pendingStaffingRequestsCount > 0)
                    <span class="inline-flex items-center rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-800">
                        {{ $activeDispatchCount }}派遣 / {{ $pendingStaffingRequestsCount }}要請
                    </span>
                @endif
            </button>
        </div>

        {{-- ================================================================= --}}
        {{-- TAB 1: 各班固定メンバー配置（回次共通）                             --}}
        {{-- ================================================================= --}}
        <div id="tab-panel-fixed" class="js-tab-panel space-y-4">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
                {{-- 左: 各班固定配置リスト (8列) --}}
                <div class="lg:col-span-8 space-y-3">
                    @php
                        $editionLaneIdsInList = $editionLanes->pluck('lane_id')->map(static fn ($id): int => (int) $id)->all();
                    @endphp
                    @forelse($editionLanes as $el)
                        @php
                            $parentMasterId = $el->lane?->parent_lane_id;
                            $isChild = $parentMasterId !== null && in_array((int) $parentMasterId, $editionLaneIdsInList, true);
                            $isTimeSlot = $el->isTimeSlot();
                            $isHq = $el->isHeadquarters();
                            $fixedMembers = $el->fixedStaff;
                            $attachedStaffIds = $fixedMembers->pluck('id')->all();
                            $incomingDispatches = $activeDispatches->where('target_lane_id', $el->lane_id);
                        @endphp
                        <div class="rounded-xl border {{ $isHq ? 'border-indigo-300 bg-indigo-50/20' : 'border-slate-200 bg-white' }} p-4 shadow-2xs {{ $isChild ? 'ml-4 sm:ml-6 border-l-4 border-l-indigo-200' : '' }}">
                            <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100">
                                <div class="flex flex-wrap items-center gap-2">
                                    @if($isChild && $el->lane?->parentLane)
                                        <span class="text-[11px] font-medium text-slate-400">
                                            {{ $el->lane->parentLane->icon }} {{ $el->lane->parentLane->name }} ›
                                        </span>
                                    @endif
                                    <span class="text-sm font-bold text-slate-900">
                                        {{ $el->lane?->icon }} {{ $el->lane?->name }}
                                    </span>
                                    @if($isHq)
                                        <span class="rounded-full bg-indigo-600 px-2 py-0.5 text-[10px] font-bold text-white">
                                            🏛️ 本部（応援元）
                                        </span>
                                    @endif
                                    <span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $isTimeSlot ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-700' }}">
                                        {{ $isTimeSlot ? '⏰ 時間割班' : '🕒 終日班' }}
                                    </span>
                                    @if($el->leadStaff)
                                        <span class="rounded-full border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700">
                                            👑 {{ $el->leadRoleLabel() }}: {{ $el->leadStaff->name }}
                                        </span>
                                    @endif
                                </div>
                                <div class="flex items-center gap-2 text-xs font-bold text-slate-600">
                                    <span>
                                        固定: <span class="text-indigo-700">{{ $fixedMembers->count() }}名</span>
                                        @if($incomingDispatches->isNotEmpty())
                                            <span class="ml-1.5 text-amber-700">+ 応援 {{ $incomingDispatches->count() }}名</span>
                                        @endif
                                    </span>
                                    <a href="{{ route('assignments.lane-roll-call-pdf', ['editionLane' => $el->id, 'date' => $targetDateStr]) }}"
                                       title="{{ $el->lane?->name }} の現場点呼表PDFをダウンロード"
                                       class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-slate-50 px-2 py-1 text-[11px] font-bold text-slate-700 hover:bg-indigo-50 hover:text-indigo-700 hover:border-indigo-200 transition">
                                        <span>📄</span>
                                        <span>点呼表</span>
                                    </a>
                                </div>
                            </div>

                            @if($isTimeSlot)
                                <div class="pt-3 text-xs text-slate-500">
                                    ※ 時間割班には固定メンバーを配置しません（必要な人員は当日の各班リーダー判断で充当します）。
                                </div>
                            @else
                                {{-- 現在の固定メンバー --}}
                                <div class="pt-3 flex flex-wrap gap-2">
                                    @forelse($fixedMembers as $member)
                                        @php
                                            $isDispatchedOut = in_array($member->id, $activeDispatchedStaffIds, true);
                                        @endphp
                                        <div class="inline-flex items-center gap-1.5 rounded-lg border {{ $isDispatchedOut ? 'border-amber-300 bg-amber-50' : 'border-slate-200 bg-slate-50' }} px-2.5 py-1.5 text-xs">
                                            <span class="font-bold text-slate-800">{{ $member->name }}</span>
                                            @if($member->affiliation)
                                                <span class="text-[10px] text-slate-500">({{ $member->affiliation }})</span>
                                            @endif
                                            @if($isDispatchedOut)
                                                <span class="rounded bg-amber-200/80 px-1 py-0.5 text-[10px] font-bold text-amber-900">他班応援中</span>
                                            @endif
                                            <form method="POST"
                                                  action="{{ route('assignments.fixed-staff.destroy', [$el, $member]) }}"
                                                  class="js-detach-fixed-staff-form inline ml-0.5"
                                                  data-staff-name="{{ $member->name }}"
                                                  data-lane-name="{{ $el->lane?->name }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                        title="この班から外す"
                                                        class="rounded p-0.5 text-slate-400 hover:bg-rose-100 hover:text-rose-700 transition cursor-pointer">
                                                    ✕
                                                </button>
                                            </form>
                                        </div>
                                    @empty
                                        <p class="text-xs text-slate-400">固定メンバーはまだ配置されていません。</p>
                                    @endforelse
                                </div>

                                {{-- 固定メンバー追加フォーム --}}
                                <form method="POST"
                                      action="{{ route('assignments.fixed-staff.store') }}"
                                      class="mt-3 pt-3 border-t border-slate-100 flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                                    @csrf
                                    <input type="hidden" name="festival_edition_id" value="{{ $edition->id }}">
                                    <input type="hidden" name="edition_lane_id" value="{{ $el->id }}">
                                    <select name="staff_id"
                                            required
                                            class="flex-1 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-800 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200">
                                        <option value="">＋ 固定配置するスタッフを選択...</option>
                                        @foreach($activeStaff as $staff)
                                            @if(! in_array($staff->id, $attachedStaffIds, true))
                                                @php
                                                    $isAssignedElsewhere = $unassignedStaff->doesntContain('id', $staff->id);
                                                @endphp
                                                <option value="{{ $staff->id }}">
                                                    {{ $staff->name }}{{ $staff->affiliation ? ' [' . $staff->affiliation . ']' : '' }}{{ $isAssignedElsewhere ? '（他班にも配置済）' : '（未配置）' }}
                                                </option>
                                            @endif
                                        @endforeach
                                    </select>
                                    <button type="submit"
                                            class="inline-flex items-center justify-center gap-1 rounded-lg bg-indigo-600 px-3.5 py-1.5 text-xs font-bold text-white hover:bg-indigo-700 transition shrink-0 cursor-pointer">
                                        <span>➕ 配置する</span>
                                    </button>
                                </form>
                            @endif
                        </div>
                    @empty
                        <div class="rounded-xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">
                            担当班体制が登録されていません。<a href="{{ route('edition-lanes.index', ['festival_edition_id' => $edition->id]) }}" class="font-bold text-indigo-600 underline">担当班体制管理</a>から追加してください。
                        </div>
                    @endforelse
                </div>

                {{-- 右: 未配置アクティブスタッフ一覧 (4列) --}}
                <div class="lg:col-span-4 rounded-xl border border-slate-200 bg-white p-4 shadow-2xs space-y-3">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                        <h2 class="text-xs font-bold text-slate-800">
                            未配置のアクティブスタッフ ({{ $unassignedStaffCount }}名)
                        </h2>
                    </div>

                    <input type="text"
                           id="unassigned-staff-search"
                           placeholder="氏名・所属で検索..."
                           class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-1.5 text-xs text-slate-900 focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-200">

                    <div id="unassigned-staff-list" class="max-h-[30rem] overflow-y-auto divide-y divide-slate-100">
                        @forelse($unassignedStaff as $staff)
                            @php
                                $searchKey = mb_strtolower($staff->name . ' ' . ($staff->affiliation ?? ''));
                            @endphp
                            <div class="js-unassigned-staff-item py-2 flex items-center justify-between text-xs"
                                 data-search-text="{{ $searchKey }}">
                                <div>
                                    <div class="font-bold text-slate-800">{{ $staff->name }}</div>
                                    <div class="text-[11px] text-slate-500">{{ $staff->affiliation ?: '所属未設定' }}</div>
                                </div>
                                <span class="rounded-full bg-amber-50 border border-amber-200 px-2 py-0.5 text-[10px] font-bold text-amber-700">
                                    未配置
                                </span>
                            </div>
                        @empty
                            <p class="py-6 text-center text-xs text-slate-400">
                                すべてのアクティブスタッフがいずれかの班に固定配置されています。
                            </p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        {{-- ================================================================= --}}
        {{-- TAB 2: 本部応援・一時派遣（実施日単位）                             --}}
        {{-- ================================================================= --}}
        <div id="tab-panel-dispatch" class="js-tab-panel hidden space-y-4">
            {{-- 実施日セレクタ --}}
            <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 flex flex-wrap items-center justify-between gap-2 text-xs">
                <div class="flex flex-wrap items-center gap-1.5">
                    <span class="font-bold text-slate-600">📅 対象実施日:</span>
                    @foreach($editionTimetables as $tt)
                        @php $ttDateStr = $tt->target_date?->toDateString(); @endphp
                        @if($ttDateStr)
                            <a href="{{ route('assignments.index', ['festival_edition_id' => $edition->id, 'date' => $ttDateStr, 'tab' => 'dispatch']) }}"
                               class="px-2.5 py-1 rounded-lg font-bold border transition whitespace-nowrap {{ $ttDateStr === $targetDateStr ? 'bg-indigo-600 text-white border-indigo-600 shadow-2xs' : 'bg-white text-slate-700 border-slate-300 hover:bg-indigo-50' }}">
                                {{ $tt->target_date->format('m/d') }} {{ $tt->name }}
                            </a>
                        @endif
                    @endforeach
                </div>
                <form method="GET" action="{{ route('assignments.index') }}" class="flex items-center gap-1.5">
                    <input type="hidden" name="festival_edition_id" value="{{ $edition->id }}">
                    <input type="hidden" name="tab" value="dispatch">
                    <input type="date" name="date" value="{{ $targetDateStr }}"
                           class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs font-mono text-slate-800">
                    <button type="submit" class="px-2.5 py-1 rounded-lg bg-slate-800 text-white font-bold hover:bg-slate-700 transition cursor-pointer">
                        切替
                    </button>
                </form>
            </div>

            {{-- 未対応の増員要請 --}}
            @if($pendingStaffingRequests->isNotEmpty())
                <div class="rounded-xl border border-rose-200 bg-rose-50/60 p-4 space-y-2.5">
                    <h2 class="text-xs font-bold text-rose-800 flex items-center gap-1.5">
                        <span>⚠️</span>
                        <span>{{ $targetDate->format('n/j') }} の未対応増員要請（{{ $pendingStaffingRequests->count() }}件）</span>
                    </h2>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-2.5">
                        @foreach($pendingStaffingRequests as $req)
                            <div class="flex items-start justify-between gap-3 rounded-lg border border-rose-200 bg-white p-3 text-xs">
                                <div class="min-w-0">
                                    <div class="font-bold text-slate-900">
                                        {{ $req->lane?->icon }} {{ $req->lane?->name }}
                                    </div>
                                    <p class="mt-0.5 text-slate-600 break-words">{{ $req->reason ?: '応援人員の要請' }}</p>
                                    <div class="mt-1 text-[10px] text-slate-400">
                                        申請者: {{ $req->requestedByStaff?->name ?? '不明' }} / {{ $req->created_at?->format('H:i') }}
                                    </div>
                                </div>
                                <button type="button"
                                        class="js-prefill-dispatch shrink-0 rounded-lg bg-indigo-600 px-3 py-1.5 text-[11px] font-bold text-white hover:bg-indigo-700 transition cursor-pointer"
                                        data-target-lane-id="{{ $req->lane_id }}"
                                        data-request-id="{{ $req->id }}"
                                        data-lane-name="{{ $req->lane?->name }}">
                                    この班へ応援手配
                                </button>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
                {{-- 左: 本部待機プール & 派遣登録フォーム (7列) --}}
                <div class="lg:col-span-7 rounded-xl border border-slate-200 bg-white p-4 shadow-2xs space-y-4">
                    <div class="border-b border-slate-100 pb-2.5">
                        <h2 class="text-sm font-bold text-slate-900 flex items-center gap-1.5">
                            <span>🏛️</span>
                            <span>本部待機プールから一時応援を派遣</span>
                        </h2>
                        <p class="text-[11px] text-slate-500 mt-0.5">
                            本部（is_headquarters）の固定メンバーから待機中スタッフを選び、要請先の担当班へ派遣します。
                        </p>
                    </div>

                    @if($headquartersLanes->isEmpty())
                        <div class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-xs text-amber-800">
                            「本部（応援元）」フラグが有効な担当班がありません。<a href="{{ route('lanes.index') }}" class="font-bold underline">担当班マスター</a>から設定してください。
                        </div>
                    @else
                        <form id="hq-dispatch-form"
                              method="POST"
                              action="{{ route('assignments.dispatches.store') }}"
                              class="space-y-4">
                            @csrf
                            <input type="hidden" name="festival_edition_id" value="{{ $edition->id }}">
                            <input type="hidden" name="target_date" value="{{ $targetDateStr }}">
                            <input type="hidden" name="lane_request_id" id="dispatch-lane-request-id" value="{{ old('lane_request_id', '') }}">

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label for="dispatch-source-lane" class="block text-xs font-bold text-slate-700 mb-1">
                                        派遣元（本部班） <span class="text-rose-500">*</span>
                                    </label>
                                    <select id="dispatch-source-lane"
                                            name="source_lane_id"
                                            required
                                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200">
                                        @foreach($headquartersLanes as $hq)
                                            <option value="{{ $hq->lane_id }}" @selected((int) old('source_lane_id') === (int) $hq->lane_id)>
                                                {{ $hq->lane?->icon }} {{ $hq->lane?->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label for="dispatch-target-lane" class="block text-xs font-bold text-slate-700 mb-1">
                                        派遣先の担当班 <span class="text-rose-500">*</span>
                                    </label>
                                    <select id="dispatch-target-lane"
                                            name="target_lane_id"
                                            required
                                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200">
                                        <option value="">派遣先の担当班を選択...</option>
                                        @foreach($targetDispatchLanes as $targetLane)
                                            <option value="{{ $targetLane->lane_id }}" @selected((int) old('target_lane_id') === (int) $targetLane->lane_id)>
                                                {{ $targetLane->hasParent() ? '└ ' : '' }}{{ $targetLane->lane?->icon }} {{ $targetLane->lane?->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            {{-- 待機中メンバー選択 --}}
                            <div>
                                <div class="mb-1.5 flex items-center justify-between">
                                    <label class="text-xs font-bold text-slate-700">
                                        派遣する待機メンバー <span class="text-rose-500">*</span>
                                    </label>
                                    <span id="dispatch-prefill-note" class="hidden rounded bg-indigo-50 px-2 py-0.5 text-[11px] font-bold text-indigo-700"></span>
                                </div>

                                <div class="space-y-2">
                                    @foreach($headquartersPool as $pool)
                                        <div class="js-hq-pool-group rounded-xl border border-slate-200 bg-slate-50/70 p-3"
                                             data-source-lane-id="{{ $pool['lane']->lane_id }}">
                                            <div class="text-xs font-bold text-slate-700 mb-2">
                                                {{ $pool['lane']->lane?->icon }} {{ $pool['lane']->lane?->name }}（待機中: {{ $pool['standby']->count() }}名 / 派遣中: {{ $pool['dispatched']->count() }}名）
                                            </div>
                                            @if($pool['standby']->isEmpty())
                                                <p class="text-[11px] text-slate-400">待機中のメンバーがいません。</p>
                                            @else
                                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                                    @foreach($pool['standby'] as $member)
                                                        <label class="flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-2.5 py-2 text-xs cursor-pointer hover:bg-indigo-50/40">
                                                            <input type="checkbox"
                                                                   name="staff_ids[]"
                                                                   value="{{ $member->id }}"
                                                                   class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                                            <span class="font-bold text-slate-800 truncate">{{ $member->name }}</span>
                                                            @if($member->affiliation)
                                                                <span class="ml-auto text-[10px] text-slate-400 shrink-0">{{ $member->affiliation }}</span>
                                                            @endif
                                                        </label>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            <div>
                                <label for="dispatch-notes" class="block text-xs font-bold text-slate-700 mb-1">
                                    連絡メモ（任意）
                                </label>
                                <input id="dispatch-notes"
                                       type="text"
                                       name="notes"
                                       maxlength="255"
                                       value="{{ old('notes') }}"
                                       placeholder="例: 午後ピーク帯の入場整理応援"
                                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200">
                            </div>

                            <div class="flex justify-end">
                                <button type="submit"
                                        class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-600 px-4 py-2 text-xs font-bold text-white shadow-xs hover:bg-indigo-700 transition cursor-pointer">
                                    <span>🚐 選択スタッフを応援派遣する</span>
                                </button>
                            </div>
                        </form>
                    @endif
                </div>

                {{-- 右: 現在応援派遣中のメンバー & 返却操作 (5列) --}}
                <div class="lg:col-span-5 space-y-4">
                    <div class="rounded-xl border border-amber-200 bg-white p-4 shadow-2xs space-y-3">
                        <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                            <h2 class="text-sm font-bold text-slate-900">
                                🚐 現在応援派遣中（{{ $activeDispatches->count() }}名）
                            </h2>
                        </div>

                        @forelse($activeDispatches as $dispatch)
                            <div class="rounded-xl border border-amber-200 bg-amber-50/40 p-3 text-xs space-y-2">
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <div class="font-bold text-slate-900 text-sm">{{ $dispatch->staff?->name }}</div>
                                        <div class="mt-0.5 text-slate-600">
                                            {{ $dispatch->sourceLane?->name ?? '本部' }}
                                            <span class="mx-1 text-slate-400">→</span>
                                            <span class="font-bold text-indigo-700">
                                                {{ $dispatch->targetLane?->icon }} {{ $dispatch->targetLane?->name }}
                                            </span>
                                        </div>
                                        <div class="mt-1 text-[11px] text-slate-500">
                                            派遣時刻: {{ $dispatch->dispatched_at?->format('H:i') }}
                                            @if($dispatch->notes)
                                                / メモ: {{ $dispatch->notes }}
                                            @endif
                                        </div>
                                    </div>

                                    <form method="POST"
                                          action="{{ route('assignments.dispatches.return', $dispatch) }}"
                                          class="shrink-0">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                                class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-[11px] font-bold text-slate-700 hover:bg-emerald-50 hover:border-emerald-300 hover:text-emerald-800 transition cursor-pointer">
                                            ↩️ 本部へ返却
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @empty
                            <p class="py-6 text-center text-xs text-slate-400">
                                現在応援派遣中のメンバーはいません。
                            </p>
                        @endforelse
                    </div>

                    {{-- 応援派遣履歴 --}}
                    <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-2xs space-y-2.5">
                        <h3 class="text-xs font-bold text-slate-700 border-b border-slate-100 pb-2">
                            📜 応援派遣履歴（最新{{ $dispatchLogs->count() }}件）
                        </h3>
                        <div class="max-h-72 overflow-y-auto divide-y divide-slate-100">
                            @forelse($dispatchLogs as $log)
                                <div class="py-2 text-[11px] flex items-center justify-between gap-2">
                                    <div class="min-w-0">
                                        <span class="font-bold text-slate-800">{{ $log->staff?->name }}</span>
                                        <span class="text-slate-400">→</span>
                                        <span class="text-slate-700">{{ $log->targetLane?->name }}</span>
                                        <div class="text-[10px] text-slate-400">
                                            派遣 {{ $log->dispatched_at?->format('H:i') }}
                                            @if($log->returned_at)
                                                / 返却 {{ $log->returned_at->format('H:i') }}
                                            @endif
                                        </div>
                                    </div>
                                    <span class="shrink-0 rounded-full px-2 py-0.5 text-[10px] font-bold {{ $log->isDispatched() ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-600' }}">
                                        {{ $log->status_enum->label() }}
                                    </span>
                                </div>
                            @empty
                                <p class="py-4 text-center text-xs text-slate-400">履歴はまだありません。</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @endif
    </div>

    @vite(['resources/js/timetable-assignments.js'])
</x-layouts.app>
