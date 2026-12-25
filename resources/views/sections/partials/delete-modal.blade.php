<!-- 3. 削除確認モーダル -->
<x-ui.modal id="modal-section-delete" title="担当班マスターの削除確認" icon="🗑️" max-width="md">
    <form id="section-delete-form" action="" method="POST" class="space-y-4 text-xs">
        @csrf
        @method('DELETE')
        <p class="text-slate-700 leading-relaxed">
            担当班マスター「<strong id="delete-section-name" class="text-slate-900"></strong>」を削除します。この操作は取り消せません。よろしいですか？
        </p>
        <div class="flex items-center justify-end space-x-2 pt-3 border-t border-slate-100">
            <x-ui.button variant="secondary" data-close-target="#modal-section-delete">キャンセル</x-ui.button>
            <button type="submit"
                class="inline-flex items-center space-x-1 px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-xl text-xs font-bold shadow-xs transition cursor-pointer">
                <span>🗑️</span>
                <span>削除する</span>
            </button>
        </div>
    </form>
</x-ui.modal>
