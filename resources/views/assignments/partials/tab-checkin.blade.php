<div id="tab-panel-checkin" class="js-tab-panel space-y-4">
    {{-- 上部受付ステータスバー & 飛び込み登録ボタン --}}
    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-xs">
        <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs">
            <div class="flex items-center gap-1.5">
                <span class="text-slate-400">配置予定</span>
                <span class="font-bold font-mono text-slate-900">{{ $checkinSummary['planned_count'] ?? 0 }}名</span>
            </div>
            <div class="flex items-center gap-1.5">
                <span class="text-emerald-600 font-bold">✅ 受付済</span>
                <span id="checkin-stat-present" class="font-bold font-mono text-emerald-700">{{ $checkinSummary['present_count'] ?? 0 }}名</span>
            </div>
            <div class="flex items-center gap-1.5">
                <span class="text-slate-500 font-bold">⏳ 未受付</span>
                <span id="checkin-stat-unconfirmed" class="font-bold font-mono text-slate-700">{{ $checkinSummary['unconfirmed_count'] ?? 0 }}名</span>
            </div>
            <div class="flex items-center gap-1.5">
                <span class="text-amber-700 font-bold">🕒 遅刻</span>
                <span id="checkin-stat-late" class="font-bold font-mono text-amber-700">{{ $checkinSummary['late_count'] ?? 0 }}名</span>
            </div>
            <div class="flex items-center gap-1.5">
                <span class="text-rose-700 font-bold">❌ 欠席</span>
                <span id="checkin-stat-absent" class="font-bold font-mono text-rose-700">{{ $checkinSummary['absent_count'] ?? 0 }}名</span>
            </div>
            <span class="text-slate-300">|</span>
            <div class="flex items-center gap-1.5">
                <span class="text-indigo-700 font-bold">🆕 当日追加</span>
                <span class="font-bold font-mono text-indigo-700">+{{ $checkinSummary['day_of_count'] ?? 0 }}名</span>
            </div>
        </div>

        @can('update', App\Models\EditionSection::class)
            @if($editionSections->isNotEmpty())
                <button type="button"
                        id="btn-open-walk-in-modal"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 px-3.5 py-2 text-xs font-bold text-white shadow-xs transition cursor-pointer">
                    <span>➕</span>
                    <span>当日飛び込み登録＆即時配置</span>
                </button>
            @endif
        @endcan
    </div>

    {{-- フィルターバー（ui-list-and-nav-standards 準拠） --}}
    <div class="bg-slate-50 border border-slate-200 rounded-xl p-3 shadow-2xs flex flex-wrap items-center gap-2.5 text-xs">
        <div class="relative flex-1 min-w-[200px] max-w-sm">
            <label for="checkin-filter-search" class="sr-only">氏名・フリガナ・所属で検索</label>
            <span class="pointer-events-none absolute inset-y-0 left-2.5 flex items-center text-slate-400 text-xs">🔍</span>
            <input type="search"
                   id="checkin-filter-search"
                   placeholder="氏名・フリガナ・所属で絞り込み..."
                   class="w-full rounded-lg border border-slate-300 bg-white pl-7 pr-2.5 py-1.5 text-xs text-slate-800 focus:border-indigo-500 focus:outline-none">
        </div>

        <div class="flex flex-wrap items-center gap-1" role="group" aria-label="受付状態で絞り込み">
            <button type="button" data-checkin-status-filter="all"
                    class="js-checkin-status-chip px-2.5 py-1 rounded-lg font-bold border bg-indigo-600 text-white border-indigo-600 cursor-pointer">
                すべて
            </button>
            <button type="button" data-checkin-status-filter="unconfirmed"
                    class="js-checkin-status-chip px-2.5 py-1 rounded-lg font-bold border bg-white text-slate-700 border-slate-300 hover:bg-slate-100 cursor-pointer">
                未受付のみ
            </button>
            <button type="button" data-checkin-status-filter="present"
                    class="js-checkin-status-chip px-2.5 py-1 rounded-lg font-bold border bg-white text-slate-700 border-slate-300 hover:bg-emerald-50 cursor-pointer">
                受付済
            </button>
            <button type="button" data-checkin-status-filter="late"
                    class="js-checkin-status-chip px-2.5 py-1 rounded-lg font-bold border bg-white text-slate-700 border-slate-300 hover:bg-amber-50 cursor-pointer">
                遅刻
            </button>
            <button type="button" data-checkin-status-filter="absent"
                    class="js-checkin-status-chip px-2.5 py-1 rounded-lg font-bold border bg-white text-slate-700 border-slate-300 hover:bg-rose-50 cursor-pointer">
                欠席
            </button>
            <button type="button" data-checkin-status-filter="unassigned"
                    class="js-checkin-status-chip px-2.5 py-1 rounded-lg font-bold border bg-white text-slate-700 border-slate-300 hover:bg-indigo-50 cursor-pointer">
                未配置
            </button>
        </div>

        <select id="checkin-filter-section"
                aria-label="担当班で絞り込み"
                class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-800">
            <option value="">すべての班</option>
            @foreach($editionSections as $el)
                <option value="{{ $el->section_id }}">{{ $el->presenter()->iconLabel() }} {{ $el->name }}</option>
            @endforeach
        </select>

        <div class="ml-auto text-[11px] font-mono text-slate-500">
            表示: <span id="checkin-visible-count" class="font-bold text-slate-800">{{ count($checkinRows) }}</span>名
        </div>
    </div>

    {{-- 受付テーブル（1行1スタッフ・非同期ワンタップ更新） --}}
    <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold">
                    <tr>
                        <th class="px-3.5 py-2.5 text-left">氏名 / フリガナ</th>
                        <th class="px-3.5 py-2.5 text-left">配置班・集合場所</th>
                        <th class="px-3.5 py-2.5 text-left">出席ステータス（{{ $targetDate->format('n/j') }}）</th>
                        <th class="px-3.5 py-2.5 text-left">配布物チェック</th>
                        <th class="px-3.5 py-2.5 text-right whitespace-nowrap">現場案内</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($checkinRows as $row)
                        @php
                            /** @var \App\Models\Staff $staff */
                            $staff = $row['staff'];
                            /** @var \App\Models\StaffDayCheckin|null $checkin */
                            $checkin = $row['checkin'];
                            /** @var \App\Enums\StaffAttendanceStatus $status */
                            $status = $row['status'];
                            $isAssigned = (bool) $row['is_assigned'];
                            $hasDayOf = (bool) $row['has_day_of'];
                            $assignments = $row['assignments'];
                            $sectionIdsAttr = implode(',', $row['section_ids']);
                        @endphp
                        <tr class="js-checkin-row hover:bg-slate-50/60 transition {{ $status->isAbsent() ? 'bg-rose-50/30 opacity-80' : '' }}"
                            data-staff-id="{{ $staff->id }}"
                            data-staff-name="{{ $staff->name }}"
                            data-attendance-status="{{ $status->value }}"
                            data-is-assigned="{{ $isAssigned ? '1' : '0' }}"
                            data-has-day-of="{{ $hasDayOf ? '1' : '0' }}"
                            data-section-ids="{{ $sectionIdsAttr }}"
                            data-search-text="{{ mb_strtolower($staff->name.' '.$staff->kana.' '.$staff->affiliation) }}">
                            <td class="px-3.5 py-2.5 whitespace-nowrap">
                                <div class="font-bold text-slate-900 flex items-center gap-1.5">
                                    <span>{{ $staff->name }}</span>
                                    @if($hasDayOf)
                                        <span class="rounded bg-emerald-50 border border-emerald-200 px-1 py-0.2 text-[9px] font-bold text-emerald-700">当日追加</span>
                                    @endif
                                    @if($staff->registered_via === 'self')
                                        <span class="rounded bg-indigo-50 border border-indigo-200 px-1 py-0.2 text-[9px] font-bold text-indigo-700">セルフ</span>
                                    @endif
                                </div>
                                <div class="text-[10px] text-slate-400">
                                    {{ $staff->kana ?: '' }}
                                    @if($staff->affiliation)
                                        <span class="ml-1 text-slate-500">／ {{ $staff->affiliation }}</span>
                                    @endif
                                </div>
                            </td>

                            <td class="px-3.5 py-2.5">
                                @if($isAssigned)
                                    <div class="flex flex-wrap gap-1">
                                        @foreach($assignments as $assignment)
                                            @php $el = $assignment->editionSection; @endphp
                                            @if($el)
                                                <span class="inline-flex items-center gap-1 rounded-md border px-2 py-0.5 text-[11px] font-bold {{ $assignment->isLeader() ? 'border-amber-300 bg-amber-50 text-amber-900' : 'border-slate-200 bg-slate-50 text-slate-700' }}">
                                                    <span>{{ $el->presenter()->iconLabel() }}</span>
                                                    <span>{{ $el->name }}</span>
                                                    @if($assignment->isLeader())
                                                        <span class="text-[9px]">({{ $el->leadRoleLabel() }})</span>
                                                    @endif
                                                    @if($el->meeting_point)
                                                        <span class="text-[9px] font-normal text-slate-500">📍{{ $el->meeting_point }}</span>
                                                    @endif
                                                </span>
                                            @endif
                                        @endforeach
                                    </div>
                                @else
                                    @can('update', App\Models\EditionSection::class)
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            @if($defaultHqSection)
                                                <form method="POST" action="{{ route('assignments.section-staff.store') }}">
                                                    @csrf
                                                    <input type="hidden" name="festival_edition_id" value="{{ $edition->id }}">
                                                    <input type="hidden" name="edition_section_id" value="{{ $defaultHqSection->id }}">
                                                    <input type="hidden" name="staff_id" value="{{ $staff->id }}">
                                                    <input type="hidden" name="role" value="member">
                                                    <input type="hidden" name="is_day_of" value="1">
                                                    <input type="hidden" name="is_fixed" value="0">
                                                    <input type="hidden" name="target_date" value="{{ $targetDateStr }}">
                                                    <input type="hidden" name="redirect_tab" value="checkin">
                                                    <button type="submit"
                                                            class="rounded-lg border border-emerald-300 bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-800 hover:bg-emerald-600 hover:text-white transition cursor-pointer">
                                                        本部待機で当日配置
                                                    </button>
                                                </form>
                                            @endif
                                            @if($editionSections->isNotEmpty())
                                                <form method="POST" action="{{ route('assignments.section-staff.store') }}" class="flex items-center gap-1">
                                                    @csrf
                                                    <input type="hidden" name="festival_edition_id" value="{{ $edition->id }}">
                                                    <input type="hidden" name="staff_id" value="{{ $staff->id }}">
                                                    <input type="hidden" name="role" value="member">
                                                    <input type="hidden" name="is_day_of" value="1">
                                                    <input type="hidden" name="target_date" value="{{ $targetDateStr }}">
                                                    <input type="hidden" name="redirect_tab" value="checkin">
                                                    <select name="edition_section_id" class="rounded border border-slate-300 bg-white px-1.5 py-0.5 text-[10px] text-slate-700">
                                                        @foreach($editionSections as $el)
                                                            <option value="{{ $el->id }}">{{ $el->name }}</option>
                                                        @endforeach
                                                    </select>
                                                    <button type="submit" class="rounded bg-indigo-600 px-2 py-0.5 text-[10px] font-bold text-white hover:bg-indigo-700 cursor-pointer">
                                                        配置
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    @else
                                        <span class="text-slate-400">未配置</span>
                                    @endcan
                                @endif
                            </td>

                            <td class="px-3.5 py-2.5 whitespace-nowrap">
                                <div class="flex items-center gap-1.5">
                                    @can('update', App\Models\EditionSection::class)
                                        @foreach([
                                            'present' => ['label' => '受付済', 'active' => 'bg-emerald-600 text-white border-emerald-600', 'idle' => 'bg-white text-slate-600 border-slate-300 hover:bg-emerald-50'],
                                            'late' => ['label' => '遅刻', 'active' => 'bg-amber-500 text-white border-amber-500', 'idle' => 'bg-white text-slate-600 border-slate-300 hover:bg-amber-50'],
                                            'absent' => ['label' => '欠席', 'active' => 'bg-rose-600 text-white border-rose-600', 'idle' => 'bg-white text-slate-600 border-slate-300 hover:bg-rose-50'],
                                        ] as $stKey => $stMeta)
                                            <button type="button"
                                                    data-staff-id="{{ $staff->id }}"
                                                    data-status="{{ $stKey }}"
                                                    data-active-class="{{ $stMeta['active'] }}"
                                                    data-idle-class="{{ $stMeta['idle'] }}"
                                                    class="js-checkin-status-btn rounded-lg border px-2 py-1 text-[10px] font-bold transition cursor-pointer {{ $status->value === $stKey ? $stMeta['active'] : $stMeta['idle'] }}">
                                                {{ $stMeta['label'] }}
                                            </button>
                                        @endforeach
                                    @else
                                        <span class="rounded border px-2 py-0.5 text-[10px] font-bold {{ $status->badgeClasses() }}">
                                            {{ $status->icon() }} {{ $status->shortLabel() }}
                                        </span>
                                    @endcan
                                    <span class="js-checkin-time font-mono text-[10px] text-slate-500">
                                        {{ $checkin?->checked_in_at?->format('H:i') ?? '' }}
                                    </span>
                                </div>
                            </td>

                            <td class="px-3.5 py-2.5 whitespace-nowrap">
                                <div class="flex items-center gap-2">
                                    @foreach([
                                        'badge_distributed' => '名札(任意)',
                                        'happi_distributed' => '陣羽織',
                                        'materials_distributed' => '資料',
                                    ] as $field => $label)
                                        @php $checked = (bool) ($checkin?->{$field} ?? false); @endphp
                                        <label class="inline-flex items-center gap-1 rounded border px-1.5 py-0.5 text-[10px] font-medium cursor-pointer {{ $checked ? 'border-emerald-300 bg-emerald-50 text-emerald-800' : 'border-slate-200 bg-white text-slate-600' }}">
                                            <input type="checkbox"
                                                   class="js-checkin-dist-checkbox rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 h-3 w-3"
                                                   data-staff-id="{{ $staff->id }}"
                                                   data-field="{{ $field }}"
                                                   @checked($checked)
                                                   @cannot('update', App\Models\EditionSection::class) disabled @endcannot>
                                            <span>{{ $label }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </td>

                            <td class="px-3.5 py-2.5 text-right whitespace-nowrap">
                                @can('viewToken', App\Models\Staff::class)
                                    <button type="button"
                                            class="js-open-staff-qr-btn inline-flex items-center gap-1 rounded-lg border border-indigo-200 bg-indigo-50 hover:bg-indigo-100 px-2.5 py-1 text-[11px] font-bold text-indigo-700 transition cursor-pointer"
                                            data-staff-id="{{ $staff->id }}"
                                            data-staff-name="{{ $staff->name }}">
                                        <span>🔳</span>
                                        <span>QR提示</span>
                                    </button>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-xs text-slate-400">
                                登録されているスタッフがいません。
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
