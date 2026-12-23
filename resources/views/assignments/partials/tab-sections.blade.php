<div id="tab-panel-sections" class="js-tab-panel space-y-4">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
        {{-- 左: 未配置スタッフ（飛び込み当日配置・計画配置クイック操作） --}}
        <div class="lg:col-span-4 rounded-xl border border-slate-200 bg-white shadow-xs overflow-hidden">
            <div class="border-b border-slate-100 bg-slate-50 px-4 py-3 space-y-2">
                <div class="flex items-center justify-between">
                    <h2 class="text-xs font-bold text-slate-900">未配置スタッフ（{{ $unassignedStaffCount }}名）</h2>
                    <span class="text-[10px] text-slate-500">当日登録も即時配置可</span>
                </div>
                <input id="unassigned-staff-search"
                       type="text"
                       placeholder="氏名・フリガナ・所属で検索..."
                       class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-800 focus:border-indigo-500 focus:outline-none">
            </div>

            <div class="max-h-[560px] divide-y divide-slate-100 overflow-y-auto">
                @forelse($unassignedStaff as $staff)
                    <div class="js-unassigned-staff-item p-3 space-y-2 hover:bg-slate-50/70"
                         data-search-text="{{ mb_strtolower($staff->name.' '.$staff->kana.' '.$staff->affiliation) }}">
                        <div class="flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <div class="text-xs font-bold text-slate-900 truncate flex items-center gap-1.5">
                                    <span>{{ $staff->name }}</span>
                                    @if($staff->registered_via === 'self')
                                        <span class="rounded bg-emerald-50 border border-emerald-200 px-1 py-0.2 text-[9px] font-bold text-emerald-700">当日登録</span>
                                    @endif
                                </div>
                                @if($staff->affiliation)
                                    <div class="text-[10px] text-slate-500 truncate">{{ $staff->affiliation }}</div>
                                @endif
                            </div>

                            @can('update', App\Models\EditionSection::class)
                                @if($defaultHqSection)
                                    <form method="POST" action="{{ route('assignments.section-staff.store') }}">
                                        @csrf
                                        <input type="hidden" name="festival_edition_id" value="{{ $edition->id }}">
                                        <input type="hidden" name="edition_section_id" value="{{ $defaultHqSection->id }}">
                                        <input type="hidden" name="staff_id" value="{{ $staff->id }}">
                                        <input type="hidden" name="assignment_phase" value="day_of">
                                        <input type="hidden" name="mobility_type" value="flexible">
                                        <input type="hidden" name="target_date" value="{{ $targetDateStr }}">
                                        <button type="submit"
                                                class="shrink-0 rounded-lg border border-emerald-300 bg-emerald-50 px-2 py-1 text-[10px] font-bold text-emerald-800 hover:bg-emerald-600 hover:text-white transition cursor-pointer">
                                            本部当日配置
                                        </button>
                                    </form>
                                @endif
                            @endcan
                        </div>

                        @can('update', App\Models\EditionSection::class)
                            <form method="POST" action="{{ route('assignments.section-staff.store') }}" class="flex flex-wrap items-center gap-1.5">
                                @csrf
                                <input type="hidden" name="festival_edition_id" value="{{ $edition->id }}">
                                <input type="hidden" name="staff_id" value="{{ $staff->id }}">
                                <input type="hidden" name="redirect_date" value="{{ $targetDateStr }}">
                                <select name="edition_section_id" required
                                        class="min-w-0 flex-1 rounded-lg border border-slate-300 bg-white px-2 py-1 text-[11px] text-slate-800">
                                    @foreach($editionSections as $el)
                                        <option value="{{ $el->id }}">{{ $el->presenter()->iconLabel() }} {{ $el->name }}</option>
                                    @endforeach
                                </select>
                                <select name="assignment_phase" class="rounded-lg border border-slate-300 bg-white px-1.5 py-1 text-[10px] text-slate-800">
                                    <option value="planned">計画</option>
                                    <option value="day_of">当日</option>
                                </select>
                                <select name="mobility_type" class="rounded-lg border border-slate-300 bg-white px-1.5 py-1 text-[10px] text-slate-800">
                                    <option value="flexible">流動可</option>
                                    <option value="fixed">専任固定</option>
                                </select>
                                <button type="submit"
                                        class="rounded-lg bg-indigo-600 px-2 py-1 text-[10px] font-bold text-white hover:bg-indigo-700 cursor-pointer">
                                    配置
                                </button>
                            </form>
                        @endcan
                    </div>
                @empty
                    <div class="p-6 text-center text-xs text-slate-400">
                        全スタッフが班に配置されています。
                    </div>
                @endforelse
            </div>
        </div>

        {{-- 右: 各班の所属構成（班長 / 計画配置メンバー / 当日配置メンバー） --}}
        <div class="lg:col-span-8 grid grid-cols-1 md:grid-cols-2 gap-3">
            @foreach($editionSections as $el)
                @php
                    $dayMembers = $dayAssignmentsBySectionId[$el->id] ?? collect();
                    $isHq = $el->isHeadquarters();
                @endphp
                <div class="rounded-xl border {{ $isHq ? 'border-emerald-200 bg-emerald-50/20' : 'border-slate-200 bg-white' }} shadow-xs overflow-hidden">
                    <div class="flex items-center justify-between gap-2 border-b {{ $isHq ? 'border-emerald-100 bg-emerald-50/60' : 'border-slate-100 bg-slate-50/70' }} px-3.5 py-2.5">
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5">
                                <span>{{ $el->presenter()->iconLabel() }}</span>
                                <span class="text-xs font-bold text-slate-900 truncate">{{ $el->name }}</span>
                                @if($isHq)
                                    <span class="rounded bg-emerald-600 px-1.5 py-0.5 text-[9px] font-bold text-white">本部・流動プール</span>
                                @endif
                                <span class="rounded border px-1.5 py-0.2 text-[9px] font-bold {{ $el->presenter()->sectionTypeBadgeClasses() }}">
                                    {{ $el->presenter()->sectionTypeShortLabel() }}
                                </span>
                            </div>
                            <div class="mt-0.5 text-[11px] text-slate-600">
                                <span class="text-slate-400">{{ $el->leadRoleLabel() }}:</span>
                                <strong class="{{ $el->leadStaff ? 'text-indigo-700' : 'text-slate-400' }}">
                                    {{ $el->leadStaff?->name ?: '未設定' }}
                                </strong>
                            </div>
                        </div>
                        <span class="shrink-0 rounded-full bg-white border border-slate-200 px-2 py-0.5 text-[10px] font-mono font-bold text-slate-700">
                            {{ $dayMembers->count() + ($el->leadStaff ? 1 : 0) }}名
                        </span>
                    </div>

                    <div class="p-3 space-y-2">
                        <div class="flex flex-wrap gap-1.5">
                            @forelse($dayMembers as $assignment)
                                @php
                                    $isAway = in_array((int) $assignment->staff_id, $activeDispatchedStaffIds, true);
                                    $nextMobility = $assignment->isFixed() ? 'flexible' : 'fixed';
                                @endphp
                                <div class="inline-flex items-center gap-1 rounded-lg border px-2 py-1 text-[11px] {{ $isAway ? 'border-orange-300 bg-orange-50 text-orange-800' : 'border-slate-200 bg-white text-slate-800' }}">
                                    <span class="font-bold">{{ $assignment->staff?->name }}</span>
                                    <span class="rounded border px-1 py-0.2 text-[9px] font-bold {{ $assignment->assignment_phase_enum->badgeClasses() }}">
                                        {{ $assignment->assignment_phase_enum->shortLabel() }}
                                    </span>
                                    @if($isHq)
                                        <span class="rounded border px-1 py-0.2 text-[9px] font-bold bg-sky-50 text-sky-700 border-sky-200">流動</span>
                                    @else
                                        @can('update', App\Models\EditionSection::class)
                                            <form method="POST" action="{{ route('assignments.section-staff.update', $assignment) }}" class="inline">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="mobility_type" value="{{ $nextMobility }}">
                                                <input type="hidden" name="date" value="{{ $targetDateStr }}">
                                                <button type="submit"
                                                        class="rounded border px-1 py-0.2 text-[9px] font-bold cursor-pointer {{ $assignment->mobility_type_enum->badgeClasses() }}"
                                                        title="クリックして流動可/専任固定を切替">
                                                    {{ $assignment->mobility_type_enum->shortLabel() }}
                                                </button>
                                            </form>
                                        @else
                                            <span class="rounded border px-1 py-0.2 text-[9px] font-bold {{ $assignment->mobility_type_enum->badgeClasses() }}">
                                                {{ $assignment->mobility_type_enum->shortLabel() }}
                                            </span>
                                        @endcan
                                    @endif

                                    @if($isAway)
                                        <span class="text-[9px] font-bold text-orange-700">(応援中)</span>
                                    @endif

                                    @can('update', App\Models\EditionSection::class)
                                        <form method="POST"
                                              action="{{ route('assignments.section-staff.destroy', $assignment) }}"
                                              class="inline js-confirm-submit"
                                              data-confirm-message="{{ $assignment->staff?->name }}さんを「{{ $el->name }}」から解除しますか？">
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="date" value="{{ $targetDateStr }}">
                                            <button type="submit" class="ml-0.5 text-slate-400 hover:text-rose-600 cursor-pointer" title="解除">×</button>
                                        </form>
                                    @endcan
                                </div>
                            @empty
                                <span class="text-[11px] text-slate-400">所属メンバー未配置</span>
                            @endforelse
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
