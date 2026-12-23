<!-- 5. 体制解除確認モーダル -->
<x-ui.modal id="modal-esection-delete" title="担当班の体制解除" icon="🗑️" max-width="lg">
    <form id="esection-delete-form" action="" method="POST" class="space-y-4 text-xs">
        @csrf
        @method('DELETE')

        <p class="text-slate-700 leading-relaxed">
            「{{ $edition->name }}」の担当班体制から「<strong id="delete-esection-name" class="text-slate-900"></strong>」を解除します。
        </p>

        <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl text-slate-600 leading-relaxed">
            担当班マスターやタスクグループ・タスクは独立して管理されているため、この体制を解除してもタスクやマスターデータは削除されません。
        </div>

        <div class="flex items-center justify-end space-x-2 pt-3 border-t border-slate-100">
            <x-ui.button variant="secondary" data-close-target="#modal-esection-delete">キャンセル</x-ui.button>
            <button type="submit"
                class="inline-flex items-center space-x-1 px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-xl text-xs font-bold shadow-xs transition cursor-pointer">
                <span>🗑️</span>
                <span>体制から解除する</span>
            </button>
        </div>
    </form>
</x-ui.modal>
