<!-- ========================================== -->
<!-- パネル2: 班長コンソール（班切替タブ対応）      -->
<!-- ========================================== -->
@if($ledSections->isNotEmpty())
    <section id="leaderModePanel" data-main-panel="leader" class="hidden space-y-3.5">

        <!-- 同一範囲に複数班長担当がある場合の班切り替えサブタブ -->
        @if($ledSections->count() > 1)
            <div class="flex items-center gap-1.5 overflow-x-auto pb-0.5" role="tablist" aria-label="担当班切り替え">
                @foreach($ledSections as $ledSection)
                    @php
                        $lId = (int) $ledSection->section_id;
                        $pendingIdMap = [];
                        foreach (($requestsBySectionId[$lId] ?? collect())->where('status', 'pending') as $r) {
                            $pendingIdMap[(int) $r->id] = true;
                        }
                        foreach ($childEditionSectionsByParentSectionId[$lId] ?? [] as $childSection) {
                            foreach (($requestsBySectionId[(int) $childSection->section_id] ?? collect())->where('status', 'pending') as $cr) {
                                $pendingIdMap[(int) $cr->id] = true;
                            }
                        }
                        $sectionPendingCount = count($pendingIdMap);
                    @endphp
                    <button type="button"
                            role="tab"
                            aria-selected="{{ $loop->first ? 'true' : 'false' }}"
                            data-leader-section-tab="{{ $ledSection->id }}"
                            class="leaderSectionTabBtn shrink-0 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold border transition cursor-pointer {{ $loop->first ? 'bg-amber-500 text-slate-950 border-amber-400 shadow-sm' : 'bg-slate-900 text-slate-300 border-slate-800 hover:border-amber-500/40' }}">
                        <span>{{ $ledSection->icon ?: '📋' }}</span>
                        <span>{{ $ledSection->name }}</span>
                        @if($sectionPendingCount > 0)
                            <span class="px-1.5 py-0.2 rounded-full text-[10px] font-black {{ $loop->first ? 'bg-slate-950 text-amber-300' : 'bg-red-500 text-white' }}">
                                {{ $sectionPendingCount }}
                            </span>
                        @endif
                    </button>
                @endforeach
            </div>
        @endif

        @foreach($ledSections as $ledSection)
            @php
                $lId = (int) $ledSection->section_id;
                $canOperateLedSection = (bool) $activeTimetable?->canOperateOnMyShift();
                $targetDateStr = $activeTimetable?->target_date?->toDateString() ?? now()->toDateString();
                $parentSection = $parentEditionSectionBySectionId[$lId] ?? null;
                $childSections = $childEditionSectionsByParentSectionId[$lId] ?? collect();
                $ownRequests = $requestsBySectionId[$lId] ?? collect();
                $pendingChildRequests = $childSections->flatMap(fn ($c) => ($requestsBySectionId[(int) $c->section_id] ?? collect())->where('status', 'pending'))->values();
                $incomingDispatches = $incomingDispatchesBySectionId[$lId] ?? collect();
                $ledSectionTasks = $tasksBySectionId[$lId] ?? collect();
            @endphp
            <div data-leader-section-panel="{{ $ledSection->id }}"
                 class="{{ $loop->first ? '' : 'hidden ' }}p-4 rounded-2xl bg-gradient-to-br from-amber-950/80 via-slate-900 to-slate-900 border border-amber-500/50 shadow-xl space-y-4">
                <div class="flex items-start justify-between gap-2 border-b border-amber-500/30 pb-3">
                    <div class="space-y-1 min-w-0">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-black bg-amber-500 text-slate-950">
                                {{ $ledSection->presenter()->leadRoleIcon() }} {{ $ledSection->leadRoleLabel() }}コンソール
                            </span>
                            @if($ledSection->isTimeSlot())
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-900/80 text-amber-200 border border-amber-500/40">
                                    {{ $ledSection->presenter()->sectionTypeIcon() }} {{ $ledSection->presenter()->sectionTypeLabel() }}
                                </span>
                            @endif
                        </div>
                        <h2 class="text-sm font-bold text-amber-100 break-words">
                            {{ $ledSection->icon ?: '📋' }} {{ $ledSection->name }}
                            @if($activeTimetable)
                                <span class="text-xs font-normal text-amber-200/80">（{{ $activeTimetable->name }}）</span>
                            @endif
                        </h2>
                        @if($ledSection->hasParent() && $parentSection)
                            @php $parentLeaderNames = $parentSection->leaderNamesLabel($targetDateStr); @endphp
                            <div class="text-[11px] text-amber-200/90 flex flex-wrap items-center gap-1.5">
                                <span>🏛️ 統括班: <strong class="text-white">{{ $parentSection->name }}</strong></span>
                                @if($parentLeaderNames !== '')
                                    <span class="text-amber-200/80">（班長: {{ $parentLeaderNames }}）</span>
                                @endif
                            </div>
                        @endif
                    </div>
                    <div class="text-right shrink-0 text-[11px] text-amber-300/90 font-mono space-y-0.5">
                        @php
                            $ledDayMembers = $ledSection->staffAssignmentsForDate($targetDateStr);
                        @endphp
                        <div>メンバー: {{ $ledDayMembers->count() }}名</div>
                        @if($incomingDispatches->isNotEmpty())
                            <div class="text-sky-300">応援: +{{ $incomingDispatches->count() }}名</div>
                        @endif
                        <div>タスク: {{ $ledSectionTasks->count() }}件</div>
                    </div>
                </div>

                <!-- 自班の固定メンバー & 受入中の本部応援 -->
                <div class="p-3 rounded-xl bg-slate-950/60 border border-slate-800 space-y-2 text-xs">
                    <div class="flex items-center justify-between gap-2">
                        <div class="font-bold text-amber-200">👥 自班の担当メンバー</div>
                        <a href="{{ route('staff.myshift.roll-call-pdf', ['token' => $staff->access_token, 'editionSection' => $ledSection->id], false) }}"
                           class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-amber-500/20 hover:bg-amber-500/30 text-amber-200 border border-amber-500/40 transition shrink-0">
                            <span>📄</span>
                            <span>点呼表PDF</span>
                        </a>
                    </div>
                    <div class="flex flex-wrap gap-1.5">
                        @forelse($ledDayMembers as $memberAssignment)
                            @php
                                $mCheckin = $memberCheckinsByStaffId[(int) $memberAssignment->staff_id] ?? null;
                                $mStatus = $mCheckin?->attendance_status_enum ?? \App\Enums\StaffAttendanceStatus::Unconfirmed;
                            @endphp
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-[11px] font-bold bg-slate-800 text-slate-200 border border-slate-700">
                                <span>{{ $mStatus->icon() }}</span>
                                <span>{{ $memberAssignment->staff?->name }}</span>
                                @if($memberAssignment->isLeader())
                                    <span class="text-[9px] text-amber-300">班長</span>
                                @endif
                                @if($memberAssignment->isDayOf())
                                    <span class="text-[9px] text-emerald-300">当日</span>
                                @elseif($memberAssignment->isFixed() && ! $ledSection->isHeadquarters())
                                    <span class="text-[9px] text-amber-300">固定</span>
                                @endif
                            </span>
                        @empty
                            <span class="text-[11px] text-slate-500">メンバー未設定</span>
                        @endforelse

                        @foreach($incomingDispatches as $dispatch)
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-[11px] font-bold bg-indigo-950/90 text-indigo-200 border border-indigo-600/50">
                                <span>🚐 応援({{ $dispatch->sourceSection?->name ?? '本部' }}):</span>
                                <span>{{ $dispatch->staff?->name }}</span>
                            </span>
                        @endforeach
                    </div>
                </div>

                <!-- 管轄する子班・主担当一覧（親班長コンソール用） -->
                @if($childSections->isNotEmpty())
                    <div class="space-y-2">
                        <h3 class="text-xs font-bold text-amber-200 flex items-center space-x-1">
                            <span>🗂️</span>
                            <span>管轄する子班・主担当（全 {{ $childSections->count() }} 件）</span>
                        </h3>
                        <div class="space-y-2">
                            @foreach($childSections as $childSection)
                                @php
                                    $childTasks = $tasksBySectionId[(int) $childSection->section_id] ?? collect();
                                @endphp
                                <div class="p-3 rounded-xl bg-slate-900/95 border border-slate-800 text-xs space-y-1.5">
                                    <div class="flex items-center justify-between gap-2">
                                        <div class="font-bold text-white flex items-center gap-1.5">
                                            <span>{{ $childSection->icon ?: '📋' }}</span>
                                            <span>{{ $childSection->name }}</span>
                                        </div>
                                        <span class="font-mono text-[10px] text-slate-400">
                                            タスク {{ $childTasks->count() }}件 / メンバー {{ $childSection->staffAssignmentsForDate($targetDateStr)->count() }}名
                                        </span>
                                    </div>
                                    <div class="flex items-center justify-between gap-2 text-[11px] text-slate-400">
                                        <span>
                                            主担当:
                                            <strong class="text-slate-200">{{ $childSection->leaderNamesLabel($targetDateStr) ?: '未設定' }}</strong>
                                        </span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    @if($pendingChildRequests->isNotEmpty())
                        <div class="space-y-1.5">
                            <div class="text-[11px] font-bold text-rose-300">⚠️ 管轄子班からの未対応要請</div>
                            @foreach($pendingChildRequests as $childReq)
                                <div class="flex items-center justify-between gap-2 text-[11px] bg-rose-950/40 px-2.5 py-1.5 rounded-lg border border-rose-800/60">
                                    <span class="text-rose-100">
                                        [{{ $childReq->section?->name }}] {{ $childReq->presenter()->typeLabel() }}:
                                        {{ $childReq->request_type === 'equipment' ? $childReq->equipment_name . ' × ' . $childReq->requested_count : '応援 +' . $childReq->requested_count . '名' }}
                                        @if($childReq->reason)
                                            <span class="text-rose-200/80">（{{ $childReq->reason }}）</span>
                                        @endif
                                    </span>
                                    <span class="shrink-0 px-2 py-0.5 rounded bg-amber-900 text-amber-200 font-bold text-[10px]">
                                        {{ $childReq->presenter()->statusLabel() }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                @endif

                @if(! $canOperateLedSection)
                    <div class="p-3 rounded-xl bg-slate-950/70 border border-amber-500/30 text-[11px] text-amber-200/90 flex items-start gap-2 leading-relaxed">
                        <span class="shrink-0">👀</span>
                        <span>
                            @if($activeTimetable?->target_date)
                                {{ $activeTimetable->target_date->format('n月j日') }}の運行日当日までは閲覧専用です。本部への人員応援・機材申請は当日から行えます。
                            @else
                                運行日当日までは閲覧専用です。本部への人員応援・機材申請は当日から行えます。
                            @endif
                        </span>
                    </div>
                @endif

                <!-- 1. 班の予定タスク（読み取り専用） -->
                <div class="space-y-2">
                    <h3 class="text-xs font-bold text-amber-200 flex items-center space-x-1">
                        <span>📋</span>
                        <span>班の予定タスク（全 {{ $ledSectionTasks->count() }} 件）</span>
                    </h3>
                    @if($ledSectionTasks->isEmpty())
                        <div class="p-4 rounded-xl bg-slate-950/60 border border-slate-800 text-center text-xs text-slate-400">
                            この担当班に登録されたタスクはありません。
                        </div>
                    @else
                        <div class="space-y-2 max-h-80 overflow-y-auto pr-1">
                            @foreach($ledSectionTasks as $sectionTask)
                                <div class="p-3 rounded-xl bg-slate-900/95 border border-slate-800 space-y-1.5 text-xs">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="min-w-0">
                                            <div class="font-mono text-amber-300 font-bold text-[11px]">
                                                {{ $activeTimetable?->target_date ? $sectionTask->presenter()->timeRangeForDate($activeTimetable->target_date) : $sectionTask->presenter()->timeRange() }}
                                            </div>
                                            <div class="font-bold text-white break-words mt-0.5">{{ $sectionTask->title }}</div>
                                        </div>
                                        @if($sectionTask->taskGroup && $sectionTask->taskGroup->name !== $ledSection->name)
                                            <span class="shrink-0 text-[10px] px-2 py-0.5 rounded font-bold bg-slate-800 text-slate-200 border border-slate-700">
                                                {{ $sectionTask->presenter()->groupIconLabel() }} {{ $sectionTask->presenter()->groupNameLabel() }}
                                            </span>
                                        @endif
                                    </div>
                                    @if($sectionTask->location || $sectionTask->content)
                                        <div class="text-[11px] text-slate-400 space-y-0.5">
                                            @if($sectionTask->location)
                                                <div>📍 {{ $sectionTask->location }}</div>
                                            @endif
                                            @if($sectionTask->content)
                                                <div class="text-slate-300 whitespace-pre-line">{{ $sectionTask->content }}</div>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                @if($canOperateLedSection)
                    <!-- 2. 管理者（本部）への要請・申請 -->
                    <div class="pt-2 border-t border-amber-500/30 space-y-2.5" data-leader-req-group="{{ $ledSection->id }}">
                        <div class="grid grid-cols-2 gap-1.5">
                            <button type="button"
                                    data-leader-req-tab="staffing"
                                    data-section-id="{{ $ledSection->id }}"
                                    class="leaderReqTabBtn py-1.5 px-2.5 rounded-xl text-xs font-bold border transition cursor-pointer bg-amber-500/20 text-amber-200 border-amber-500/50">
                                🙋 人員応援要請
                            </button>
                            <button type="button"
                                    data-leader-req-tab="equipment"
                                    data-section-id="{{ $ledSection->id }}"
                                    class="leaderReqTabBtn py-1.5 px-2.5 rounded-xl text-xs font-bold border transition cursor-pointer bg-slate-900/90 text-slate-400 border-slate-800 hover:text-sky-200">
                                🧰 必要機材申請
                            </button>
                        </div>

                        <!-- 人員応援要請フォーム（班単位） -->
                        <form action="{{ route('staff.myshift.section-requests.store', ['token' => $staff->access_token, 'editionSection' => $ledSection->id], false) }}"
                              method="POST"
                              data-async-section-request
                              data-leader-req-panel="staffing"
                              data-section-id="{{ $ledSection->id }}"
                              class="p-3.5 rounded-xl bg-slate-900/95 border border-slate-800 space-y-2.5">
                            @csrf
                            <input type="hidden" name="target_date" value="{{ $targetDateStr }}">
                            <input type="hidden" name="request_type" value="staffing">
                            <div class="text-xs font-bold text-amber-300">🙋 人員不足時の本部への応援要請（班全体）</div>
                            <div class="flex items-center gap-2">
                                <input type="number" name="requested_count" value="1" min="1" max="50" required
                                       class="w-20 px-2.5 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white" placeholder="人数">
                                <span class="text-xs text-slate-400">名応援要請</span>
                            </div>
                            <input type="text" name="reason" placeholder="理由（例: 欠員発生・混雑対応のため）"
                                   class="w-full px-2.5 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white">
                            <button type="submit" class="w-full py-2 bg-amber-500 hover:bg-amber-400 text-slate-950 rounded-xl text-xs font-bold transition cursor-pointer">
                                本部へ応援を要請する
                            </button>
                        </form>

                        <!-- 必要機材の申請フォーム -->
                        <form action="{{ route('staff.myshift.section-requests.store', ['token' => $staff->access_token, 'editionSection' => $ledSection->id], false) }}"
                              method="POST"
                              data-async-section-request
                              data-leader-req-panel="equipment"
                              data-section-id="{{ $ledSection->id }}"
                              class="hidden p-3.5 rounded-xl bg-slate-900/95 border border-slate-800 space-y-2.5">
                            @csrf
                            <input type="hidden" name="target_date" value="{{ $targetDateStr }}">
                            <input type="hidden" name="request_type" value="equipment">
                            <div class="text-xs font-bold text-sky-300">🧰 必要機材の申請</div>
                            <input type="text" name="equipment_name" required placeholder="機材名（例: カラーコーン、台車、給水タンク）"
                                   class="w-full px-2.5 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white">
                            <div class="flex items-center gap-2">
                                <input type="number" name="requested_count" value="1" min="1" max="100" required
                                       class="w-20 px-2.5 py-1.5 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white" placeholder="数量">
                                <span class="text-xs text-slate-400">個 / 台</span>
                            </div>
                            <input type="text" name="reason" placeholder="受け渡し場所・用途メモ"
                                   class="w-full px-2.5 py-2 rounded-lg bg-slate-950 border border-slate-700 text-xs text-white">
                            <button type="submit" class="w-full py-2 bg-sky-500 hover:bg-sky-400 text-slate-950 rounded-xl text-xs font-bold transition cursor-pointer">
                                管理者へ機材を申請する
                            </button>
                        </form>
                    </div>
                @endif

                <!-- 送信済み要請・申請ステータス -->
                @if($ownRequests->isNotEmpty())
                    <div class="pt-2 border-t border-amber-500/30 space-y-1.5">
                        <div class="text-[11px] font-bold text-slate-300">📨 管理者への要請・申請状況</div>
                        @foreach($ownRequests->take(8) as $req)
                            <div class="flex items-center justify-between gap-2 text-[11px] bg-slate-900/80 px-2.5 py-1.5 rounded-lg border border-slate-800">
                                <div class="min-w-0">
                                    <span class="font-bold text-amber-300">[{{ $req->presenter()->typeLabel() }}]</span>
                                    <span class="text-slate-200">
                                        {{ $req->request_type === 'equipment' ? $req->equipment_name . ' × ' . $req->requested_count : '応援 +' . $req->requested_count . '名' }}
                                    </span>
                                    @if($req->reason)
                                        <span class="text-slate-400">({{ $req->reason }})</span>
                                    @endif
                                </div>
                                <span class="shrink-0 px-2 py-0.5 rounded font-bold text-[10px] {{ $req->status === 'resolved' ? 'bg-emerald-900 text-emerald-300' : ($req->status === 'approved' ? 'bg-sky-900 text-sky-300' : 'bg-amber-900 text-amber-200') }}">
                                    {{ $req->presenter()->statusLabel() }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        @endforeach
    </section>
@endif
