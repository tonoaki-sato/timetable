@props([
    'allGroups',
    'defaultTaskDate' => '',
])

@php
    $isCommonFormError = $errors->any() && old('_form') === 'common_task';
    $oldSelectedIds = collect(old('task_group_ids', []))->map(fn ($id) => (int) $id)->all();
    $oldTaskType = $isCommonFormError ? old('task_type', 'spot') : 'spot';
    $fallbackDate = $defaultTaskDate !== '' ? $defaultTaskDate : now()->toDateString();
@endphp

<div id="common-create-modal"
     class="fixed inset-0 z-50 overflow-y-auto hidden"
     role="dialog"
     aria-modal="true"
     aria-labelledby="common-create-modal-title"
     data-reopen-on-error="{{ $isCommonFormError ? '1' : '0' }}">
    <div class="flex min-h-screen items-end justify-center px-4 pt-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs transition-opacity js-modal-close"
             data-modal-target="common-create-modal"></div>
        <span class="hidden sm:inline-block sm:h-screen sm:align-middle" aria-hidden="true">&#8203;</span>

        <div class="relative inline-block w-full max-w-2xl transform overflow-hidden rounded-2xl bg-white text-left align-bottom shadow-xl ring-1 ring-slate-200 transition-all sm:my-8 sm:align-middle">
            <form id="common-create-form" method="POST" action="{{ route('tasks.common.store') }}">
                @csrf
                <input type="hidden" name="_form" value="common_task">

                <div class="flex items-center justify-between border-b border-slate-100 bg-indigo-50/60 px-6 py-4">
                    <div class="flex items-center gap-2.5">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-600 text-white text-sm">🌐</span>
                        <div>
                            <h3 id="common-create-modal-title" class="text-base font-bold text-slate-900">
                                共通タスクの一括登録
                            </h3>
                            <p class="text-[11px] text-slate-600">全体朝礼・昼休憩・撤収など複数グループへ同一日時のタスクをまとめて登録します</p>
                        </div>
                    </div>
                    <button type="button"
                            class="js-modal-close rounded-lg p-1.5 text-slate-400 hover:bg-slate-200/70 hover:text-slate-700 transition cursor-pointer"
                            data-modal-target="common-create-modal"
                            aria-label="閉じる">✕</button>
                </div>

                @if($isCommonFormError)
                    <div id="common-modal-server-errors" class="mx-6 mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-800">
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
                        <label for="common-task-title" class="block text-xs font-bold text-slate-700 mb-1">
                            タスク名 <span class="text-rose-500">*</span>
                        </label>
                        <input id="common-task-title"
                               type="text"
                               name="title"
                               required
                               maxlength="255"
                               value="{{ $isCommonFormError ? old('title') : '' }}"
                               placeholder="例: 全体ミーティング"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-3 space-y-2">
                            <div class="text-[11px] font-bold text-slate-600">開始日時 <span class="text-rose-500">*</span></div>
                            <div class="grid grid-cols-5 gap-2">
                                <input id="common-task-start-date"
                                       type="date"
                                       name="start_date"
                                       required
                                       value="{{ $isCommonFormError ? old('start_date', $fallbackDate) : $fallbackDate }}"
                                       class="col-span-3 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200">
                                <input id="common-task-start-time"
                                       type="time"
                                       name="start_time"
                                       required
                                       value="{{ $isCommonFormError ? old('start_time', '07:00') : '07:00' }}"
                                       class="col-span-2 rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-xs text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200">
                            </div>
                        </div>

                        <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-3 space-y-2">
                            <div class="text-[11px] font-bold text-slate-600">終了日時 <span class="text-rose-500">*</span></div>
                            <div class="grid grid-cols-5 gap-2">
                                <input id="common-task-end-date"
                                       type="date"
                                       name="end_date"
                                       required
                                       value="{{ $isCommonFormError ? old('end_date', $fallbackDate) : $fallbackDate }}"
                                       class="col-span-3 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200">
                                <input id="common-task-end-time"
                                       type="time"
                                       name="end_time"
                                       required
                                       value="{{ $isCommonFormError ? old('end_time', '07:30') : '07:30' }}"
                                       class="col-span-2 rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-xs text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200">
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        <label class="inline-flex items-center gap-2 cursor-pointer select-none rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                            <input type="hidden" name="task_type" id="common-task-type-hidden" value="{{ $oldTaskType }}">
                            <input id="common-task-is-routine"
                                   type="checkbox"
                                   value="routine"
                                   @checked($oldTaskType === 'routine')
                                   class="h-4 w-4 rounded border-slate-300 text-sky-600 focus:ring-sky-500">
                            <span>🔄 定常業務として登録（時間割班のグループは自動的にスポット）</span>
                        </label>

                        <label class="inline-flex items-center gap-2 cursor-pointer select-none rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-rose-50/60">
                            <input type="checkbox"
                                   name="is_critical"
                                   value="1"
                                   @checked($isCommonFormError && old('is_critical'))
                                   class="h-4 w-4 rounded border-slate-300 text-rose-600 focus:ring-rose-500">
                            <span>🚨 最優先タスク</span>
                        </label>
                    </div>

                    <div>
                        <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                            <label class="text-xs font-bold text-slate-700">
                                登録対象のタスクグループ <span class="text-rose-500">*</span>
                                <span id="common-selected-count" class="ml-1.5 rounded-full bg-indigo-100 px-2 py-0.5 text-[11px] font-bold text-indigo-700">0件</span>
                            </label>
                            <div class="flex flex-wrap items-center gap-1.5">
                                <button type="button"
                                        id="common-select-fullday-btn"
                                        class="rounded-md border border-slate-200 bg-slate-50 px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-100 cursor-pointer">
                                    終日班のみ
                                </button>
                                <button type="button"
                                        id="common-select-unassigned-btn"
                                        class="rounded-md border border-amber-200 bg-amber-50 px-2.5 py-1 text-[11px] font-semibold text-amber-800 hover:bg-amber-100 cursor-pointer">
                                    未割当のみ
                                </button>
                                <button type="button"
                                        id="common-select-all-btn"
                                        class="rounded-md border border-slate-200 bg-slate-50 px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-100 cursor-pointer">
                                    全選択
                                </button>
                                <button type="button"
                                        id="common-deselect-all-btn"
                                        class="rounded-md border border-slate-200 bg-slate-50 px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-100 cursor-pointer">
                                    全解除
                                </button>
                            </div>
                        </div>

                        <div class="max-h-48 overflow-y-auto rounded-xl border border-slate-200 bg-slate-50/50 p-3 grid grid-cols-1 sm:grid-cols-2 gap-2">
                            @foreach($allGroups as $grp)
                                @php
                                    $isTimeSlot = $grp->isTimeSlotSection();
                                    $isUnassigned = $grp->isUnassigned();
                                    $isChecked = $isCommonFormError
                                        ? in_array($grp->id, $oldSelectedIds, true)
                                        : ! $isTimeSlot;
                                @endphp
                                <label class="flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs cursor-pointer hover:bg-indigo-50/40">
                                    <input type="checkbox"
                                           name="task_group_ids[]"
                                           value="{{ $grp->id }}"
                                           data-section-type="{{ $grp->section?->section_type_enum->value ?? 'unassigned' }}"
                                           @checked($isChecked)
                                           class="js-common-group-checkbox h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                    <span class="min-w-0 truncate font-semibold text-slate-800">
                                        {{ $grp->presenter()->iconLabel() }} {{ $grp->name }}
                                    </span>
                                    <span class="ml-auto shrink-0 rounded px-1.5 py-0.5 text-[10px] font-bold {{ $isUnassigned ? 'bg-amber-50 text-amber-700 border border-amber-200' : ($isTimeSlot ? 'bg-amber-100 text-amber-800' : 'bg-indigo-100 text-indigo-700') }}">
                                        {{ $isUnassigned ? '未割当' : ($isTimeSlot ? '時間割' : '終日') }}
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                        <div class="sm:col-span-5">
                            <label for="common-task-location" class="block text-xs font-bold text-slate-700 mb-1">
                                実施場所
                            </label>
                            <input id="common-task-location"
                                   type="text"
                                   name="location"
                                   maxlength="255"
                                   value="{{ $isCommonFormError ? old('location') : '' }}"
                                   placeholder="例: 本陣"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200">
                        </div>
                        <div class="sm:col-span-4">
                            <label for="common-task-required-people-count" class="block text-xs font-bold text-slate-700 mb-1">
                                目安人数（任意）
                            </label>
                            <div class="flex items-center gap-1.5">
                                <div class="relative flex-1">
                                    <input id="common-task-required-people-count"
                                           type="number"
                                           name="required_people_count"
                                           min="1"
                                           max="999"
                                           step="1"
                                           value="{{ $isCommonFormError ? old('required_people_count') : '' }}"
                                           placeholder="未設定"
                                           class="w-full rounded-lg border border-slate-300 px-2.5 py-2 pr-7 text-sm font-mono text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200">
                                    <span class="pointer-events-none absolute inset-y-0 right-2 flex items-center text-xs text-slate-500">名</span>
                                </div>
                                <label id="common-task-is-at-least-wrap"
                                       class="inline-flex shrink-0 items-center gap-1 cursor-pointer select-none rounded-lg border border-slate-200 bg-slate-50 px-2 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100">
                                    <input id="common-task-is-at-least"
                                           type="checkbox"
                                           name="is_at_least"
                                           value="1"
                                           @checked($isCommonFormError && old('required_people_count') && old('is_at_least'))
                                           class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                    <span>以上</span>
                                </label>
                            </div>
                        </div>
                        <div class="sm:col-span-3">
                            <label for="common-task-content" class="block text-xs font-bold text-slate-700 mb-1">
                                作業内容・メモ
                            </label>
                            <input id="common-task-content"
                                   type="text"
                                   name="content"
                                   value="{{ $isCommonFormError ? old('content') : '' }}"
                                   placeholder="連絡事項など"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200">
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2.5 border-t border-slate-100 bg-slate-50 px-6 py-4">
                    <button type="button"
                            class="js-modal-close rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-100 transition cursor-pointer"
                            data-modal-target="common-create-modal">キャンセル</button>
                    <button type="submit"
                            class="rounded-lg bg-indigo-600 px-5 py-2 text-xs font-bold text-white shadow-sm hover:bg-indigo-700 transition cursor-pointer">
                        一括登録する
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
