<!-- スタッフ新規登録・編集共通モーダル -->
<div id="modal-staff-form"
    data-store-url="{{ route('staff.store') }}"
    role="dialog"
    aria-modal="true"
    aria-labelledby="staff-form-modal-title"
    class="hidden fixed inset-0 z-50 overflow-y-auto">
    <div data-close-target="#modal-staff-form" class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs transition-opacity cursor-pointer"></div>

    <div class="flex min-h-full items-center justify-center p-4">
        <div class="relative flex flex-col max-h-[calc(100vh-2rem)] w-full sm:max-w-lg transform overflow-hidden rounded-2xl bg-white text-left shadow-xl transition-all border border-slate-200 z-10">
            <form id="staff-mutation-form" method="POST" action="{{ route('staff.store') }}" class="flex flex-col flex-1 min-h-0 overflow-hidden">
                @csrf
                <input type="hidden" name="_method" id="staff-form-method" value="POST">

                <!-- ヘッダー -->
                <div class="px-5 py-4 bg-slate-50/80 border-b border-slate-100 flex items-center justify-between gap-3 shrink-0">
                    <div class="flex items-center space-x-2 min-w-0">
                        <span id="staff-form-modal-icon" class="text-lg shrink-0">➕</span>
                        <h3 id="staff-form-modal-title" class="text-sm font-bold text-slate-800 truncate">新規スタッフ登録</h3>
                    </div>
                    <button type="button" data-close-target="#modal-staff-form" aria-label="閉じる"
                        class="text-slate-400 hover:text-slate-600 transition text-lg leading-none p-1 shrink-0 cursor-pointer">
                        ✕
                    </button>
                </div>

                <!-- ボディ -->
                <div class="p-5 space-y-4 text-xs flex-1 min-h-0 overflow-y-auto">
                    <!-- バリデーションエラー表示 -->
                    <div id="staff-form-errors" class="hidden p-3 bg-red-50 border border-red-200 text-red-700 rounded-xl text-xs"></div>

                    <!-- 氏名 -->
                    <div>
                        <label for="staff-form-name" class="block text-xs font-bold text-slate-700 mb-1">
                            氏名 <span class="text-red-500">*</span>
                        </label>
                        <input type="text" id="staff-form-name" name="name" required maxlength="255"
                            placeholder="例: 山田 太郎"
                            class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded-lg text-xs text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>

                    <!-- フリガナ -->
                    <div>
                        <label for="staff-form-kana" class="block text-xs font-bold text-slate-700 mb-1">
                            フリガナ
                        </label>
                        <input type="text" id="staff-form-kana" name="kana" maxlength="255"
                            placeholder="例: ヤマダ タロウ"
                            class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded-lg text-xs text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>

                    <!-- 所属団体・地域会等 -->
                    <div>
                        <label for="staff-form-affiliation" class="block text-xs font-bold text-slate-700 mb-1">
                            所属団体・地域会等
                        </label>
                        <input type="text" id="staff-form-affiliation" name="affiliation" maxlength="100"
                            placeholder="例: 中央商店街振興会 / 青葉大学ボランティア部 / 一般公募"
                            class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded-lg text-xs text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>

                    <!-- 属性 -->
                    <div>
                        <label for="staff-form-attribute" class="block text-xs font-bold text-slate-700 mb-1">
                            属性
                        </label>
                        <select id="staff-form-attribute" name="staff_attribute"
                            class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded-lg text-xs text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            @foreach($staffAttributeOptions as $value => $label)
                                <option value="{{ $value }}" {{ $value === \App\Enums\StaffAttribute::General->value ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- 稼働状態 -->
                    <div class="pt-1">
                        <input type="hidden" name="is_active" value="0">
                        <label class="inline-flex items-center space-x-2 cursor-pointer select-none">
                            <input type="checkbox" id="staff-form-is-active" name="is_active" value="1" checked
                                class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 h-4 w-4">
                            <span class="text-xs font-bold text-slate-700">稼働可能スタッフとして登録する</span>
                        </label>
                        <p class="text-[11px] text-slate-400 mt-0.5 pl-6">チェックを外すとタスクのアサイン候補に表示されなくなります。</p>
                    </div>
                </div>

                <!-- フッター -->
                <div class="px-5 py-3 bg-slate-50 border-t border-slate-100 flex items-center justify-end space-x-2 shrink-0">
                    <x-ui.button variant="secondary" data-close-target="#modal-staff-form">キャンセル</x-ui.button>
                    <x-ui.button type="submit" variant="primary" id="staff-form-submit-btn">スタッフを登録する</x-ui.button>
                </div>
            </form>
        </div>
    </div>
</div>
