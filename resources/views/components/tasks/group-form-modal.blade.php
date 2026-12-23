@props([
    'activeSections',
    'colorOptions',
    'colorPaletteMap',
    'emojiPresets',
])

@php
    $isGroupFormError = $errors->any() && old('_form') === 'task-group-form';
    $oldMode = $isGroupFormError ? old('_mode', 'create') : 'create';
    $oldEditUrl = $isGroupFormError ? old('_edit_url', '') : '';
    $formAction = ($oldMode === 'edit' && $oldEditUrl !== '') ? $oldEditUrl : route('task-groups.store');
    $initialMethod = $oldMode === 'edit' ? 'PUT' : 'POST';
    $initialColor = $isGroupFormError ? old('color', 'slate') : 'indigo';
@endphp

<div id="group-form-modal"
     class="fixed inset-0 z-50 overflow-y-auto hidden"
     role="dialog"
     aria-modal="true"
     aria-labelledby="group-form-modal-title"
     data-store-url="{{ route('task-groups.store') }}"
     data-reopen-on-error="{{ $isGroupFormError ? '1' : '0' }}"
     data-old-mode="{{ $oldMode }}">
    <div class="flex min-h-screen items-end justify-center px-4 pt-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs transition-opacity js-modal-close"
             data-modal-target="group-form-modal"></div>
        <span class="hidden sm:inline-block sm:h-screen sm:align-middle" aria-hidden="true">&#8203;</span>

        <div class="relative inline-block w-full max-w-lg transform overflow-hidden rounded-2xl bg-white text-left align-bottom shadow-xl ring-1 ring-slate-200 transition-all sm:my-8 sm:align-middle">
            <form id="group-form" method="POST" action="{{ $formAction }}">
                @csrf
                <input type="hidden" name="_method" id="group-form-method" value="{{ $initialMethod }}">
                <input type="hidden" name="_form" value="task-group-form">
                <input type="hidden" name="_mode" id="group-form-mode" value="{{ $oldMode }}">
                <input type="hidden" name="_edit_url" id="group-form-edit-url" value="{{ $oldEditUrl }}">

                <div class="flex items-center justify-between border-b border-slate-100 bg-slate-50/70 px-6 py-4">
                    <div class="flex items-center gap-2">
                        <span id="group-form-modal-icon" class="text-base">📂</span>
                        <h3 id="group-form-modal-title" class="text-base font-bold text-slate-900">
                            {{ $oldMode === 'edit' ? 'タスクグループを編集' : 'タスクグループを追加' }}
                        </h3>
                    </div>
                    <button type="button"
                            class="js-modal-close rounded-lg p-1.5 text-slate-400 hover:bg-slate-200/70 hover:text-slate-700 transition cursor-pointer"
                            data-modal-target="group-form-modal"
                            aria-label="閉じる">✕</button>
                </div>

                @if($isGroupFormError)
                    <div class="mx-6 mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-800">
                        <p class="font-bold mb-1">入力内容を確認してください</p>
                        <ul class="list-disc list-inside space-y-0.5">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="px-6 py-5 space-y-4 text-xs">
                    <div>
                        <label for="group-form-name" class="block font-bold text-slate-700 mb-1">
                            グループ名 <span class="text-rose-500">*</span>
                        </label>
                        <input id="group-form-name"
                               type="text"
                               name="name"
                               required
                               maxlength="100"
                               value="{{ $isGroupFormError ? old('name') : '' }}"
                               placeholder="例: ちょうちん、カラーコーン、前日会場設営"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200">
                    </div>

                    <div>
                        <label for="group-form-section-id" class="block font-bold text-slate-700 mb-1">
                            担当班（任意・後から割当可）
                        </label>
                        <select id="group-form-section-id"
                                name="section_id"
                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200">
                            <option value="">-- 未割当（後から設定） --</option>
                            @foreach($activeSections as $section)
                                <option value="{{ $section->id }}"
                                        data-section-type="{{ $section->section_type_enum->value }}"
                                        @selected($isGroupFormError && (int) old('section_id') === $section->id)>
                                    {{ $section->presenter()->iconLabel() }} {{ $section->name }}（{{ $section->presenter()->sectionTypeShortLabel() }}）
                                </option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-[11px] text-slate-500">
                            ※ 担当班を未設定のまま保存し、後から「担当班割当」ボタンで設定・変更できます。
                        </p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="group-form-icon" class="block font-bold text-slate-700 mb-1">アイコン絵文字</label>
                            <input id="group-form-icon"
                                   type="text"
                                   name="icon"
                                   maxlength="50"
                                   value="{{ $isGroupFormError ? old('icon') : '' }}"
                                   placeholder="例: 🏮"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200">
                            <div class="mt-1.5 flex flex-wrap gap-1">
                                @foreach(array_slice($emojiPresets, 0, 12) as $emoji)
                                    <button type="button"
                                            class="js-group-emoji-btn px-1.5 py-0.5 rounded border border-slate-200 bg-slate-50 hover:bg-indigo-50 hover:border-indigo-300 text-xs cursor-pointer"
                                            data-emoji="{{ $emoji }}">{{ $emoji }}</button>
                                @endforeach
                            </div>
                        </div>

                        <div>
                            <label for="group-form-color" class="block font-bold text-slate-700 mb-1">識別カラー</label>
                            <select id="group-form-color"
                                    name="color"
                                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200">
                                @foreach($colorOptions as $value => $label)
                                    <option value="{{ $value }}" @selected($initialColor === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label for="group-form-description" class="block font-bold text-slate-700 mb-1">グループ概要・申し送り</label>
                        <textarea id="group-form-description"
                                  name="description"
                                  rows="2"
                                  placeholder="この業務グループ全体の概要や注意事項"
                                  class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200">{{ $isGroupFormError ? old('description') : '' }}</textarea>
                    </div>

                    <label class="inline-flex items-center gap-2 cursor-pointer">
                        <input id="group-form-is-active"
                               type="checkbox"
                               name="is_active"
                               value="1"
                               @checked(! $isGroupFormError || old('is_active'))
                               class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                        <span class="font-semibold text-slate-700">有効（新規タスク追加の候補に表示する）</span>
                    </label>
                </div>

                <div class="flex items-center justify-end gap-2 border-t border-slate-100 bg-slate-50 px-6 py-4">
                    <button type="button"
                            class="js-modal-close rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-100 transition cursor-pointer"
                            data-modal-target="group-form-modal">キャンセル</button>
                    <button type="submit"
                            id="group-form-submit-btn"
                            class="rounded-lg bg-indigo-600 px-5 py-2 text-xs font-bold text-white shadow-sm hover:bg-indigo-700 transition cursor-pointer">
                        {{ $oldMode === 'edit' ? '変更を保存' : 'グループを作成' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
