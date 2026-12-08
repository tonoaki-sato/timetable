@props([
    'timetable',
    'timetableLanes',
    'suggestedStartTimeByLane' => [],
])

@php
    $isTaskFormError = $errors->any() && old('_form') === 'task-form';
    $oldMode = $isTaskFormError ? old('_mode', 'create') : 'create';
    $oldEditUrl = $isTaskFormError ? old('_edit_url', '') : '';
    $formAction = ($oldMode === 'edit' && $oldEditUrl !== '')
        ? $oldEditUrl
        : route('timetable-tasks.store');
    $initialMethod = $oldMode === 'edit' ? 'PUT' : 'POST';
    $initialLaneId = $isTaskFormError ? (int) old('timetable_lane_id') : 0;
    $initialRoutineChecked = $isTaskFormError && old('task_type') === 'routine';
@endphp

<div id="task-form-modal"
     class="fixed inset-0 z-50 overflow-y-auto hidden"
     role="dialog"
     aria-modal="true"
     aria-labelledby="task-form-modal-title"
     data-store-url="{{ route('timetable-tasks.store') }}"
     data-reopen-on-error="{{ $isTaskFormError ? '1' : '0' }}"
     data-old-mode="{{ $oldMode }}"
     data-old-edit-url="{{ $oldEditUrl }}">
    <div class="flex min-h-screen items-end justify-center px-4 pt-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px] transition-opacity js-modal-close"
             data-modal-target="task-form-modal"></div>

        <span class="hidden sm:inline-block sm:h-screen sm:align-middle" aria-hidden="true">&#8203;</span>

        <div class="relative inline-block w-full max-w-2xl transform overflow-hidden rounded-2xl bg-white text-left align-bottom shadow-2xl ring-1 ring-slate-200 transition-all sm:my-8 sm:align-middle">
            <form id="task-form" method="POST" action="{{ $formAction }}">
                @csrf
                <input type="hidden" name="_method" id="task-form-method" value="{{ $initialMethod }}">
                <input type="hidden" name="timetable_id" value="{{ $timetable->id }}">
                <input type="hidden" name="_form" value="task-form">
                <input type="hidden" name="_mode" id="task-form-mode" value="{{ $oldMode }}">
                <input type="hidden" name="_edit_url" id="task-form-edit-url" value="{{ $oldEditUrl }}">

                {{-- ヘッダー --}}
                <div class="flex items-center justify-between border-b border-slate-100 bg-slate-50/70 px-6 py-4">
                    <div class="flex items-center gap-2.5">
                        <span id="task-form-modal-icon" class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-100 text-indigo-700 text-sm">📝</span>
                        <div>
                            <h3 id="task-form-modal-title" class="text-base font-bold text-slate-900">
                                {{ $oldMode === 'edit' ? 'タスクを編集' : 'タスクを追加' }}
                            </h3>
                            <p class="text-[11px] text-slate-500">担当班・時間帯・必要人員を設定します</p>
                        </div>
                    </div>
                    <button type="button"
                            class="js-modal-close rounded-lg p-1.5 text-slate-400 hover:bg-slate-200/70 hover:text-slate-700 transition"
                            data-modal-target="task-form-modal"
                            aria-label="閉じる">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                {{-- バリデーションエラー --}}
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
                    {{-- 担当班 --}}
                    <div>
                        <label for="task-form-lane-id" class="block text-xs font-bold text-slate-700 mb-1">
                            担当班 <span class="text-rose-500">*</span>
                        </label>
                        <select id="task-form-lane-id"
                                name="timetable_lane_id"
                                required
                                class="js-lane-select w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200">
                            <option value="">担当班を選択してください</option>
                            @foreach($timetableLanes as $tl)
                                @php
                                    $isChild = $tl->hasParent();
                                    $laneName = $tl->lane?->name ?? '担当班';
                                    $laneIcon = $tl->lane?->icon ? $tl->lane->icon . ' ' : '';
                                    $typeBadge = $tl->isTimeSlot() ? '時間割班' : '終日班';
                                    $label = ($isChild ? '　└ ' : '') . $laneIcon . $laneName . " ({$typeBadge})";
                                    $selected = $initialLaneId === $tl->id;
                                @endphp
                                <option value="{{ $tl->id }}"
                                        data-lane-type="{{ $tl->lane_type }}"
                                        data-suggested-start="{{ $suggestedStartTimeByLane[$tl->id] ?? '09:00' }}"
                                        data-parent-id="{{ $tl->parent_timetable_lane_id ?? '' }}"
                                        @selected($selected)>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                        <p id="task-form-lane-type-note" class="mt-1 hidden text-[11px] text-amber-700">
                            ※ 時間割班はスポット業務のみ登録できます（定常業務は終日班専用です）。
                        </p>
                    </div>

                    {{-- タスク名 --}}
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
                               placeholder="例: 西ゲート開門誘導・音響機材チェック"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200">
                    </div>

                    {{-- 時間帯・必要人員 --}}
                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-start">
                        <div class="sm:col-span-3">
                            <label for="task-form-start-time" class="block text-xs font-bold text-slate-700 mb-1">
                                開始時刻 <span class="text-rose-500">*</span>
                            </label>
                            <input id="task-form-start-time"
                                   type="time"
                                   name="start_time"
                                   required
                                   value="{{ $isTaskFormError ? old('start_time', '09:00') : '09:00' }}"
                                   class="js-start-time w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200">
                        </div>

                        <div class="sm:col-span-3">
                            <label for="task-form-end-time" class="block text-xs font-bold text-slate-700 mb-1">
                                終了時刻 <span class="text-rose-500">*</span>
                            </label>
                            <input id="task-form-end-time"
                                   type="time"
                                   name="end_time"
                                   required
                                   value="{{ $isTaskFormError ? old('end_time', '10:00') : '10:00' }}"
                                   class="js-end-time w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200">
                        </div>

                        <div class="sm:col-span-6">
                            <label for="task-form-required-people" class="block text-xs font-bold text-slate-700 mb-1">
                                必要人員 <span class="text-rose-500">*</span>
                            </label>
                            <div class="flex items-center gap-3">
                                <div class="relative w-28">
                                    <input id="task-form-required-people"
                                           type="number"
                                           name="required_people_count"
                                           min="0"
                                           max="999"
                                           required
                                           value="{{ $isTaskFormError ? old('required_people_count', 1) : 1 }}"
                                           class="w-full rounded-lg border border-slate-300 px-3 py-2 pr-8 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200">
                                    <span class="pointer-events-none absolute inset-y-0 right-2.5 flex items-center text-xs text-slate-500">名</span>
                                </div>
                                <label class="inline-flex items-center gap-1.5 cursor-pointer select-none rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100">
                                    <input id="task-form-is-at-least"
                                           type="checkbox"
                                           name="is_at_least"
                                           value="1"
                                           @checked($isTaskFormError && old('is_at_least'))
                                           class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                    <span>以上（〇〇名以上）</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    {{-- 時間重複警告バナー（JSで動的制御） --}}
                    <div id="task-form-overlap-warning"
                         class="hidden rounded-xl border border-amber-300 bg-amber-50 px-3.5 py-2.5 text-xs text-amber-900">
                    </div>

                    {{-- オプション行：定常業務トグル & 最優先フラグ --}}
                    <div class="flex flex-wrap items-center gap-3 pt-1">
                        <label id="task-form-routine-wrap"
                               class="inline-flex items-center gap-2 cursor-pointer select-none rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                            <input type="hidden" name="task_type" id="task-form-task-type-hidden" value="{{ $initialRoutineChecked ? 'routine' : 'spot' }}">
                            <input id="task-form-is-routine"
                                   type="checkbox"
                                   value="routine"
                                   @checked($initialRoutineChecked)
                                   class="js-routine-checkbox h-4 w-4 rounded border-slate-300 text-sky-600 focus:ring-sky-500">
                            <span>🔄 定常業務として登録（終日班のみ）</span>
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

                    {{-- 場所 --}}
                    <div>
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

                    {{-- 作業内容 --}}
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

                {{-- フッター --}}
                <div class="flex items-center justify-end gap-2.5 border-t border-slate-100 bg-slate-50 px-6 py-4">
                    <button type="button"
                            class="js-modal-close rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-100 transition"
                            data-modal-target="task-form-modal">
                        キャンセル
                    </button>
                    <button type="submit"
                            id="task-form-submit-btn"
                            class="rounded-lg bg-indigo-600 px-5 py-2 text-xs font-bold text-white shadow-sm hover:bg-indigo-700 transition">
                        {{ $oldMode === 'edit' ? '変更を保存' : '登録する' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
