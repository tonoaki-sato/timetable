<x-ui.modal id="modal-walk-in" title="当日飛び込み登録＆即時配置" icon="🆕" max-width="md">
    {{-- 入力フォーム画面 --}}
    <form id="walk-in-form" action="{{ route('assignments.walk-in.store') }}" method="POST" class="space-y-3.5 text-xs">
        @csrf
        <input type="hidden" name="festival_edition_id" value="{{ $edition->id }}">
        <input type="hidden" name="target_date" value="{{ $targetDateStr }}">

        <div id="walk-in-error" class="hidden rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-rose-800 font-bold"></div>

        <p class="text-[11px] text-slate-600 leading-relaxed">
            登録と同時に「スタッフ作成」「選択班への当日配置」「受付済記録」を行い、そのままマイシフトQRコードを提示できます。
        </p>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label for="walk-in-name" class="block font-bold text-slate-700 mb-1">氏名 <span class="text-red-600">*</span></label>
                <input type="text" id="walk-in-name" name="name" required maxlength="100"
                       placeholder="例: 山田 太郎"
                       class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-indigo-500 focus:outline-none">
            </div>
            <div>
                <label for="walk-in-kana" class="block font-bold text-slate-700 mb-1">フリガナ <span class="text-red-600">*</span></label>
                <input type="text" id="walk-in-kana" name="kana" required maxlength="100"
                       placeholder="例: ヤマダ タロウ"
                       class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-indigo-500 focus:outline-none">
            </div>
        </div>

        <div>
            <label for="walk-in-affiliation" class="block font-bold text-slate-700 mb-1">所属・紹介元（任意）</label>
            <input type="text" id="walk-in-affiliation" name="affiliation" maxlength="100"
                   placeholder="例: 当日ボランティア、〇〇会"
                   class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-indigo-500 focus:outline-none">
        </div>

        <div>
            <label for="walk-in-section-id" class="block font-bold text-slate-700 mb-1">配置先班 <span class="text-red-600">*</span></label>
            <select id="walk-in-section-id" name="edition_section_id" required
                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-indigo-500 focus:outline-none">
                @foreach($editionSections as $el)
                    <option value="{{ $el->id }}" @selected($defaultHqSection && (int) $defaultHqSection->id === (int) $el->id)>
                        {{ $el->presenter()->iconLabel() }} {{ $el->name }}{{ $el->isHeadquarters() ? '（本部待機・推奨）' : '' }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="space-y-1.5">
            <div class="font-bold text-slate-700">配布物チェック</div>
            <div class="flex flex-wrap gap-2">
                <label class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 cursor-pointer">
                    <input type="checkbox" name="badge_distributed" value="1" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 h-3.5 w-3.5">
                    <span>名札（任意）</span>
                </label>
                <label class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 cursor-pointer">
                    <input type="checkbox" name="happi_distributed" value="1" checked class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 h-3.5 w-3.5">
                    <span>陣羽織</span>
                </label>
                <label class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 cursor-pointer">
                    <input type="checkbox" name="materials_distributed" value="1" checked class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 h-3.5 w-3.5">
                    <span>資料（心得・会場図）</span>
                </label>
            </div>
        </div>

        <div>
            <label for="walk-in-notes" class="block font-bold text-slate-700 mb-1">メモ（任意）</label>
            <input type="text" id="walk-in-notes" name="notes" maxlength="255"
                   placeholder="例: 午後15時まで参加可能"
                   class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-indigo-500 focus:outline-none">
        </div>

        <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
            <x-ui.button variant="secondary" data-close-target="#modal-walk-in">キャンセル</x-ui.button>
            <button type="submit" id="walk-in-submit-btn"
                    class="rounded-xl bg-emerald-600 hover:bg-emerald-700 px-4 py-2 text-xs font-bold text-white shadow-xs transition cursor-pointer">
                登録してQRを表示
            </button>
        </div>
    </form>

    {{-- 登録完了・QR提示画面 --}}
    <div id="walk-in-qr-result" class="hidden space-y-4 text-center text-xs">
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-emerald-800 font-bold">
            ✅ 登録・即時配置・受付済にしました
        </div>
        <div>
            <div id="walk-in-result-name" class="text-base font-black text-slate-900"></div>
            <div id="walk-in-result-section" class="text-xs font-bold text-indigo-700 mt-0.5"></div>
        </div>
        <div id="walk-in-result-qr" class="mx-auto inline-flex items-center justify-center rounded-2xl border border-slate-200 bg-white p-3 shadow-xs"></div>
        <p class="text-[11px] text-slate-600">
            ご本人のスマホでQRを読み取り、個別ページをブックマークしていただくようご案内ください。
        </p>
        <div class="flex items-center justify-center gap-2 pt-2 border-t border-slate-100">
            <button type="button" id="walk-in-copy-url-btn"
                    class="rounded-xl border border-indigo-200 bg-indigo-50 hover:bg-indigo-100 px-3 py-2 text-xs font-bold text-indigo-700 cursor-pointer">
                URLをコピー
            </button>
            <button type="button" id="walk-in-done-reload-btn"
                    class="rounded-xl bg-indigo-600 hover:bg-indigo-700 px-4 py-2 text-xs font-bold text-white cursor-pointer">
                一覧を更新して閉じる
            </button>
        </div>
    </div>
</x-ui.modal>
