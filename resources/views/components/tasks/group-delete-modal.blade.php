@props([
    'allGroups',
])

<div id="group-delete-modal"
     class="fixed inset-0 z-50 overflow-y-auto hidden"
     role="dialog"
     aria-modal="true"
     aria-labelledby="group-delete-modal-title">
    <div class="flex min-h-screen items-end justify-center px-4 pt-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs transition-opacity js-modal-close"
             data-modal-target="group-delete-modal"></div>
        <span class="hidden sm:inline-block sm:h-screen sm:align-middle" aria-hidden="true">&#8203;</span>

        <div class="relative inline-block w-full max-w-lg transform overflow-hidden rounded-2xl bg-white text-left align-bottom shadow-xl ring-1 ring-slate-200 transition-all sm:my-8 sm:align-middle">
            <form id="group-delete-form" method="POST" action="">
                @csrf
                @method('DELETE')

                <div class="flex items-center justify-between border-b border-slate-100 bg-rose-50/60 px-6 py-4">
                    <div class="flex items-center gap-2">
                        <span class="text-base">🗑️</span>
                        <h3 id="group-delete-modal-title" class="text-base font-bold text-slate-900">
                            タスクグループの削除
                        </h3>
                    </div>
                    <button type="button"
                            class="js-modal-close rounded-lg p-1.5 text-slate-400 hover:bg-slate-200/70 hover:text-slate-700 transition cursor-pointer"
                            data-modal-target="group-delete-modal"
                            aria-label="閉じる">✕</button>
                </div>

                <div class="px-6 py-5 space-y-4 text-xs">
                    <p class="text-slate-700">
                        タスクグループ「<strong id="group-delete-name" class="text-slate-900"></strong>」を削除します。
                    </p>

                    <div id="group-delete-empty-msg" class="hidden rounded-xl border border-slate-200 bg-slate-50 p-3 text-slate-600">
                        このグループに属するタスクはありません。そのまま削除できます。
                    </div>

                    <div id="group-delete-with-tasks-options" class="hidden space-y-3">
                        <div class="rounded-xl border border-amber-200 bg-amber-50 p-3 font-bold text-amber-800">
                            ⚠️ このグループには <span id="group-delete-tasks-count" class="font-mono">0</span> 件のタスクが属しています。タスクの扱いを選択してください。
                        </div>

                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 space-y-2">
                            <label for="group-delete-migrate-select" class="block font-bold text-slate-700">
                                方法A: 配下タスクを別グループへ移行して削除
                            </label>
                            <select id="group-delete-migrate-select"
                                    name="migrate_to_task_group_id"
                                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200">
                                <option value="">-- 移行先グループを選択 --</option>
                                @foreach($allGroups as $grp)
                                    <option value="{{ $grp->id }}">{{ $grp->presenter()->iconLabel() }} {{ $grp->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="rounded-xl border border-rose-200 bg-rose-50/70 p-3">
                            <label class="flex items-start gap-2 cursor-pointer">
                                <input type="checkbox"
                                       id="group-delete-cascade-checkbox"
                                       name="cascade_delete_tasks"
                                       value="1"
                                       class="mt-0.5 h-4 w-4 rounded border-rose-300 text-rose-600 focus:ring-rose-500">
                                <span class="text-rose-800">
                                    <strong>方法B: 配下タスクもまとめて完全に削除する</strong>
                                    <span class="block text-[11px] text-rose-600 mt-0.5">この操作は取り消せません。</span>
                                </span>
                            </label>
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 border-t border-slate-100 bg-slate-50 px-6 py-4">
                    <button type="button"
                            class="js-modal-close rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-100 transition cursor-pointer"
                            data-modal-target="group-delete-modal">キャンセル</button>
                    <button type="submit"
                            class="rounded-lg bg-rose-600 px-5 py-2 text-xs font-bold text-white shadow-sm hover:bg-rose-700 transition cursor-pointer">
                        削除する
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
