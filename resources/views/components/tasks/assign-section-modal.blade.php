@props([
    'activeSections',
])

<div id="assign-section-modal"
     class="fixed inset-0 z-50 overflow-y-auto hidden"
     role="dialog"
     aria-modal="true"
     aria-labelledby="assign-section-modal-title">
    <div class="flex min-h-screen items-end justify-center px-4 pt-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs transition-opacity js-modal-close"
             data-modal-target="assign-section-modal"></div>
        <span class="hidden sm:inline-block sm:h-screen sm:align-middle" aria-hidden="true">&#8203;</span>

        <div class="relative inline-block w-full max-w-md transform overflow-hidden rounded-2xl bg-white text-left align-bottom shadow-xl ring-1 ring-slate-200 transition-all sm:my-8 sm:align-middle">
            <form id="assign-section-form" method="POST" action="">
                @csrf
                @method('PATCH')

                <div class="flex items-center justify-between border-b border-slate-100 bg-slate-50/70 px-6 py-4">
                    <div class="flex items-center gap-2">
                        <span class="text-base">🏷️</span>
                        <h3 id="assign-section-modal-title" class="text-base font-bold text-slate-900">
                            担当班の割当・変更
                        </h3>
                    </div>
                    <button type="button"
                            class="js-modal-close rounded-lg p-1.5 text-slate-400 hover:bg-slate-200/70 hover:text-slate-700 transition cursor-pointer"
                            data-modal-target="assign-section-modal"
                            aria-label="閉じる">✕</button>
                </div>

                <div class="px-6 py-5 space-y-4 text-xs">
                    <div class="rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5">
                        <div class="text-[11px] font-bold text-slate-500">対象タスクグループ</div>
                        <div id="assign-section-group-name" class="mt-0.5 text-sm font-bold text-slate-900">-</div>
                    </div>

                    <div>
                        <label for="assign-section-select" class="block font-bold text-slate-700 mb-1">
                            割り当てる担当班
                        </label>
                        <select id="assign-section-select"
                                name="section_id"
                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200">
                            <option value="">-- 担当班を解除（未割当にする） --</option>
                            @foreach($activeSections as $section)
                                <option value="{{ $section->id }}"
                                        data-section-type="{{ $section->section_type_enum->value }}">
                                    {{ $section->presenter()->iconLabel() }} {{ $section->name }}（{{ $section->presenter()->sectionTypeShortLabel() }}）
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div id="assign-section-timeslot-warning"
                         class="hidden rounded-xl border border-amber-300 bg-amber-50 px-3.5 py-2.5 text-[11px] text-amber-900 leading-relaxed">
                        ⚠️ 個別時間帯担当の班へ割り当てるため、このグループ内の定常タスク <strong id="assign-section-routine-count" class="font-mono">0</strong> 件は自動的に「スポット」へ変換されます。
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 border-t border-slate-100 bg-slate-50 px-6 py-4">
                    <button type="button"
                            class="js-modal-close rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-100 transition cursor-pointer"
                            data-modal-target="assign-section-modal">キャンセル</button>
                    <button type="submit"
                            class="rounded-lg bg-indigo-600 px-5 py-2 text-xs font-bold text-white shadow-sm hover:bg-indigo-700 transition cursor-pointer">
                        割当を保存
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
