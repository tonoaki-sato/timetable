<div id="tab-panel-dispatch" class="js-tab-panel space-y-4">
    {{-- 現場からの増員要請 --}}
    @if($pendingStaffingRequests->isNotEmpty())
        <div class="rounded-xl border border-rose-200 bg-rose-50/60 p-4 space-y-2">
            <h2 class="text-xs font-bold text-rose-900">🚨 未対応の増員要請（{{ $pendingStaffingRequests->count() }}件）</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                @foreach($pendingStaffingRequests as $req)
                    <div class="flex items-center justify-between gap-2 rounded-lg border border-rose-200 bg-white px-3 py-2 text-xs">
                        <div>
                            <div class="font-bold text-slate-900">{{ $req->section?->name }}（+{{ $req->requested_count }}名要請）</div>
                            @if($req->reason)
                                <div class="text-[11px] text-slate-500">{{ $req->reason }}</div>
                            @endif
                        </div>
                        <button type="button"
                                class="js-prefill-dispatch shrink-0 rounded-lg bg-rose-600 px-2.5 py-1 text-[11px] font-bold text-white hover:bg-rose-700 cursor-pointer"
                                data-target-section-id="{{ $req->section_id }}"
                                data-request-id="{{ $req->id }}"
                                data-section-name="{{ $req->section?->name }}">
                            対応する
                        </button>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
        {{-- 左: 応援候補（①本部待機 → ②空き時間のある他班メンバー）派遣元班ごとにフォーム分離 --}}
        <div class="lg:col-span-7 space-y-3">
            <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-xs">
                <div class="font-bold text-slate-900">🚐 応援派遣候補（第1候補: 本部待機 ／ 第2候補: 空き時間のある他班流動メンバー）</div>
                <p class="text-[11px] text-slate-500 mt-0.5">
                    ※専任固定（fixed）・班長・現在タスク稼働中のメンバーは応援候補から自動除外されます。
                </p>
            </div>

            @forelse($candidateSectionGroups as $sectionGroup)
                <form method="POST" action="{{ route('assignments.dispatches.store') }}"
                      class="rounded-xl border {{ $sectionGroup['is_headquarters'] ? 'border-emerald-200 bg-white' : 'border-sky-200 bg-white' }} shadow-xs overflow-hidden">
                    @csrf
                    <input type="hidden" name="festival_edition_id" value="{{ $edition->id }}">
                    <input type="hidden" name="target_date" value="{{ $targetDateStr }}">
                    <input type="hidden" name="source_section_id" value="{{ $sectionGroup['section_id'] }}">
                    <input type="hidden" name="section_request_id" class="js-dispatch-section-request-id" value="">

                    <div class="flex items-center justify-between gap-2 border-b px-4 py-2.5 {{ $sectionGroup['is_headquarters'] ? 'bg-emerald-50/70 border-emerald-100' : 'bg-sky-50/70 border-sky-100' }}">
                        <div class="flex items-center gap-1.5 text-xs font-bold text-slate-900">
                            <span>{{ $sectionGroup['section_icon'] }}</span>
                            <span>派遣元: {{ $sectionGroup['section_name'] }}</span>
                            @if($sectionGroup['is_headquarters'])
                                <span class="rounded bg-emerald-600 px-1.5 py-0.5 text-[9px] text-white">第1候補（本部待機）</span>
                            @else
                                <span class="rounded bg-sky-600 px-1.5 py-0.5 text-[9px] text-white">第2候補（空き時間）</span>
                            @endif
                        </div>
                        <span class="text-[10px] font-mono font-bold text-slate-600">{{ count($sectionGroup['candidates']) }}名</span>
                    </div>

                    <div class="p-3.5 space-y-3">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            @foreach($sectionGroup['candidates'] as $candidate)
                                <label class="flex items-start gap-2 rounded-lg border border-slate-200 p-2 text-xs hover:bg-slate-50 cursor-pointer">
                                    <input type="checkbox" name="staff_ids[]" value="{{ $candidate->staff->id }}"
                                           class="mt-0.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                    <div class="min-w-0">
                                        <div class="font-bold text-slate-900 flex items-center gap-1">
                                            <span>{{ $candidate->staff->name }}</span>
                                            <span class="rounded border px-1 py-0.2 text-[9px] font-bold bg-slate-50 border-slate-200 text-slate-600">
                                                {{ $candidate->assignmentPhaseLabel }}
                                            </span>
                                        </div>
                                        <div class="text-[10px] text-slate-500">
                                            @if($candidate->freeUntilHi)
                                                {{ $candidate->freeUntilHi }}まで空き（{{ $candidate->nextTaskLabel }}）
                                            @else
                                                終日空き（次タスクなし）
                                            @endif
                                        </div>
                                    </div>
                                </label>
                            @endforeach
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 pt-2 border-t border-slate-100">
                            <select name="target_section_id" required
                                    class="js-dispatch-target-section rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-800">
                                <option value="">応援先班を選択...</option>
                                @foreach($targetDispatchSections as $tl)
                                    @if((int) $tl->section_id !== (int) $sectionGroup['section_id'])
                                        <option value="{{ $tl->section_id }}">{{ $tl->presenter()->iconLabel() }} {{ $tl->name }}</option>
                                    @endif
                                @endforeach
                            </select>

                            <select name="target_task_group_id"
                                    class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-800">
                                <option value="">タスクグループ（任意）</option>
                                @foreach($taskGroups as $tg)
                                    <option value="{{ $tg->id }}">{{ $tg->presenter()->iconLabel() }} {{ $tg->name }}</option>
                                @endforeach
                            </select>

                            <button type="submit"
                                    class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-indigo-700 cursor-pointer">
                                チェックした人員を派遣
                            </button>
                        </div>

                        <input type="text" name="notes" placeholder="連絡メモ（任意）"
                               class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-800">
                    </div>
                </form>
            @empty
                <div class="rounded-xl border border-slate-200 bg-white p-6 text-center text-xs text-slate-400">
                    現在一時応援派遣できる待機・空き時間メンバーがいません。
                </div>
            @endforelse
        </div>

        {{-- 右: 現在派遣中一覧・帰任操作・履歴 --}}
        <div class="lg:col-span-5 space-y-3">
            <div class="rounded-xl border border-slate-200 bg-white shadow-xs overflow-hidden">
                <div class="border-b border-slate-100 bg-slate-50 px-4 py-2.5 flex items-center justify-between">
                    <h3 class="text-xs font-bold text-slate-900">現在応援派遣中（{{ $activeDispatches->count() }}名）</h3>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse($activeDispatches as $dispatch)
                        <div class="flex items-center justify-between gap-2 p-3 text-xs">
                            <div class="space-y-0.5 min-w-0">
                                <div class="font-bold text-slate-900">{{ $dispatch->staff?->name }}</div>
                                <div class="text-[11px] text-slate-600">
                                    {{ $dispatch->sourceSection?->name ?? '本部' }} → <strong class="text-indigo-700">{{ $dispatch->targetSection?->name }}</strong>
                                    @if($dispatch->targetTaskGroup)
                                        <span class="text-slate-500">（{{ $dispatch->targetTaskGroup->name }}）</span>
                                    @endif
                                </div>
                                <div class="text-[10px] text-slate-400">
                                    派遣時刻: {{ $dispatch->dispatched_at?->format('H:i') }}
                                    @if($dispatch->notes)
                                        ／ {{ $dispatch->notes }}
                                    @endif
                                </div>
                            </div>
                            @can('update', App\Models\EditionSection::class)
                                <form method="POST" action="{{ route('assignments.dispatches.return', $dispatch) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit"
                                            class="shrink-0 rounded-lg border border-amber-300 bg-amber-50 px-2.5 py-1 text-[11px] font-bold text-amber-800 hover:bg-amber-600 hover:text-white transition cursor-pointer">
                                        帰任
                                    </button>
                                </form>
                            @endcan
                        </div>
                    @empty
                        <div class="p-6 text-center text-xs text-slate-400">
                            現在応援派遣中のメンバーはいません。
                        </div>
                    @endforelse
                </div>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white shadow-xs overflow-hidden">
                <div class="border-b border-slate-100 bg-slate-50 px-4 py-2.5">
                    <h3 class="text-xs font-bold text-slate-900">本日の派遣履歴（{{ $dispatchLogs->count() }}件）</h3>
                </div>
                <div class="max-h-64 divide-y divide-slate-100 overflow-y-auto text-[11px]">
                    @forelse($dispatchLogs as $log)
                        <div class="px-3.5 py-2 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <span class="font-bold text-slate-800">{{ $log->staff?->name }}</span>
                                <span class="text-slate-500">
                                    {{ $log->sourceSection?->name ?? '本部' }} → {{ $log->targetSection?->name }}
                                </span>
                            </div>
                            <span class="shrink-0 font-mono text-[10px] {{ $log->isDispatched() ? 'text-orange-700 font-bold' : 'text-slate-400' }}">
                                {{ $log->dispatched_at?->format('H:i') }}〜{{ $log->returned_at?->format('H:i') ?? '派遣中' }}
                            </span>
                        </div>
                    @empty
                        <div class="p-4 text-center text-slate-400">履歴はありません。</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
