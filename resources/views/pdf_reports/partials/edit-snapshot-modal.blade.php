<!-- スナップショット編集・ロック管理モーダル -->
<x-ui.modal id="modal-edit-snapshot" title="スナップショット編集" icon="✏️" maxWidth="lg">
    <form id="form-edit-snapshot" action="" method="POST"
        data-disable-on-submit="更新中..." class="space-y-3.5 text-xs">
        @csrf
        @method('PATCH')

        <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl">
            <div class="text-[11px] font-bold text-slate-500">対象スナップショット</div>
            <div id="edit-snap-display-title" class="text-sm font-bold text-slate-900 mt-0.5"></div>
        </div>

        <div>
            <label for="edit-snap-version-label" class="block font-bold text-slate-700 mb-1">
                版名・用途ラベル <span class="text-red-500">*</span>
            </label>
            <input type="text" id="edit-snap-version-label" name="version_label" required maxlength="100"
                class="w-full px-3 py-2 border border-slate-300 rounded-lg text-xs text-slate-900 focus:outline-hidden focus:ring-2 focus:ring-indigo-500">
        </div>

        <div>
            <label for="edit-snap-notes" class="block font-bold text-slate-700 mb-1">メモ（任意）</label>
            <textarea id="edit-snap-notes" name="notes" rows="3" maxlength="1000"
                class="w-full px-3 py-2 border border-slate-300 rounded-lg text-xs text-slate-900 focus:outline-hidden focus:ring-2 focus:ring-indigo-500"></textarea>
        </div>

        @if($center->canLockSnapshot)
            <div class="p-3 bg-emerald-50 border border-emerald-200 rounded-xl">
                <input type="hidden" name="is_locked" value="0">
                <label class="flex items-start space-x-2 cursor-pointer">
                    <input type="checkbox" name="is_locked" value="1" id="edit-snap-is-locked"
                        class="mt-0.5 w-4 h-4 rounded border-emerald-400 text-emerald-600 focus:ring-emerald-500">
                    <span>
                        <strong class="text-emerald-900 block">🔒 確定ロックして誤削除を防止する</strong>
                        <span class="text-[11px] text-emerald-800">ロック中は管理者であっても削除できなくなります（解除後に削除可能）。</span>
                    </span>
                </label>
            </div>
        @endif

        <div class="pt-2 flex items-center justify-end space-x-2 border-t border-slate-100">
            <x-ui.button variant="secondary" type="button" data-close-target="#modal-edit-snapshot">キャンセル</x-ui.button>
            <x-ui.button variant="primary" type="submit">更新する</x-ui.button>
        </div>
    </form>
</x-ui.modal>
