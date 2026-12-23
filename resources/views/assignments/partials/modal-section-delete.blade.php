<x-ui.modal id="modal-section-delete" title="担当班の編成解除確認" icon="🗑️" max-width="md">
    <form id="section-delete-form" action="" method="POST" class="space-y-4 text-xs">
        @csrf
        @method('DELETE')
        <p class="text-slate-700 leading-relaxed">
            担当班「<strong id="delete-section-name" class="text-slate-900"></strong>」を「{{ $edition->name }}」の編成から解除します。<br>
            <span class="text-rose-700 font-bold">この班に紐づく配置データも解除されます（担当班マスター自体は残ります）。</span>
        </p>
        <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
            <x-ui.button variant="secondary" data-close-target="#modal-section-delete">キャンセル</x-ui.button>
            <button type="submit"
                    class="inline-flex items-center gap-1 rounded-xl bg-red-600 hover:bg-red-700 px-4 py-2 text-xs font-bold text-white shadow-xs transition cursor-pointer">
                <span>🗑️</span>
                <span>解除する</span>
            </button>
        </div>
    </form>
</x-ui.modal>
