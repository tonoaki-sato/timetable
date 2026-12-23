<div id="tab-panel-planning" class="js-tab-panel space-y-4">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
        {{-- 左: 未配置スタッフパレット（計画配置・検索・属性フィルタ） --}}
        <div class="lg:col-span-4 rounded-xl border border-slate-200 bg-white shadow-xs overflow-hidden">
            <div class="border-b border-slate-100 bg-slate-50 px-4 py-3 space-y-2">
                <div class="flex items-center justify-between">
                    <h2 class="text-xs font-bold text-slate-900">未配置スタッフ（{{ $unassignedStaffCount }}名）</h2>
                    <span class="text-[10px] text-slate-500">班を選んで即配置</span>
                </div>
                <input id="unassigned-staff-search"
                       type="search"
                       placeholder="氏名・フリガナ・所属で検索..."
                       class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-800 focus:border-indigo-500 focus:outline-none">
                <div class="flex flex-wrap gap-1">
                    <button type="button" data-attr-filter="all"
                            class="js-unassigned-attr-btn px-2 py-0.5 rounded-md text-[10px] font-bold border bg-indigo-600 text-white border-indigo-600 cursor-pointer">
                        すべて
                    </button>
                    @foreach($staffAttributeOptions as $attrVal => $attrLabel)
                        <button type="button" data-attr-filter="{{ $attrVal }}"
                                class="js-unassigned-attr-btn px-2 py-0.5 rounded-md text-[10px] font-bold border bg-white text-slate-600 border-slate-300 hover:bg-indigo-50 cursor-pointer">
                            {{ $attrLabel }}
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="max-h-[620px] divide-y divide-slate-100 overflow-y-auto">
                @forelse($unassignedStaff as $staff)
                    <div class="js-unassigned-staff-item p-3 space-y-2 hover:bg-slate-50/70"
                         data-staff-attribute="{{ $staff->staff_attribute_enum->value }}"
                         data-search-text="{{ mb_strtolower($staff->name.' '.$staff->kana.' '.$staff->affiliation) }}">
                        <div class="flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <div class="text-xs font-bold text-slate-900 truncate flex items-center gap-1.5">
                                    <span>{{ $staff->name }}</span>
                                    <span class="rounded px-1 py-0.2 text-[9px] font-bold {{ $staff->presenter()->attributeBadgeClasses() }}">
                                        {{ $staff->presenter()->attributeLabel() }}
                                    </span>
                                    @if($staff->registered_via === 'self')
                                        <span class="rounded bg-emerald-50 border border-emerald-200 px-1 py-0.2 text-[9px] font-bold text-emerald-700">セルフ</span>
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
                                        <input type="hidden" name="role" value="member">
                                        <input type="hidden" name="is_day_of" value="0">
                                        <input type="hidden" name="is_fixed" value="0">
                                        <input type="hidden" name="redirect_tab" value="planning">
                                        <input type="hidden" name="redirect_date" value="{{ ($allDatesScope ?? false) ? 'all' : $targetDateStr }}">
                                        <button type="submit"
                                                class="shrink-0 rounded-lg border border-emerald-300 bg-emerald-50 px-2 py-1 text-[10px] font-bold text-emerald-800 hover:bg-emerald-600 hover:text-white transition cursor-pointer">
                                            本部へ
                                        </button>
                                    </form>
                                @endif
                            @endcan
                        </div>

                        @can('update', App\Models\EditionSection::class)
                            @if($editionSections->isNotEmpty())
                                <form method="POST" action="{{ route('assignments.section-staff.store') }}" class="flex flex-wrap items-center gap-1.5">
                                    @csrf
                                    <input type="hidden" name="festival_edition_id" value="{{ $edition->id }}">
                                    <input type="hidden" name="staff_id" value="{{ $staff->id }}">
                                    <input type="hidden" name="is_day_of" value="0">
                                    <input type="hidden" name="redirect_tab" value="planning">
                                    <input type="hidden" name="redirect_date" value="{{ ($allDatesScope ?? false) ? 'all' : $targetDateStr }}">
                                    <select name="edition_section_id" required
                                            class="min-w-0 flex-1 rounded-lg border border-slate-300 bg-white px-2 py-1 text-[11px] text-slate-800">
                                        @foreach($editionSections as $el)
                                            <option value="{{ $el->id }}">{{ $el->presenter()->iconLabel() }} {{ $el->name }}</option>
                                        @endforeach
                                    </select>
                                    <select name="role" class="rounded-lg border border-slate-300 bg-white px-1.5 py-1 text-[10px] text-slate-800">
                                        <option value="member">メンバー</option>
                                        <option value="leader">班長</option>
                                    </select>
                                    <select name="target_date" class="rounded-lg border border-slate-300 bg-white px-1.5 py-1 text-[10px] text-slate-800">
                                        <option value="">全日程</option>
                                        <option value="{{ $targetDateStr }}">{{ $targetDate->format('n/j') }}のみ</option>
                                    </select>
                                    <button type="submit"
                                            class="rounded-lg bg-indigo-600 px-2.5 py-1 text-[10px] font-bold text-white hover:bg-indigo-700 cursor-pointer">
                                        配置
                                    </button>
                                </form>
                            @endif
                        @endcan
                    </div>
                @empty
                    <div class="p-6 text-center text-xs text-slate-400">
                        全スタッフが班に配置されています。
                    </div>
                @endforelse
            </div>
        </div>

        {{-- 右: 担当班カード一覧（親班→子班ツリー順） --}}
        <div class="lg:col-span-8 space-y-3">
            @php
                $editionSectionBySectionId = $editionSections->keyBy('section_id');
                $sectionIdsInView = $editionSections->pluck('section_id')->map(static fn ($id): int => (int) $id)->all();
                $childrenByParentSectionId = [];
                foreach ($editionSections as $cItem) {
                    $pId = $cItem->section?->parent_section_id;
                    if ($pId !== null && in_array((int) $pId, $sectionIdsInView, true)) {
                        $childrenByParentSectionId[(int) $pId][] = $cItem;
                    }
                }
            @endphp

            @forelse($editionSections as $el)
                @php
                    $dayAssignments = $dayAssignmentsBySectionId[$el->id] ?? collect();
                    $leaders = $dayAssignments->filter(static fn ($a): bool => $a->isLeader())->values();
                    $members = $dayAssignments->filter(static fn ($a): bool => $a->isMember())->values();
                    $isHq = $el->isHeadquarters();
                    $parentMasterId = $el->section?->parent_section_id;
                    $isChildRow = $parentMasterId !== null && in_array((int) $parentMasterId, $sectionIdsInView, true);
                    $parentEl = $isChildRow ? $editionSectionBySectionId->get((int) $parentMasterId) : null;
                    $childEls = collect($childrenByParentSectionId[(int) $el->section_id] ?? []);
                    $payloadJson = json_encode($el->presenter()->toModalPayload($childEls, $parentEl), JSON_UNESCAPED_UNICODE);
                    $summary = $sectionTaskSummaries[$el->id] ?? ['tasks_count' => 0, 'time_summary' => null, 'max_required_people' => null, 'is_shortage' => false];
                    $totalCount = $dayAssignments->count();
                @endphp
                <div class="rounded-xl border {{ $isHq ? 'border-emerald-200 bg-emerald-50/15' : ($isChildRow ? 'border-slate-200 bg-slate-50/30 ml-4' : 'border-slate-200 bg-white') }} shadow-xs overflow-hidden">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b {{ $isHq ? 'border-emerald-100 bg-emerald-50/60' : 'border-slate-100 bg-slate-50/80' }} px-4 py-2.5">
                        <div class="min-w-0 space-y-0.5">
                            <div class="flex flex-wrap items-center gap-1.5">
                                @if($isChildRow)
                                    <span class="text-slate-400 font-mono text-xs select-none">└</span>
                                @endif
                                <span>{{ $el->presenter()->iconLabel() }}</span>
                                <span class="text-xs font-bold text-slate-900">{{ $el->name }}</span>
                                @if($isHq)
                                    <span class="rounded bg-emerald-600 px-1.5 py-0.5 text-[9px] font-bold text-white">本部・流動プール</span>
                                @endif
                                <span class="rounded border px-1.5 py-0.2 text-[9px] font-bold {{ $el->presenter()->sectionTypeBadgeClasses() }}">
                                    {{ $el->presenter()->sectionTypeShortLabel() }}
                                </span>
                                @if($el->meeting_point)
                                    <span class="rounded bg-white border border-slate-200 px-1.5 py-0.2 text-[10px] text-slate-600">
                                        📍 {{ $el->meeting_point }}
                                    </span>
                                @endif
                            </div>
                            <div class="flex flex-wrap items-center gap-2 text-[10px] text-slate-500">
                                @if($summary['tasks_count'] > 0)
                                    <span class="font-mono">
                                        タスク {{ $summary['tasks_count'] }}件{{ $summary['time_summary'] ? "（{$summary['time_summary']}）" : '' }}
                                    </span>
                                @endif
                                @if($summary['max_required_people'] !== null)
                                    <span class="font-bold font-mono {{ $summary['is_shortage'] ? 'text-rose-700' : 'text-emerald-700' }}">
                                        配置 {{ $totalCount }}名 / 目安最大 {{ $summary['max_required_people'] }}名{{ $summary['is_shortage'] ? '（不足）' : '' }}
                                    </span>
                                @else
                                    <span class="font-mono">配置 {{ $totalCount }}名</span>
                                @endif
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-1 shrink-0">
                            <a href="{{ route('assignments.section-roll-call-pdf', ['editionSection' => $el->id, 'date' => $targetDateStr]) }}"
                               class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2 py-1 text-[10px] font-bold text-slate-700 hover:bg-indigo-50 hover:text-indigo-700 hover:border-indigo-200 transition"
                               title="この班の点呼表PDFをダウンロード">
                                <span>📄</span>
                                <span>点呼表</span>
                            </a>
                            @can('update', $el)
                                <button type="button"
                                        class="js-btn-edit-section inline-flex items-center gap-1 rounded-lg border border-amber-200 bg-amber-50 px-2 py-1 text-[10px] font-bold text-amber-700 hover:bg-amber-100 transition cursor-pointer"
                                        data-esection="{{ $payloadJson }}">
                                    <span>✏️</span>
                                    <span>班設定</span>
                                </button>
                            @endcan
                            @can('delete', $el)
                                <button type="button"
                                        class="js-btn-delete-section inline-flex items-center gap-1 rounded-lg border border-red-200 bg-red-50 px-2 py-1 text-[10px] font-bold text-red-600 hover:bg-red-100 transition cursor-pointer"
                                        data-esection="{{ $payloadJson }}">
                                    <span>🗑️</span>
                                    <span>解除</span>
                                </button>
                            @endcan
                        </div>
                    </div>

                    <div class="p-3.5 space-y-2.5 text-xs">
                        {{-- 班長 / 主担当枠 --}}
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="text-[11px] font-bold text-slate-500 w-16 shrink-0">{{ $el->presenter()->leadRoleIcon() }} {{ $el->leadRoleLabel() }}</span>
                            @forelse($leaders as $leaderAssignment)
                                <div class="inline-flex items-center gap-1 rounded-lg border border-amber-300 bg-amber-50 px-2 py-0.5 text-[11px] font-bold text-amber-900">
                                    <span>{{ $leaderAssignment->staff?->name }}</span>
                                    @if($leaderAssignment->target_date)
                                        <span class="text-[9px] text-amber-700">({{ $leaderAssignment->target_date->format('n/j') }})</span>
                                    @endif
                                    @can('update', App\Models\EditionSection::class)
                                        <form method="POST"
                                              action="{{ route('assignments.section-staff.destroy', $leaderAssignment) }}"
                                              class="inline js-confirm-submit"
                                              data-confirm-message="{{ $leaderAssignment->staff?->name }}さんを「{{ $el->name }}」の{{ $el->leadRoleLabel() }}から解除しますか？">
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="date" value="{{ ($allDatesScope ?? false) ? 'all' : $targetDateStr }}">
                                            <button type="submit" class="ml-0.5 text-amber-600 hover:text-rose-600 cursor-pointer" title="解除">×</button>
                                        </form>
                                    @endcan
                                </div>
                            @empty
                                <span class="text-[11px] text-slate-400">未設定</span>
                            @endforelse
                        </div>

                        {{-- メンバー枠 --}}
                        <div class="flex flex-wrap items-start gap-1.5">
                            <span class="text-[11px] font-bold text-slate-500 w-16 shrink-0 pt-0.5">👥 メンバー</span>
                            <div class="flex flex-wrap gap-1.5 flex-1">
                                @forelse($members as $assignment)
                                    @php
                                        $isAway = in_array((int) $assignment->staff_id, $activeDispatchedStaffIds, true);
                                    @endphp
                                    <div class="inline-flex items-center gap-1 rounded-lg border px-2 py-0.5 text-[11px] {{ $isAway ? 'border-orange-300 bg-orange-50 text-orange-800' : 'border-slate-200 bg-white text-slate-800' }}">
                                        <span class="font-bold">{{ $assignment->staff?->name }}</span>
                                        @if($assignment->isDayOf())
                                            <span class="rounded border border-emerald-200 bg-emerald-50 px-1 py-0.2 text-[9px] font-bold text-emerald-700">当日</span>
                                        @endif
                                        @if($assignment->target_date && ! $assignment->isDayOf())
                                            <span class="rounded border border-slate-200 bg-slate-50 px-1 py-0.2 text-[9px] text-slate-500">{{ $assignment->target_date->format('n/j') }}</span>
                                        @endif

                                        @if($isHq)
                                            <span class="rounded border border-sky-200 bg-sky-50 px-1 py-0.2 text-[9px] font-bold text-sky-700">流動</span>
                                        @else
                                            @can('update', App\Models\EditionSection::class)
                                                <form method="POST" action="{{ route('assignments.section-staff.update', $assignment) }}" class="inline">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="is_fixed" value="{{ $assignment->isFixed() ? '0' : '1' }}">
                                                    <input type="hidden" name="date" value="{{ ($allDatesScope ?? false) ? 'all' : $targetDateStr }}">
                                                    <button type="submit"
                                                            class="rounded border px-1 py-0.2 text-[9px] font-bold cursor-pointer {{ $assignment->isFixed() ? 'bg-amber-50 text-amber-800 border-amber-200' : 'bg-sky-50 text-sky-700 border-sky-200' }}"
                                                            title="クリックして流動可/専任固定を切替">
                                                        {{ $assignment->isFixed() ? '固定' : '流動' }}
                                                    </button>
                                                </form>
                                            @else
                                                <span class="rounded border px-1 py-0.2 text-[9px] font-bold {{ $assignment->isFixed() ? 'bg-amber-50 text-amber-800 border-amber-200' : 'bg-sky-50 text-sky-700 border-sky-200' }}">
                                                    {{ $assignment->isFixed() ? '固定' : '流動' }}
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
                                                <input type="hidden" name="date" value="{{ ($allDatesScope ?? false) ? 'all' : $targetDateStr }}">
                                                <button type="submit" class="ml-0.5 text-slate-400 hover:text-rose-600 cursor-pointer" title="解除">×</button>
                                            </form>
                                        @endcan
                                    </div>
                                @empty
                                    <span class="text-[11px] text-slate-400">未配置</span>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <x-ui.empty-state
                    icon="🏷️"
                    title="この開催回次の担当班がまだ編成されていません"
                    description="右上の「班を追加」または「過去回次コピー」から担当班を編成してください。" />
            @endforelse
        </div>
    </div>
</div>
