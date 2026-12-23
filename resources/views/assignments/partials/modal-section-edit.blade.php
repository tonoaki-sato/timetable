<x-ui.modal id="modal-section-edit" title="担当班設定・班長・計画メンバー編集" icon="✏️" max-width="xl">
    <form id="section-edit-form" action="" method="POST" class="space-y-4 text-xs">
        @csrf
        @method('PUT')
        <input type="hidden" name="sync_assignments" value="1">
        <input type="hidden" name="redirect_date" value="{{ ($allDatesScope ?? false) ? 'all' : $targetDateStr }}">

        <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl space-y-1">
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-[11px] font-bold text-slate-500">班・役割名:</span>
                <span id="edit-section-name" class="text-sm font-bold text-slate-900">班名</span>
                <span id="edit-section-type-badge" class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold border"></span>
            </div>
            <div id="edit-section-description" class="text-[11px] text-slate-500"></div>
        </div>

        <div>
            <label for="edit-section-meeting-point" class="block font-bold text-slate-700 mb-1">
                📍 集合場所・活動拠点（遅刻者・飛び込み参加者の案内表示用）
            </label>
            <input type="text" id="edit-section-meeting-point" name="meeting_point" maxlength="120"
                   placeholder="例: 本陣前テント、倉庫前スペース"
                   class="w-full px-3 py-2 bg-white border border-slate-300 rounded-xl text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500">
        </div>

        <div>
            <div class="font-bold text-slate-700 mb-1">
                <span id="edit-section-lead-label">👑 班長 / 主担当（回次共通・複数可）</span>
            </div>
            <div class="max-h-36 overflow-y-auto border border-amber-200 rounded-xl p-2 grid grid-cols-1 sm:grid-cols-2 gap-1 bg-amber-50/30">
                @foreach($activeStaff as $st)
                    <label class="flex items-center space-x-2 p-1.5 rounded-lg hover:bg-white cursor-pointer">
                        <input type="checkbox" name="leader_staff_ids[]" value="{{ $st->id }}"
                               class="js-edit-section-leader-checkbox rounded border-slate-300 text-amber-600 focus:ring-amber-500 h-3.5 w-3.5">
                        <span class="truncate text-slate-800 font-medium">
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
            <div class="flex flex-wrap items-center justify-between gap-1 mb-1">
                <span class="font-bold text-slate-700">👥 メンバー（回次共通・計画配置）</span>
                <span class="text-[10px] text-slate-500">※班長にチェックした人は自動で班長枠になります</span>
            </div>
            <div class="max-h-44 overflow-y-auto border border-slate-200 rounded-xl p-2 grid grid-cols-1 sm:grid-cols-2 gap-1 bg-slate-50/50">
                @foreach($activeStaff as $st)
                    <label class="flex items-center space-x-2 p-1.5 rounded-lg hover:bg-white cursor-pointer">
                        <input type="checkbox" name="member_staff_ids[]" value="{{ $st->id }}"
                               class="js-edit-section-member-checkbox rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 h-3.5 w-3.5">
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
            <label for="edit-section-notes" class="block font-bold text-slate-700 mb-1">体制メモ・申し送り</label>
            <textarea id="edit-section-notes" name="notes" rows="2" maxlength="2000"
                      placeholder="連絡事項・注意点など"
                      class="w-full px-3 py-2 bg-white border border-slate-300 rounded-xl text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500"></textarea>
        </div>

        <div class="flex items-center justify-end space-x-2 pt-3 border-t border-slate-100">
            <x-ui.button variant="secondary" data-close-target="#modal-section-edit">キャンセル</x-ui.button>
            <x-ui.button type="submit" variant="primary">班設定を保存</x-ui.button>
        </div>
    </form>
</x-ui.modal>
