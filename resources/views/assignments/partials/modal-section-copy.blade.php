<x-ui.modal id="modal-section-copy" title="過去の開催回次から担当班編成をコピー" icon="📋" max-width="md">
    <form action="{{ route('assignments.sections.copy-from') }}" method="POST" class="space-y-4 text-xs">
        @csrf
        <input type="hidden" name="target_edition_id" value="{{ $edition->id }}">

        <p class="text-slate-600 leading-relaxed">
            選択した開催回次の担当班・集合場所・体制メモを「<strong class="text-slate-900">{{ $edition->name }}</strong>」へコピーします。既に編成済みの班はスキップされます。
        </p>

        <div>
            <label for="copy-source-edition-id" class="block font-bold text-slate-700 mb-1">コピー元の開催回次</label>
            <select id="copy-source-edition-id" name="source_edition_id" required
                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-indigo-500 focus:outline-none">
                @foreach(($copySourceEditions ?? collect()) as $src)
                    <option value="{{ $src->id }}">{{ $src->name }}（{{ $src->year }}年）</option>
                @endforeach
            </select>
        </div>

        <label class="inline-flex items-center gap-2 cursor-pointer">
            <input type="hidden" name="copy_staff" value="0">
            <input type="checkbox" name="copy_staff" value="1" checked
                   class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 h-4 w-4">
            <span class="font-bold text-slate-700">班長・計画配置メンバー（全日程共通）もコピーする</span>
        </label>

        <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
            <x-ui.button variant="secondary" data-close-target="#modal-section-copy">キャンセル</x-ui.button>
            <x-ui.button type="submit" variant="primary">コピーを実行</x-ui.button>
        </div>
    </form>
</x-ui.modal>
