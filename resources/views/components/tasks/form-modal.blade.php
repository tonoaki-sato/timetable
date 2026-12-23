@props([
    'allGroups',
    'suggestedStartByGroup' => [],
    'defaultTaskDate' => '',
])

@php
    $isTaskFormError = $errors->any() && old('_form') === 'task-form';
    $oldMode = $isTaskFormError ? old('_mode', 'create') : 'create';
    $oldEditUrl = $isTaskFormError ? old('_edit_url', '') : '';
    $formAction = ($oldMode === 'edit' && $oldEditUrl !== '') ? $oldEditUrl : route('tasks.store');
    $initialMethod = $oldMode === 'edit' ? 'PUT' : 'POST';
    $initialGroupId = $isTaskFormError ? (int) old('task_group_id') : 0;
    $initialRoutineChecked = $isTaskFormError && old('task_type') === 'routine';
    $fallbackDate = $defaultTaskDate !== '' ? $defaultTaskDate : now()->toDateString();
@endphp

<div id="task-form-modal"
     class="fixed inset-0 z-50 overflow-y-auto hidden"
     role="dialog"
     aria-modal="true"
     aria-labelledby="task-form-modal-title"
     data-store-url="{{ route('tasks.store') }}"
     data-default-date="{{ $fallbackDate }}"
     data-reopen-on-error="{{ $isTaskFormError ? '1' : '0' }}"
     data-old-mode="{{ $oldMode }}"
     data-old-edit-url="{{ $oldEditUrl }}">
    <div class="flex min-h-screen items-end justify-center px-4 pt-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs transition-opacity js-modal-close"
             data-modal-target="task-form-modal"></div>
        <span class="hidden sm:inline-block sm:h-screen sm:align-middle" aria-hidden="true">&#8203;</span>

        <div class="relative inline-block w-full max-w-2xl transform overflow-hidden rounded-2xl bg-white text-left align-bottom shadow-xl ring-1 ring-slate-200 transition-all sm:my-8 sm:align-middle">
            <form id="task-form" method="POST" action="{{ $formAction }}">
                @csrf
                <input type="hidden" name="_method" id="task-form-method" value="{{ $initialMethod }}">
                <input type="hidden" name="_form" value="task-form">
                <input type="hidden" name="_mode" id="task-form-mode" value="{{ $oldMode }}">
                <input type="hidden" name="_edit_url" id="task-form-edit-url" value="{{ $oldEditUrl }}">

                <div class="flex items-center justify-between border-b border-slate-100 bg-slate-50/70 px-6 py-4">
                    <div class="flex items-center gap-2.5">
                        <span id="task-form-modal-icon" class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-100 text-indigo-700 text-sm">📝</span>
                        <div>
                            <h3 id="task-form-modal-title" class="text-base font-bold text-slate-900">
                                {{ $oldMode === 'edit' ? 'タスクを編集' : 'タスクを追加' }}
                            </h3>
                            <p class="text-[11px] text-slate-500">タスクグループと開始・終了日時を設定します</p>
                        </div>
                    </div>
                    <button type="button"
                            class="js-modal-close rounded-lg p-1.5 text-slate-400 hover:bg-slate-200/70 hover:text-slate-700 transition cursor-pointer"
                            data-modal-target="task-form-modal"
                            aria-label="閉じる">✕</button>
                </div>

                @if($isTaskFormError)
                    <div class="mx-6 mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-800">
                        <p class="font-bold mb-1">入力内容を確認してください</p>
                        <ul class="list-disc list-inside space-y-0.5">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="px-6 py-5 space-y-4">
                    <div>
                        <label for="task-form-group-id" class="block text-xs font-bold text-slate-700 mb-1">
                            タスクグループ <span class="text-rose-500">*</span>
                        </label>
                        <select id="task-form-group-id"
                                name="task_group_id"
                                required
                                class="js-group-select w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200">
                            <option value="">タスクグループを選択してください</option>
                            @foreach($allGroups as $grp)
                                @php
                                    $suggested = $suggestedStartByGroup[$grp->id] ?? ['date' => $fallbackDate, 'time' => '09:00'];
                                    $sectionType = $grp->section?->section_type_enum->value ?? '';
                                    $sectionLabel = $grp->section ? $grp->section->name : '担当班未設定';
                                @endphp
                                <option value="{{ $grp->id }}"
                                        data-section-type="{{ $sectionType }}"
                                        data-suggested-date="{{ $suggested['date'] }}"
                                        data-suggested-start="{{ $suggested['time'] }}"
                                        @selected($initialGroupId === $grp->id)>
                                    {{ $grp->presenter()->iconLabel() }} {{ $grp->name }}（{{ $sectionLabel }}）
                                </option>
                            @endforeach
                        </select>
                        <p id="task-form-section-type-note" class="mt-1 hidden text-[11px] text-amber-700">
                            ※ 個別時間帯担当の班に割り当てられたグループはスポット業務のみ登録できます。
                        </p>
                    </div>

                    <div>
                        <label for="task-form-title" class="block text-xs font-bold text-slate-700 mb-1">
                            タスク名 <span class="text-rose-500">*</span>
                        </label>
                        <input id="task-form-title"
                               type="text"
                               name="title"
                               required
                               maxlength="255"
                               value="{{ $isTaskFormError ? old('title') : '' }}"
                               placeholder="例: 提灯の掲揚作業、会場前日搬入"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200">
                    </div>

                    {{-- 開始・終了日時（日跨ぎ対応） --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-3 space-y-2">
                            <div class="text-[11px] font-bold text-slate-600">開始日時 <span class="text-rose-500">*</span></div>
                            <div class="grid grid-cols-5 gap-2">
                                <input id="task-form-start-date"
                                       type="date"
                                       name="start_date"
                                       required
                                       value="{{ $isTaskFormError ? old('start_date', $fallbackDate) : $fallbackDate }}"
                                       class="col-span-3 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200">
                                <input id="task-form-start-time"
                                       type="time"
                                       name="start_time"
                                       required
                                       value="{{ $isTaskFormError ? old('start_time', '09:00') : '09:00' }}"
                                       class="col-span-2 rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-xs text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200">
                            </div>
                        </div>

                        <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-3 space-y-2">
                            <div class="text-[11px] font-bold text-slate-600">終了日時 <span class="text-rose-500">*</span></div>
                            <div class="grid grid-cols-5 gap-2">
                                <input id="task-form-end-date"
                                       type="date"
                                       name="end_date"
                                       required
                                       value="{{ $isTaskFormError ? old('end_date', $fallbackDate) : $fallbackDate }}"
                                       class="col-span-3 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200">
                                <input id="task-form-end-time"
                                       type="time"
                                       name="end_time"
                                       required
                                       value="{{ $isTaskFormError ? old('end_time', '10:00') : '10:00' }}"
                                       class="col-span-2 rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-xs text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200">
                            </div>
                        </div>
                    </div>

                    {{-- 日時重複警告バナー（JSで動的制御） --}}
                    <div id="task-form-overlap-warning"
                         class="hidden rounded-xl border border-amber-300 bg-amber-50 px-3.5 py-2.5 text-xs text-amber-900">
                    </div>

                    <div class="flex flex-wrap items-center gap-3 pt-1">
                        <label id="task-form-routine-wrap"
                               class="inline-flex items-center gap-2 cursor-pointer select-none rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                            <input type="hidden" name="task_type" id="task-form-task-type-hidden" value="{{ $initialRoutineChecked ? 'routine' : 'spot' }}">
                            <input id="task-form-is-routine"
                                   type="checkbox"
                                   value="routine"
                                   @checked($initialRoutineChecked)
                                   class="js-routine-checkbox h-4 w-4 rounded border-slate-300 text-sky-600 focus:ring-sky-500">
                            <span>🔄 定常業務として登録（終日班・未割当グループ）</span>
                        </label>

                        <label class="inline-flex items-center gap-2 cursor-pointer select-none rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-rose-50/60">
                            <input id="task-form-is-critical"
                                   type="checkbox"
                                   name="is_critical"
                                   value="1"
                                   @checked($isTaskFormError && old('is_critical'))
                                   class="h-4 w-4 rounded border-slate-300 text-rose-600 focus:ring-rose-500">
                            <span>🚨 最優先タスク</span>
                        </label>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                        <div class="sm:col-span-7">
                            <label for="task-form-location" class="block text-xs font-bold text-slate-700 mb-1">
                                実施場所
                            </label>
                            <input id="task-form-location"
                                   type="text"
                                   name="location"
                                   maxlength="255"
                                   value="{{ $isTaskFormError ? old('location') : '' }}"
                                   placeholder="例: 本部テント前・Aエリアステージ"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200">
                        </div>

                        <div class="sm:col-span-5">
                            <label for="task-form-required-people-count" class="block text-xs font-bold text-slate-700 mb-1">
                                目安人数（任意）
                            </label>
                            <div class="flex items-center gap-2">
                                <div class="relative flex-1">
                                    <input id="task-form-required-people-count"
                                           type="number"
                                           name="required_people_count"
                                           min="1"
                                           max="999"
                                           step="1"
                                           value="{{ $isTaskFormError ? old('required_people_count') : '' }}"
                                           placeholder="未設定"
                                           class="w-full rounded-lg border border-slate-300 px-3 py-2 pr-8 text-sm font-mono text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200">
                                    <span class="pointer-events-none absolute inset-y-0 right-2.5 flex items-center text-xs text-slate-500">名</span>
                                </div>
                                <label id="task-form-is-at-least-wrap"
                                       class="inline-flex shrink-0 items-center gap-1.5 cursor-pointer select-none rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100">
                                    <input id="task-form-is-at-least"
                                           type="checkbox"
                                           name="is_at_least"
                                           value="1"
                                           @checked($isTaskFormError && old('required_people_count') && old('is_at_least'))
                                           class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                    <span>以上</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label for="task-form-content" class="block text-xs font-bold text-slate-700 mb-1">
                            作業内容・注意事項
                        </label>
                        <textarea id="task-form-content"
                                  name="content"
                                  rows="3"
                                  placeholder="具体的な作業手順や持ち物、引き継ぎ事項があれば記入してください"
                                  class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200">{{ $isTaskFormError ? old('content') : '' }}</textarea>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2.5 border-t border-slate-100 bg-slate-50 px-6 py-4">
                    <button type="button"
                            class="js-modal-close rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-100 transition cursor-pointer"
                            data-modal-target="task-form-modal">キャンセル</button>
                    <button type="submit"
                            id="task-form-submit-btn"
                            class="rounded-lg bg-indigo-600 px-5 py-2 text-xs font-bold text-white shadow-sm hover:bg-indigo-700 transition cursor-pointer">
                        {{ $oldMode === 'edit' ? '変更を保存' : '登録する' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
