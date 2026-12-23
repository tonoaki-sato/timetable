<!-- 3. 担当班体制の編集モーダル -->
<x-ui.modal id="modal-esection-edit" title="担当班体制の編集" icon="✏️" max-width="xl">
    <form id="esection-edit-form" action="" method="POST" class="space-y-4 text-xs">
        @csrf
        @method('PUT')
        <input type="hidden" name="sync_members" value="1">

        <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl space-y-1.5">
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-[11px] font-bold text-slate-500">班・役割名:</span>
                <span id="edit-esection-name" class="text-sm font-bold text-slate-900">班名</span>
                <span id="edit-esection-type-badge" class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold border"></span>
            </div>
            <div id="edit-esection-description" class="text-[11px] text-slate-500"></div>
        </div>

        <div>
            <label id="edit-esection-lead-label" for="edit-esection-lead-staff-id" class="block font-bold text-slate-700 mb-1">
                👑 班長（リーダー）
            </label>
            <select id="edit-esection-lead-staff-id" name="lead_staff_id"
                class="w-full px-3 py-2 bg-white border border-slate-300 rounded-xl text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                <option value="">-- 未設定 --</option>
                @foreach($activeStaff as $st)
                    <option value="{{ $st->id }}">{{ $st->name }} {{ $st->affiliation ? "({$st->affiliation})" : '' }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <div class="flex flex-wrap items-center justify-between gap-2 mb-1">
                <div class="font-bold text-slate-700">👥 メンバー（回次共通・計画配置／班長除く）</div>
                <span id="edit-esection-member-time-slot-note" class="hidden text-[11px] text-amber-700 font-medium">
                    ※個別時間帯担当は必要に応じてタスクグループ担当から割り当て可能です
                </span>
            </div>
            <div class="max-h-44 overflow-y-auto border border-slate-200 rounded-xl p-2 grid grid-cols-1 sm:grid-cols-2 gap-1.5 bg-slate-50/50">
                @foreach($activeStaff as $st)
                    <label class="flex items-center space-x-2 p-1.5 rounded-lg hover:bg-white cursor-pointer">
                        <input type="checkbox" name="member_staff_ids[]" value="{{ $st->id }}"
                            class="edit-esection-member-checkbox rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 h-3.5 w-3.5">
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
            <label for="edit-esection-notes" class="block font-bold text-slate-700 mb-1">体制メモ</label>
            <textarea id="edit-esection-notes" name="notes" rows="3" maxlength="2000"
                placeholder="連絡事項・集合場所・注意点など"
                class="w-full px-3 py-2 bg-white border border-slate-300 rounded-xl text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500"></textarea>
        </div>

        <div class="flex items-center justify-end space-x-2 pt-3 border-t border-slate-100">
            <x-ui.button variant="secondary" data-close-target="#modal-esection-edit">キャンセル</x-ui.button>
            <x-ui.button type="submit" variant="primary">体制内容を保存</x-ui.button>
        </div>
    </form>
</x-ui.modal>
