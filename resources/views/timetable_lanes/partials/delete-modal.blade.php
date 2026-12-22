<!-- 4. 編成解除確認モーダル（タスクは独立管理のため影響しません） -->
<x-ui.modal id="delete-migration-modal" title="担当班の編成解除" icon="🗑️" max-width="lg">
    <form id="tlane-delete-form" action="" method="POST" class="space-y-4 text-xs">
        @csrf
        @method('DELETE')

        <p class="text-slate-700 leading-relaxed">
            「{{ $timetable->name }}」の編成から「<strong id="delete-tlane-name" class="text-slate-900"></strong>」を解除します。
        </p>

        <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl text-slate-600 leading-relaxed">
            タスク管理およびタスクグループは運行日・班編成から独立して管理されているため、この編成を解除してもタスクデータは削除されません。
        </div>

        <div class="flex items-center justify-end space-x-2 pt-3 border-t border-slate-100">
            <x-ui.button variant="secondary" data-close-target="#delete-migration-modal">キャンセル</x-ui.button>
            <button type="submit"
                class="inline-flex items-center space-x-1 px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-xl text-xs font-bold shadow-xs transition cursor-pointer">
                <span>🗑️</span>
                <span>編成から解除する</span>
            </button>
        </div>
    </form>
</x-ui.modal>
