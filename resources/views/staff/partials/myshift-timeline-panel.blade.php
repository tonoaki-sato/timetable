<!-- ========================================== -->
<!-- パネル1: マイシフト（所属班タイムライン）   -->
<!-- ========================================== -->
<section id="myshiftModePanel" data-main-panel="shift" class="space-y-3.5">

    @if($isBeforeOperationDayActiveTimetable || ($showAllTimetables && $allTimetablesReadOnly))
        <div id="myshiftReadOnlyBanner"
             class="p-3.5 rounded-2xl bg-slate-900/95 border border-indigo-500/40 text-xs text-slate-200 flex items-start gap-2.5 shadow-sm">
            <span class="text-base shrink-0 leading-none mt-0.5">👀</span>
            <div class="space-y-0.5 leading-relaxed">
                <div class="font-bold text-indigo-300">運行日当日までは閲覧専用です</div>
                <p class="text-slate-400">
                    @if($activeTimetable?->target_date)
                        運行予定・所属班・スケジュールを事前に確認できます。{{ $activeTimetable->target_date->format('n月j日') }}の運行日当日から、現場到着の受付・班長要請が可能になります。
                    @else
                        運行予定・所属班・スケジュールを事前に確認できます。運行日当日から現場到着の受付・班長要請が可能になります。
                    @endif
                </p>
            </div>
        </div>
    @endif

    {{-- 本部からの一時応援派遣バナー --}}
    @if($activeDispatches->isNotEmpty())
        <div class="p-3.5 rounded-2xl bg-amber-950/70 border border-amber-500/50 text-xs text-amber-100 space-y-2 shadow-sm">
            <div class="font-bold text-amber-300 flex items-center gap-1.5">
                <span>🚐</span>
                <span>本部応援・一時派遣中（{{ $activeDispatches->count() }}件）</span>
            </div>
            @foreach($activeDispatches as $dispatch)
                <div class="p-2.5 rounded-xl bg-slate-950/60 border border-amber-500/30 space-y-0.5">
                    <div class="font-bold text-white">
                        {{ $dispatch->sourceSection?->name ?? '本部' }} → {{ $dispatch->targetSection?->icon }} {{ $dispatch->targetSection?->name ?? '応援先' }}
                    </div>
                    <div class="text-[11px] text-amber-200/80">
                        派遣時刻: {{ $dispatch->dispatched_at?->format('H:i') }}
                        @if($dispatch->notes)
                            ／ メモ: {{ $dispatch->notes }}
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <!-- 運行日サマリー & 配置案内カード（集合場所・班長・受付状況） -->
    <div class="p-3.5 rounded-2xl bg-slate-900/90 border border-slate-800 space-y-2.5 shadow-sm">
        <div class="flex items-center justify-between gap-2">
            <div class="min-w-0">
                <div class="text-[11px] font-bold text-indigo-300 flex items-center gap-1.5">
                    <span>📅</span>
                    @if($showAllTimetables)
                        <span>全運行日表示</span>
                    @elseif($activeTimetable)
                        <span>
                            {{ $activeTimetable->target_date?->format('Y年n月j日') ?? '日付未設定' }}{{ $activeTimetable->presenter()->weekdayLabel() !== '' ? '（' . $activeTimetable->presenter()->weekdayLabel() . '）' : '' }}
                        </span>
                    @else
                        <span>担当スケジュール</span>
                    @endif
                </div>
                <h2 class="text-sm font-bold text-white truncate mt-0.5">
                    @if($showAllTimetables)
                        すべての運行日（{{ $timetableOptions->count() }}日程）
                    @elseif($activeTimetable)
                        {{ $activeTimetable->name }}
                    @else
                        所属班スケジュール
                    @endif
                </h2>
            </div>
            <div class="text-right shrink-0">
                <div class="text-xs font-mono font-bold text-slate-200">
                    全 <span class="text-indigo-400">{{ $totalTaskCount }}</span> 件
                </div>
                <div class="text-[10px] font-mono text-slate-400">
                    所属 {{ $affiliatedSections->count() }}班
                </div>
            </div>
        </div>

        @if(isset($myCheckin) && $myCheckin)
            <div class="flex items-center justify-between gap-2 rounded-xl border px-3 py-1.5 text-[11px] font-bold {{ $myCheckin->isCheckedIn() ? 'border-emerald-500/40 bg-emerald-950/60 text-emerald-200' : ($myCheckin->isAbsent() ? 'border-rose-500/40 bg-rose-950/60 text-rose-200' : 'border-slate-700 bg-slate-950/60 text-slate-300') }}">
                <span>
                    {{ $myCheckin->attendance_status_enum->icon() }} 本日の受付: {{ $myCheckin->attendance_status_enum->label() }}
                </span>
                @if($myCheckin->checked_in_at)
                    <span class="font-mono">{{ $myCheckin->checked_in_at->format('H:i') }}</span>
                @endif
            </div>
        @else
            <div class="flex items-center gap-1.5 rounded-xl border border-amber-500/30 bg-amber-950/40 px-3 py-1.5 text-[11px] font-bold text-amber-200">
                <span>⏳</span>
                <span>当日は必ず本部受付をお済ませください</span>
            </div>
        @endif

        @if($affiliatedSections->isNotEmpty())
            <div class="space-y-1.5 pt-0.5">
                @foreach($affiliatedSections as $section)
                    @php $leaderLabel = $section->leaderNamesLabel(); @endphp
                    <div class="flex flex-wrap items-center justify-between gap-1.5 px-2.5 py-1.5 rounded-xl bg-indigo-950/60 text-indigo-100 border border-indigo-700/40 text-[11px]">
                        <div class="flex flex-wrap items-center gap-1.5 min-w-0">
                            <span class="font-bold">{{ $section->icon ?: '📋' }} {{ $section->name }}</span>
                            @if($leaderLabel !== '')
                                <span class="text-[10px] text-amber-300/90">（{{ $section->leadRoleLabel() }}: {{ $leaderLabel }}）</span>
                            @endif
                        </div>
                        @if($section->meeting_point)
                            <span class="text-[10px] text-emerald-300 font-bold">📍 {{ $section->meeting_point }}</span>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif

        <div class="flex items-center justify-between pt-1 text-[11px] text-slate-400 border-t border-slate-800/80">
            <span class="font-bold text-slate-300">📋 所属班の業務タイムライン</span>
            <div class="flex items-center space-x-1.5" id="myshiftSyncStatus">
                <span class="inline-block w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                <span id="myshiftSyncText">リアルタイム同期中</span>
            </div>
        </div>
    </div>

    <!-- 担当班フィルター -->
    @if($tasks->isNotEmpty() && $sectionFilters->count() > 1)
        <div class="flex items-center gap-1.5 overflow-x-auto py-0.5">
            <button type="button"
                    data-section-filter="all"
                    class="myshiftSectionFilterBtn shrink-0 px-2.5 py-1 rounded-full text-[11px] font-bold border transition cursor-pointer bg-indigo-600 text-white border-indigo-400">
                すべて ({{ $totalTaskCount }})
            </button>
            @foreach($sectionFilters as $sectionFilter)
                <button type="button"
                        data-section-filter="{{ $sectionFilter->id }}"
                        class="myshiftSectionFilterBtn shrink-0 px-2.5 py-1 rounded-full text-[11px] font-bold border transition cursor-pointer bg-slate-900 text-slate-300 border-slate-700 hover:border-slate-600">
                    {{ $sectionFilter->icon }} {{ $sectionFilter->name }} ({{ $sectionFilter->taskCount }})
                </button>
            @endforeach
        </div>
    @endif

    @if($tasks->isEmpty())
        <div class="p-8 text-center bg-slate-900/60 rounded-2xl border border-slate-800/80 space-y-2">
            <span class="text-3xl block mb-1">⏳</span>
            <p class="text-sm font-bold text-slate-300">現在、所属班に登録されているタスクはありません</p>
            <p class="text-xs text-slate-500">
                担当班への固定配置や本部からの応援派遣が行われると、自動でこの画面に表示されます。
            </p>
            @if($ledSections->isNotEmpty())
                <p class="text-xs text-amber-300 pt-1">
                    ※ 上部の「👑 班長コンソール」タブから担当班全体の状況を確認できます。
                </p>
            @endif
        </div>
    @else
        <div id="myshiftFilteredEmpty" class="hidden p-6 text-center bg-slate-900/60 rounded-2xl border border-slate-800 space-y-2">
            <p class="text-xs font-bold text-slate-300">選択中の担当班に該当するタスクはありません</p>
            <button type="button" id="myshiftResetFiltersBtn"
                    class="px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-indigo-300 text-xs font-bold border border-slate-700 cursor-pointer transition">
                絞り込みを解除
            </button>
        </div>

        <div id="myshiftTimelineContainer" class="space-y-2.5">
            @foreach($groupedTasks as $dateLabel => $dateTasks)
                <div class="myshift-date-group space-y-2" data-date-group="{{ $loop->index }}">
                    @if($showAllTimetables || $groupedTasks->count() > 1)
                        <div class="pt-1">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-bold bg-slate-800/90 text-indigo-300 border border-slate-700">
                                📅 {{ $dateLabel }} {{ $dateTasks->first()?->getAttribute('context_timetable')?->name ? ' - ' . $dateTasks->first()->getAttribute('context_timetable')->name : '' }}
                            </span>
                        </div>
                    @endif

                    @foreach($dateTasks as $task)
                        @php
                            $editionSection = $task->getAttribute('context_edition_section');
                            $contextTimetable = $task->getAttribute('context_timetable');
                            $sectionLeadName = $editionSection?->leaderNamesLabel() ?? '';
                            $isCurrent = $currentTask !== null && $currentTask->id === $task->id;
                            $isNext = $nextTask !== null && $nextTask->id === $task->id;
                            $coMemberAssignments = $editionSection?->staffAssignmentsForDate($contextTimetable?->target_date) ?? collect();
                            $hasDetails = filled($task->content) || $coMemberAssignments->isNotEmpty();
                        @endphp
                        <div data-task-card
                             data-task-id="{{ $task->id }}"
                             data-section-id="{{ $editionSection?->section_id ?? 'none' }}"
                             class="myshift-task-card rounded-xl border transition overflow-hidden {{ $isCurrent ? 'bg-gradient-to-r from-indigo-950/95 via-slate-900 to-indigo-950/85 border-2 border-indigo-400 shadow-lg shadow-indigo-950/60 ring-1 ring-indigo-400/40' : ($isNext ? 'bg-slate-900/95 border-sky-500/60 shadow-sm' : 'bg-slate-900 border-slate-800/90 hover:border-slate-700') }}">
                            <div class="p-3.5 space-y-2">
                                <!-- 上段: 時間帯・状態バッジ・詳細ボタン -->
                                <div class="flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-2 min-w-0 flex-wrap">
                                        <span class="font-mono text-xs font-bold shrink-0 {{ $isCurrent ? 'text-indigo-200' : ($isNext ? 'text-sky-300' : 'text-slate-300') }}">
                                            {{ $contextTimetable?->target_date ? $task->presenter()->timeRangeForDate($contextTimetable->target_date) : $task->presenter()->timeRange() }}
                                        </span>
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold border {{ $task->isRoutine() ? 'bg-teal-500/20 text-teal-200 border-teal-500/40' : 'bg-amber-500/20 text-amber-200 border-amber-500/40' }}">
                                            {{ $task->presenter()->taskTypeIcon() }} {{ $task->presenter()->taskTypeShortLabel() }}
                                        </span>
                                        @if($task->is_critical)
                                            <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-red-500/20 text-red-300 border border-red-500/40">
                                                🚨 最優先
                                            </span>
                                        @endif
                                    </div>

                                    <div class="flex items-center gap-1.5 shrink-0">
                                        @if($isCurrent)
                                            <span class="inline-flex items-center space-x-1 px-2 py-0.5 rounded-full text-[10px] font-black bg-indigo-500 text-white shadow-sm animate-pulse">
                                                <span>●</span><span>NOW 進行中</span>
                                            </span>
                                        @elseif($isNext)
                                            <span class="inline-flex items-center space-x-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-sky-500/20 text-sky-300 border border-sky-400/50">
                                                <span>NEXT 次の予定</span>
                                            </span>
                                        @endif

                                        @if($hasDetails)
                                            <button type="button"
                                                    class="taskDetailToggleBtn p-1 text-slate-400 hover:text-white hover:bg-slate-800 transition rounded-lg cursor-pointer"
                                                    aria-expanded="false"
                                                    aria-label="詳細を開く">
                                                <svg class="w-4 h-4 transform transition-transform duration-200" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                                </svg>
                                            </button>
                                        @endif
                                    </div>
                                </div>

                                <!-- 中段: タスク名 -->
                                <div class="text-sm font-bold leading-snug break-words {{ $isCurrent ? 'text-white' : ($isNext ? 'text-slate-100' : 'text-slate-200') }}">
                                    {{ $task->title }}
                                </div>

                                <!-- 下段: 担当班・班長・場所 -->
                                <div class="flex items-center flex-wrap gap-1.5 text-[11px]">
                                    @if($editionSection)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md font-bold bg-slate-800 text-indigo-300 border border-slate-700">
                                            @if($editionSection->icon)
                                                <span>{{ $editionSection->icon }}</span>
                                            @endif
                                            <span>{{ $editionSection->name }}</span>
                                        </span>
                                    @endif
                                    @if($sectionLeadName !== '')
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md font-bold bg-amber-950/70 text-amber-300 border border-amber-800/80">
                                            <span>👑</span><span>{{ $sectionLeadName }}</span>
                                        </span>
                                    @endif
                                    @if($task->location)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-slate-800/60 text-slate-300 border border-slate-700/70">
                                            <span>📍</span><span>{{ $task->location }}</span>
                                        </span>
                                    @endif
                                    @if($peopleLabel = $task->presenter()->requiredPeopleLabel())
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md font-bold bg-indigo-950/70 text-indigo-200 border border-indigo-700/60">
                                            <span>👥</span><span>目安 {{ $peopleLabel }}</span>
                                        </span>
                                    @endif
                                </div>

                                <!-- 詳細情報アコーディオン -->
                                @if($hasDetails)
                                    <div class="taskDetailPanel hidden mt-2 pt-2.5 border-t border-slate-800 text-xs text-slate-300 space-y-2.5">
                                        @if($task->content)
                                            <div class="space-y-1">
                                                <div class="text-[11px] font-bold text-indigo-300">📝 作業内容</div>
                                                <p class="text-slate-200 whitespace-pre-line leading-relaxed bg-slate-950/60 p-2.5 rounded-lg border border-slate-800/80">{{ $task->content }}</p>
                                            </div>
                                        @endif

                                        @if($coMemberAssignments->isNotEmpty())
                                            <div class="space-y-1">
                                                <div class="text-[11px] font-bold text-slate-400">👥 同じ班のメンバー（{{ $coMemberAssignments->count() }}名）</div>
                                                <div class="flex flex-wrap gap-1.5">
                                                    @foreach($coMemberAssignments as $coAssignment)
                                                        @php
                                                            $coMember = $coAssignment->staff;
                                                            if (! $coMember) {
                                                                continue;
                                                            }
                                                            $isSelf = (int) $coMember->id === (int) $staff->id;
                                                        @endphp
                                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-[11px] border {{ $isSelf ? 'bg-indigo-950/80 text-indigo-200 border-indigo-600/60 font-bold' : 'bg-slate-950/80 text-slate-300 border-slate-800' }}">
                                                            <span>{{ $coMember->name }}</span>
                                                            @if($coAssignment->isDayOf())
                                                                <span class="text-[9px] text-emerald-300">当日</span>
                                                            @endif
                                                            @if($isSelf)
                                                                <span class="text-[10px] text-indigo-300">(あなた)</span>
                                                            @endif
                                                        </span>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endforeach
        </div>
    @endif
</section>
