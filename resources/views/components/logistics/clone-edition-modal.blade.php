@props([
    'edition',
    'sourceEditions' => collect(),
])

<!-- 過去回次からの搬入出計画複製モーダル -->
<div id="logistics-clone-modal" class="hidden fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="logistics-clone-modal-title">
    <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs transition-opacity" data-action="close-modal"></div>

    <div class="flex min-h-full items-center justify-center p-3 sm:p-4">
        <div class="relative w-full max-w-lg bg-white rounded-2xl shadow-xl border border-slate-200/80 overflow-hidden">
            <div class="px-5 py-3.5 bg-slate-50/70 border-b border-slate-200 flex items-center justify-between gap-2">
                <h3 id="logistics-clone-modal-title" class="text-sm sm:text-base font-bold text-slate-900 flex items-center space-x-2">
                    <span>🔁</span>
                    <span>過去回次から搬入出計画を複製</span>
                </h3>
                <button type="button" data-action="close-modal"
                    class="w-7 h-7 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 flex items-center justify-center transition text-sm cursor-pointer"
                    title="閉じる">
                    ✕
                </button>
            </div>

            <form method="POST" action="{{ route('logistics.clone-edition') }}" class="p-5 space-y-4 text-xs">
                @csrf
                <input type="hidden" name="target_edition_id" value="{{ $edition->id }}">

                <div class="p-3 bg-indigo-50/70 border border-indigo-200 rounded-xl text-indigo-900 space-y-1">
                    <div class="font-bold">複製先: {{ $edition->name }}</div>
                    <p class="text-[11px] text-indigo-800">
                        選択した回次の全便・対象機材明細を、新しい開催日程に合わせて日付自動シフトし、進捗「計画中」・検品未チェックで複製します。
                    </p>
                </div>

                <div>
                    <label for="clone_source_edition_id" class="block text-[11px] font-bold text-slate-700 mb-1">
                        複製元の開催回次 <span class="text-red-500">*</span>
                    </label>
                    <select id="clone_source_edition_id" name="source_edition_id" required
                        class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs font-bold text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        @foreach($sourceEditions as $src)
                            <option value="{{ $src->id }}">
                                {{ $src->name }}（{{ $src->logistics_operations_count }}便）
                            </option>
                        @endforeach
                    </select>
                </div>

                <label class="flex items-start space-x-2 p-3 bg-amber-50 border border-amber-200 rounded-xl cursor-pointer select-none">
                    <input type="hidden" name="override_existing" value="0">
                    <input type="checkbox" name="override_existing" value="1" checked
                        class="mt-0.5 rounded border-amber-400 text-amber-600 focus:ring-amber-500">
                    <div class="space-y-0.5">
                        <span class="font-bold text-amber-900 block">現在の作業(便)をすべて置き換える（推奨）</span>
                        <span class="text-[11px] text-amber-800 block">チェックを外すと既存の便を残したまま追記します。</span>
                    </div>
                </label>

                <div class="pt-2 border-t border-slate-100 flex items-center justify-end space-x-2">
                    <x-ui.button variant="secondary" size="sm" type="button" data-action="close-modal">
                        キャンセル
                    </x-ui.button>
                    <x-ui.button variant="primary" size="sm" type="submit">
                        🔁 日付シフトして複製する
                    </x-ui.button>
                </div>
            </form>
        </div>
    </div>
</div>
