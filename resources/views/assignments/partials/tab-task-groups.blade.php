<div id="tab-panel-task_groups" class="js-tab-panel space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-indigo-100 bg-indigo-50/50 px-4 py-3 text-xs">
        <div class="space-y-0.5">
            <div class="font-bold text-indigo-900">📋 年次別 タスクグループ担当割当（担当班とは疎結合）</div>
            <p class="text-indigo-700/80 text-[11px]">
                担当班が未割当のタスクグループにも年次担当者を先行アサインでき、後から班を付け替えても担当データは保持されます。
            </p>
        </div>

        @can('update', App\Models\EditionSection::class)
            @if(($copySourceEditions ?? collect())->isNotEmpty())
                <form method="POST" action="{{ route('assignments.task-group-staff.copy-from') }}" class="flex flex-wrap items-center gap-2">
                    @csrf
                    <input type="hidden" name="target_edition_id" value="{{ $edition->id }}">
                    <input type="hidden" name="date" value="{{ $targetDateStr }}">
                    <select name="source_edition_id" required
                            class="rounded-lg border border-indigo-200 bg-white px-2.5 py-1.5 text-xs text-slate-800">
                        @foreach($copySourceEditions as $src)
                            <option value="{{ $src->id }}">{{ $src->name }}（{{ $src->year }}年）</option>
                        @endforeach
                    </select>
                    <button type="submit"
                            class="rounded-lg border border-indigo-300 bg-white px-3 py-1.5 text-xs font-bold text-indigo-700 hover:bg-indigo-600 hover:text-white transition cursor-pointer">
                        前年担当をコピー
                    </button>
                </form>
            @endif
        @endcan
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 text-slate-600 font-semibold">
                    <tr>
                        <th class="px-4 py-2.5 text-left w-52">タスクグループ / 担当班</th>
                        <th class="px-4 py-2.5 text-left w-36">{{ $targetDate->format('n/j') }} 稼働状況</th>
                        <th class="px-4 py-2.5 text-left">年次担当者（主担当 / 担当）</th>
                        @can('update', App\Models\EditionSection::class)
                            <th class="px-4 py-2.5 text-left w-80">担当者を追加</th>
                        @endcan
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($taskGroupRows as $row)
                        @php
                            /** @var \App\Models\TaskGroup $group */
                            $group = $row['group'];
                            $assignments = $row['assignments'];
                        @endphp
                        <tr class="hover:bg-slate-50/60 align-top">
                            <td class="px-4 py-3">
                                <div class="font-bold text-slate-900 flex items-center gap-1.5">
                                    <span>{{ $group->presenter()->iconLabel() }}</span>
                                    <span>{{ $group->name }}</span>
                                </div>
                                <div class="mt-1">
                                    @if($group->section)
                                        <span class="inline-flex items-center gap-1 rounded-md border border-slate-200 bg-slate-50 px-1.5 py-0.5 text-[10px] font-medium text-slate-600">
                                            <span>{{ $group->section->presenter()->iconLabel() }}</span>
                                            <span>{{ $group->section->name }}</span>
                                        </span>
                                    @else
                                        <span class="inline-flex items-center rounded-md border border-amber-200 bg-amber-50 px-1.5 py-0.5 text-[10px] font-bold text-amber-700">
                                            担当班未割当
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3 font-mono text-[11px] text-slate-600 space-y-0.5">
                                <div>タスク {{ $row['tasks_count'] }}件</div>
                                @if($row['time_summary'])
                                    <div class="text-slate-800 font-bold">{{ $row['time_summary'] }}</div>
                                @endif
                                @if($row['max_required_people'] !== null)
                                    <div class="{{ $row['is_shortage'] ? 'text-rose-700 font-bold' : 'text-emerald-700' }}">
                                        目安最大 {{ $row['max_required_people'] }}名
                                        @if($row['is_shortage'])
                                            （不足）
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-1.5">
                                    @forelse($assignments as $assignment)
                                        <span class="inline-flex items-center gap-1 rounded-lg border px-2 py-1 text-[11px] font-bold {{ $assignment->role_enum->badgeClasses() }}">
                                            <span>{{ $assignment->isLead() ? '★' : '●' }}</span>
                                            <span>{{ $assignment->staff?->name }}</span>
                                            <span class="text-[10px] font-normal opacity-75">
                                                ({{ $assignment->role_enum->shortLabel() }}{{ $assignment->target_date ? '・'.$assignment->target_date->format('n/j') : '' }})
                                            </span>
                                            @can('update', App\Models\EditionSection::class)
                                                <form method="POST"
                                                      action="{{ route('assignments.task-group-staff.destroy', $assignment) }}"
                                                      class="inline js-confirm-submit"
                                                      data-confirm-message="{{ $assignment->staff?->name }}さんを「{{ $group->name }}」の担当から解除しますか？">
                                                    @csrf
                                                    @method('DELETE')
                                                    <input type="hidden" name="date" value="{{ $targetDateStr }}">
                                                    <button type="submit" class="ml-0.5 text-slate-400 hover:text-rose-600 cursor-pointer" title="解除">×</button>
                                                </form>
                                            @endcan
                                        </span>
                                    @empty
                                        <span class="text-slate-400 text-[11px]">未割当</span>
                                    @endforelse
                                </div>
                            </td>
                            @can('update', App\Models\EditionSection::class)
                                <td class="px-4 py-3">
                                    <form method="POST" action="{{ route('assignments.task-group-staff.store') }}" class="flex flex-wrap items-center gap-1.5">
                                        @csrf
                                        <input type="hidden" name="festival_edition_id" value="{{ $edition->id }}">
                                        <input type="hidden" name="task_group_id" value="{{ $group->id }}">
                                        <input type="hidden" name="redirect_date" value="{{ $targetDateStr }}">
                                        <select name="staff_id" required
                                                class="min-w-0 flex-1 rounded-lg border border-slate-300 bg-white px-2 py-1 text-[11px] text-slate-800">
                                            <option value="">スタッフ選択...</option>
                                            @foreach($activeStaff as $st)
                                                <option value="{{ $st->id }}">{{ $st->name }}</option>
                                            @endforeach
                                        </select>
                                        <select name="role" class="rounded-lg border border-slate-300 bg-white px-2 py-1 text-[11px] text-slate-800">
                                            @foreach($taskGroupRoleOptions as $val => $label)
                                                <option value="{{ $val }}">{{ $label }}</option>
                                            @endforeach
                                        </select>
                                        <select name="target_date" class="rounded-lg border border-slate-300 bg-white px-2 py-1 text-[11px] text-slate-800">
                                            <option value="">共通</option>
                                            <option value="{{ $targetDateStr }}">{{ $targetDate->format('n/j') }}のみ</option>
                                        </select>
                                        <button type="submit"
                                                class="rounded-lg bg-indigo-600 px-2.5 py-1 text-[11px] font-bold text-white hover:bg-indigo-700 cursor-pointer">
                                            割当
                                        </button>
                                    </form>
                                </td>
                            @endcan
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-8 text-center text-slate-400">
                                タスクグループが登録されていません。
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
