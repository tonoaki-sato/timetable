@props([
    'timetable',
    'timetableLanes',
])

@php
    $isCommonFormError = $errors->any() && in_array(old('_form'), ['common-task', 'common_task'], true);
    $oldSelectedIds = collect(old('timetable_lane_ids', []))->map(fn ($id) => (int) $id)->all();
    $oldTaskType = $isCommonFormError ? old('task_type', 'spot') : 'spot';
@endphp

<div id="common-create-modal"
     class="fixed inset-0 z-50 overflow-y-auto hidden"
     role="dialog"
     aria-modal="true"
     aria-labelledby="common-create-modal-title"
     data-reopen-on-error="{{ $isCommonFormError ? '1' : '0' }}">
    <div class="flex min-h-screen items-end justify-center px-4 pt-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px] transition-opacity js-modal-close"
             data-modal-target="common-create-modal"></div>

        <span class="hidden sm:inline-block sm:h-screen sm:align-middle" aria-hidden="true">&#8203;</span>

        <div class="relative inline-block w-full max-w-2xl transform overflow-hidden rounded-2xl bg-white text-left align-bottom shadow-2xl ring-1 ring-slate-200 transition-all sm:my-8 sm:align-middle">
            <form id="common-create-form"
                  method="POST"
                  action="{{ route('timetable-tasks.common.store') }}">
                @csrf
                <input type="hidden" name="timetable_id" value="{{ $timetable->id }}">
                <input type="hidden" name="_form" value="common_task">

                {{-- ヘッダー --}}
                <div class="flex items-center justify-between border-b border-slate-100 bg-indigo-50/60 px-6 py-4">
                    <div class="flex items-center gap-2.5">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-600 text-white text-sm">🌐</span>
                        <div>
                            <h3 id="common-create-modal-title" class="text-base font-bold text-slate-900">
                                共通タスクの一括登録
                            </h3>
                            <p class="text-[11px] text-slate-600">全体朝礼・昼休憩・撤収など複数班へ同一タスクをまとめて作成します</p>
                        </div>
                    </div>
                    <button type="button"
                            class="js-modal-close rounded-lg p-1.5 text-slate-400 hover:bg-slate-200/70 hover:text-slate-700 transition"
                            data-modal-target="common-create-modal"
                            aria-label="閉じる">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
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
                    {{-- タスク名 --}}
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
                               placeholder="例: 全体朝礼・終了後ミーティング"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200">
                    </div>

                    {{-- 時間帯・必要人員 --}}
                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-start">
                        <div class="sm:col-span-3">
                            <label for="common-task-start" class="block text-xs font-bold text-slate-700 mb-1">
                                開始時刻 <span class="text-rose-500">*</span>
                            </label>
                            <input id="common-task-start"
                                   type="time"
                                   name="start_time"
                                   required
                                   value="{{ $isCommonFormError ? old('start_time', '08:30') : '08:30' }}"
                                   class="js-start-time w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200">
                        </div>

                        <div class="sm:col-span-3">
                            <label for="common-task-end" class="block text-xs font-bold text-slate-700 mb-1">
                                終了時刻 <span class="text-rose-500">*</span>
                            </label>
                            <input id="common-task-end"
                                   type="time"
                                   name="end_time"
                                   required
                                   value="{{ $isCommonFormError ? old('end_time', '09:00') : '09:00' }}"
                                   class="js-end-time w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200">
                        </div>

                        <div class="sm:col-span-6">
                            <label for="common-task-people" class="block text-xs font-bold text-slate-700 mb-1">
                                必要人員（各班あたり） <span class="text-rose-500">*</span>
                            </label>
                            <div class="flex items-center gap-3">
                                <div class="relative w-28">
                                    <input id="common-task-people"
                                           type="number"
                                           name="required_people_count"
                                           min="0"
                                           max="999"
                                           required
                                           value="{{ $isCommonFormError ? old('required_people_count', 1) : 1 }}"
                                           class="w-full rounded-lg border border-slate-300 px-3 py-2 pr-8 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200">
                                    <span class="pointer-events-none absolute inset-y-0 right-2.5 flex items-center text-xs text-slate-500">名</span>
                                </div>
                                <label class="inline-flex items-center gap-1.5 cursor-pointer select-none rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100">
                                    <input id="common-task-is-at-least"
                                           type="checkbox"
                                           name="is_at_least"
                                           value="1"
                                           @checked($isCommonFormError && old('is_at_least'))
                                           class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                    <span>以上（〇〇名以上）</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    {{-- オプション：定常業務 / 最優先 --}}
                    <div class="flex flex-wrap items-center gap-3">
                        <label class="inline-flex items-center gap-2 cursor-pointer select-none rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                            <input type="hidden" name="task_type" id="common-task-type-hidden" value="{{ $oldTaskType }}">
                            <input id="common-task-is-routine"
                                   type="checkbox"
                                   value="routine"
                                   @checked($oldTaskType === 'routine')
                                   class="h-4 w-4 rounded border-slate-300 text-sky-600 focus:ring-sky-500">
                            <span>🔄 定常業務として登録（時間割班は自動的にスポットとして登録）</span>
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

                    {{-- 登録対象の担当班（2階層チェックボックス・終日班はデフォルトON） --}}
                    <div>
                        <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                            <label class="text-xs font-bold text-slate-700">
                                登録対象の担当班 <span class="text-rose-500">*</span>
                                <span id="common-selected-count" class="ml-1.5 rounded-full bg-indigo-100 px-2 py-0.5 text-[11px] font-bold text-indigo-700">0班</span>
                            </label>
                            <div class="flex items-center gap-1.5">
                                <button type="button"
                                        id="common-select-fullday-btn"
                                        class="rounded-md border border-slate-200 bg-slate-50 px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-100">
                                    終日班のみ
                                </button>
                                <button type="button"
                                        id="common-select-all-btn"
                                        class="rounded-md border border-slate-200 bg-slate-50 px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-100">
                                    全選択
                                </button>
                                <button type="button"
                                        id="common-deselect-all-btn"
                                        class="rounded-md border border-slate-200 bg-slate-50 px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-100">
                                    全解除
                                </button>
                            </div>
                        </div>

                        <div class="max-h-48 overflow-y-auto rounded-xl border border-slate-200 bg-slate-50/50 p-3 grid grid-cols-1 sm:grid-cols-2 gap-2">
                            @foreach($timetableLanes as $tl)
                                @php
                                    $isChild = $tl->hasParent();
                                    $isChecked = $isCommonFormError
                                        ? in_array($tl->id, $oldSelectedIds, true)
                                        : ! $tl->isTimeSlot();
                                @endphp
                                <label class="flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs cursor-pointer hover:bg-indigo-50/40 {{ $isChild ? 'sm:ml-4 border-dashed' : '' }}">
                                    <input type="checkbox"
                                           name="timetable_lane_ids[]"
                                           value="{{ $tl->id }}"
                                           data-lane-type="{{ $tl->lane_type }}"
                                           @checked($isChecked)
                                           class="js-common-lane-checkbox h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                    <span class="min-w-0 truncate font-semibold text-slate-800">
                                        @if($isChild)<span class="text-slate-400">└ </span>@endif
                                        {{ $tl->lane?->icon }} {{ $tl->lane?->name }}
                                    </span>
                                    <span class="ml-auto shrink-0 rounded px-1.5 py-0.5 text-[10px] font-bold {{ $tl->isTimeSlot() ? 'bg-amber-100 text-amber-800' : 'bg-indigo-100 text-indigo-700' }}">
                                        {{ $tl->isTimeSlot() ? '時間割' : '終日' }}
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    {{-- 場所・作業内容 --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="common-task-location" class="block text-xs font-bold text-slate-700 mb-1">
                                実施場所
                            </label>
                            <input id="common-task-location"
                                   type="text"
                                   name="location"
                                   maxlength="255"
                                   value="{{ $isCommonFormError ? old('location') : '' }}"
                                   placeholder="例: 本部テント前"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200">
                        </div>
                        <div>
                            <label for="common-task-content" class="block text-xs font-bold text-slate-700 mb-1">
                                作業内容・メモ
                            </label>
                            <input id="common-task-content"
                                   type="text"
                                   name="content"
                                   value="{{ $isCommonFormError ? old('content') : '' }}"
                                   placeholder="連絡事項や持ち物など"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200">
                        </div>
                    </div>
                </div>

                {{-- フッター --}}
                <div class="flex items-center justify-end gap-2.5 border-t border-slate-100 bg-slate-50 px-6 py-4">
                    <button type="button"
                            class="js-modal-close rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-100 transition"
                            data-modal-target="common-create-modal">
                        キャンセル
                    </button>
                    <button type="submit"
                            class="rounded-lg bg-indigo-600 px-5 py-2 text-xs font-bold text-white shadow-sm hover:bg-indigo-700 transition">
                        一括登録する
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
