<!-- 4. 過去回次からコピーモーダル -->
<x-ui.modal id="modal-esection-copy" title="過去回次から担当班体制をコピー" icon="📋" max-width="lg">
    <form action="{{ route('edition-sections.copy-from') }}" method="POST" class="space-y-4 text-xs">
        @csrf
        <input type="hidden" name="target_edition_id" value="{{ $edition->id }}">

        <p class="text-slate-600 leading-relaxed">
            選択した開催回次から「<strong class="text-slate-900">{{ $edition->name }}</strong>」へ担当班体制をコピーします（すでに編成済みの班はスキップされます）。
        </p>

        <div>
            <label for="copy-source-edition-id" class="block font-bold text-slate-700 mb-1">
                コピー元の開催回次 <span class="text-red-600">*</span>
            </label>
            <select id="copy-source-edition-id" name="source_edition_id" required
                class="w-full px-3 py-2 bg-white border border-slate-300 rounded-xl text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                @foreach($copySourceEditions as $src)
                    <option value="{{ $src->id }}">{{ $src->name }}（{{ $src->year }}年）</option>
                @endforeach
            </select>
        </div>

        <label class="flex items-start space-x-2 p-3 bg-slate-50 border border-slate-200 rounded-xl cursor-pointer select-none">
            <input type="hidden" name="copy_staff" value="0">
            <input type="checkbox" name="copy_staff" value="1" checked
                class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 h-4 w-4 mt-0.5">
            <div>
                <div class="font-bold text-slate-800">班長・主担当・固定メンバーも引き継ぐ</div>
                <p class="text-[11px] text-slate-500 mt-0.5">オフにすると担当班の枠とメモのみコピーします。</p>
            </div>
        </label>

        <div class="flex items-center justify-end space-x-2 pt-3 border-t border-slate-100">
            <x-ui.button variant="secondary" data-close-target="#modal-esection-copy">キャンセル</x-ui.button>
            <x-ui.button type="submit" variant="primary">コピーを実行</x-ui.button>
        </div>
    </form>
</x-ui.modal>
