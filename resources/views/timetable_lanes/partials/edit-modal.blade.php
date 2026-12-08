<!-- 3. 担当班編成の編集モーダル -->
<x-ui.modal id="modal-tlane-edit" title="担当班編成の編集" icon="✏️" max-width="xl">
    <form id="tlane-edit-form" action="" method="POST" class="space-y-4 text-xs">
        @csrf
        @method('PUT')
        <input type="hidden" name="sync_fixed_staff" value="1">

        <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl space-y-1.5">
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-[11px] font-bold text-slate-500">班・役割名:</span>
                <span id="edit-tlane-name" class="text-sm font-bold text-slate-900">班名</span>
                <span id="edit-tlane-type-badge" class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold border"></span>
                <span id="edit-tlane-children-badge" class="hidden inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200"></span>
            </div>
            <div id="edit-tlane-description" class="text-[11px] text-slate-500"></div>
        </div>

        <!-- 親班（指揮系統）設定 -->
        <div>
            <label for="edit-parent-timetable-lane-id" class="block font-bold text-slate-700 mb-1">
                🏛️ 親班（指揮系統） <span class="text-slate-400 font-normal">※任意</span>
            </label>
            <div id="edit-parent-select-wrap" class="space-y-1">
                <select id="edit-parent-timetable-lane-id" name="parent_timetable_lane_id"
                    class="w-full px-3 py-2 bg-white border border-slate-300 rounded-xl text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <option value="">なし（独立した親班として扱う）</option>
                    @foreach($parentCandidates as $candidate)
                        <option value="{{ $candidate->id }}">
                            {{ $candidate->presenter()->iconLabel() }} {{ $candidate->name }}
                            @if($candidate->leadStaff)
                                （班長: {{ $candidate->leadStaff->name }}）
                            @endif
                        </option>
                    @endforeach
                </select>
                <p class="text-[11px] text-slate-500">
                    ※子班を持たないため、他の終日担当の親班配下へ紐付けできます。
                </p>
            </div>
            <div id="edit-parent-locked-wrap" class="hidden space-y-1.5">
                <div id="edit-parent-locked-msg"
                    class="w-full px-3 py-2 bg-slate-100 border border-slate-200 rounded-xl text-xs font-bold text-slate-500 select-none">
                    🔒 なし（配下に子班があるため変更できません）
                </div>
                <p class="text-[11px] text-slate-500 leading-relaxed">
                    ℹ️ 他の親班の子班にする場合は、先に配下の子班の親班設定を解除または別の親班へ移動してください。
                </p>
            </div>
        </div>

        <div>
            <label id="edit-lead-label" for="edit-lead-staff-id" class="block font-bold text-slate-700 mb-1">
                👑 当日の班長（リーダー）
            </label>
            <select id="edit-lead-staff-id" name="lead_staff_id"
                class="w-full px-3 py-2 bg-white border border-slate-300 rounded-xl text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                <option value="">-- 未設定 --</option>
                @foreach($activeStaff as $st)
                    <option value="{{ $st->id }}">{{ $st->name }} {{ $st->affiliation ? "({$st->affiliation})" : '' }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <div class="flex flex-wrap items-center justify-between gap-2 mb-1">
                <div class="font-bold text-slate-700">📌 固定スタッフ</div>
                <span id="edit-fixed-staff-time-slot-note" class="hidden text-[11px] text-amber-700 font-medium">
                    ※時間割班は固定メンバーなし（必要人員は当日の各班リーダー判断で充当）
                </span>
            </div>
            <div id="edit-fixed-staff-list" class="max-h-44 overflow-y-auto border border-slate-200 rounded-xl p-2 grid grid-cols-1 sm:grid-cols-2 gap-1.5 bg-slate-50/50">
                @foreach($activeStaff as $st)
                    <label class="flex items-center space-x-2 p-1.5 rounded-lg hover:bg-white cursor-pointer">
                        <input type="checkbox" name="fixed_staff_ids[]" value="{{ $st->id }}"
                            class="edit-fixed-staff-checkbox rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 h-3.5 w-3.5">
                        <span class="truncate text-slate-700 font-medium">
                            {{ $st->name }}
                            @if($st->affiliation)
                                <span class="text-[10px] text-slate-400">({{ $st->affiliation }})</span>
                            @endif
                        </span>
                    </label>
                @endforeach
            </div>
        </div>

        <div>
            <label for="edit-notes" class="block font-bold text-slate-700 mb-1">当日運用メモ</label>
            <textarea id="edit-notes" name="notes" rows="3" maxlength="2000"
                placeholder="当日の連絡事項・集合場所・注意点など"
                class="w-full px-3 py-2 bg-white border border-slate-300 rounded-xl text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500"></textarea>
        </div>

        <div class="flex items-center justify-end space-x-2 pt-3 border-t border-slate-100">
            <x-ui.button variant="secondary" data-close-target="#modal-tlane-edit">キャンセル</x-ui.button>
            <x-ui.button type="submit" variant="primary">編成内容を保存</x-ui.button>
        </div>
    </form>
</x-ui.modal>
