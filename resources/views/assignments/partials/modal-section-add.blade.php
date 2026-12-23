<x-ui.modal id="modal-section-add" title="担当班を編成に追加" icon="➕" max-width="xl">
    <div class="space-y-4 text-xs">
        <div class="flex items-center gap-1 rounded-xl bg-slate-100 p-1">
            <button type="button" data-add-mode="single"
                    class="js-section-add-mode-btn flex-1 rounded-lg py-1.5 font-bold transition cursor-pointer bg-white text-indigo-700 shadow-2xs">
                1班ずつ設定して追加
            </button>
            <button type="button" data-add-mode="bulk"
                    class="js-section-add-mode-btn flex-1 rounded-lg py-1.5 font-bold transition cursor-pointer text-slate-600 hover:text-slate-900">
                マスターから複数一括追加
            </button>
        </div>

        @if(($availableMasterSections ?? collect())->isEmpty())
            <div class="rounded-xl border border-slate-200 bg-slate-50 p-6 text-center text-slate-500">
                追加可能な未編成の担当班マスターはありません。<br>
                新しい班が必要な場合は「担当班マスター」から登録してください。
            </div>
        @else
            {{-- 単一追加フォーム --}}
            <form id="section-add-single-panel" action="{{ route('assignments.sections.store') }}" method="POST" class="space-y-3.5">
                @csrf
                <input type="hidden" name="festival_edition_id" value="{{ $edition->id }}">

                <div>
                    <label for="add-section-id" class="block font-bold text-slate-700 mb-1">担当班マスター <span class="text-red-600">*</span></label>
                    <select id="add-section-id" name="section_id" required
                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-indigo-500 focus:outline-none">
                        <option value="">-- 選択してください --</option>
                        @foreach($availableMasterSections as $master)
                            <option value="{{ $master->id }}">
                                {{ $master->presenter()->iconLabel() }} {{ $master->name }}（{{ $master->presenter()->sectionTypeShortLabel() }}）
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="add-section-meeting-point" class="block font-bold text-slate-700 mb-1">集合場所・活動拠点（任意）</label>
                    <input type="text" id="add-section-meeting-point" name="meeting_point" maxlength="120"
                           placeholder="例: 本陣前テント、北川駐車場入口"
                           class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-indigo-500 focus:outline-none">
                </div>

                <div>
                    <div class="font-bold text-slate-700 mb-1">👑 班長 / 主担当（複数選択可・任意）</div>
                    <div class="max-h-32 overflow-y-auto rounded-xl border border-slate-200 bg-slate-50/50 p-2 grid grid-cols-1 sm:grid-cols-2 gap-1">
                        @foreach($activeStaff as $st)
                            <label class="flex items-center gap-2 rounded-lg p-1.5 hover:bg-white cursor-pointer">
                                <input type="checkbox" name="leader_staff_ids[]" value="{{ $st->id }}"
                                       class="rounded border-slate-300 text-amber-600 focus:ring-amber-500 h-3.5 w-3.5">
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
                    <label for="add-section-notes" class="block font-bold text-slate-700 mb-1">体制メモ（任意）</label>
                    <textarea id="add-section-notes" name="notes" rows="2" maxlength="2000"
                              placeholder="申し送り事項・連絡メモなど"
                              class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-indigo-500 focus:outline-none"></textarea>
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                    <x-ui.button variant="secondary" data-close-target="#modal-section-add">キャンセル</x-ui.button>
                    <x-ui.button type="submit" variant="primary">編成に追加</x-ui.button>
                </div>
            </form>

            {{-- 複数一括追加フォーム --}}
            <form id="section-add-bulk-panel" action="{{ route('assignments.sections.bulk-store') }}" method="POST" class="hidden space-y-3.5">
                @csrf
                <input type="hidden" name="festival_edition_id" value="{{ $edition->id }}">

                <div class="flex items-center justify-between">
                    <span class="font-bold text-slate-700">追加する担当班を選択（複数可）</span>
                    <div class="flex items-center gap-2">
                        <button type="button" id="btn-bulk-select-all-sections" class="text-[11px] font-bold text-indigo-600 hover:underline cursor-pointer">全選択</button>
                        <button type="button" id="btn-bulk-clear-sections" class="text-[11px] font-bold text-slate-500 hover:underline cursor-pointer">全解除</button>
                    </div>
                </div>

                <div class="max-h-60 overflow-y-auto rounded-xl border border-slate-200 bg-slate-50/50 p-2 grid grid-cols-1 sm:grid-cols-2 gap-1.5">
                    @foreach($availableMasterSections as $master)
                        <label class="flex items-center gap-2 rounded-lg border border-slate-200 bg-white p-2 hover:bg-indigo-50/50 cursor-pointer">
                            <input type="checkbox" name="section_ids[]" value="{{ $master->id }}"
                                   class="js-bulk-section-checkbox rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 h-3.5 w-3.5">
                            <span class="truncate font-bold text-slate-800">{{ $master->presenter()->iconLabel() }} {{ $master->name }}</span>
                            <span class="ml-auto shrink-0 text-[9px] text-slate-500">{{ $master->presenter()->sectionTypeShortLabel() }}</span>
                        </label>
                    @endforeach
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                    <x-ui.button variant="secondary" data-close-target="#modal-section-add">キャンセル</x-ui.button>
                    <x-ui.button type="submit" variant="primary">選択した班を一括追加</x-ui.button>
                </div>
            </form>
        @endif
    </div>
</x-ui.modal>
