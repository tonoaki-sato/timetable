<!-- スタッフ削除確認モーダル -->
<x-ui.modal id="modal-staff-delete" title="スタッフの削除確認" icon="🗑️" max-width="md">
    <form id="staff-delete-form" action="" method="POST" class="space-y-4 text-xs">
        @csrf
        @method('DELETE')
        <div class="space-y-2 text-slate-700 leading-relaxed">
            <p>
                スタッフ「<strong id="delete-staff-name" class="text-slate-900"></strong>」を削除します。よろしいですか？
            </p>
            <p class="text-[11px] text-slate-500 bg-slate-50 border border-slate-200 rounded-lg p-2.5">
                ※ 関連する担当班・タスクのアサインや組織割り当ても解除され、名札QRコード・マイタイムテーブルURLは無効になります。
            </p>
        </div>
        <div class="flex items-center justify-end space-x-2 pt-3 border-t border-slate-100">
            <x-ui.button variant="secondary" data-close-target="#modal-staff-delete">キャンセル</x-ui.button>
            <button type="submit"
                class="inline-flex items-center space-x-1 px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-xl text-xs font-bold shadow-xs transition cursor-pointer">
                <span>🗑️</span>
                <span>削除する</span>
            </button>
        </div>
    </form>
</x-ui.modal>
