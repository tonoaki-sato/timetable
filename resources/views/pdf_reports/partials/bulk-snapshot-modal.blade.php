<!-- 選択帳票 一括確定保存モーダル -->
<x-ui.modal id="modal-bulk-snapshot" title="選択帳票の一括確定保存" icon="📦" maxWidth="lg">
    <form id="form-bulk-snapshot" action="{{ route('pdf-reports.snapshots.bulk-store') }}" method="POST"
        data-disable-on-submit="一括PDF生成・保存中..." class="space-y-3.5 text-xs">
        @csrf
        <input type="hidden" name="festival_edition_id" value="{{ $center->edition->id }}">
        <input type="hidden" name="staff_scope" value="{{ $center->staffScope }}">
        @if($center->targetDate)
            <input type="hidden" name="target_date" value="{{ $center->targetDate }}">
        @endif

        <div id="bulk-snap-hidden-inputs"></div>

        <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl space-y-1.5">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold text-slate-600">保存対象の帳票（同一パックとして保存）</span>
                <span id="bulk-snap-modal-count" class="text-[11px] font-bold text-indigo-700 font-mono">0件</span>
            </div>
            <ul id="bulk-snap-selected-list" class="max-h-36 overflow-y-auto space-y-1 text-[11px] text-slate-700 pl-4 list-disc"></ul>
        </div>

        <div>
            <label for="bulk-snap-version-label" class="block font-bold text-slate-700 mb-1">
                共通版名・パック名 <span class="text-red-500">*</span>
            </label>
            <input type="text" id="bulk-snap-version-label" name="version_label" required maxlength="100"
                value="{{ $center->edition->year }}年 実行委確定パック {{ now()->format('m/d') }}"
                placeholder="例: 2026年 実行委最終確定パック"
                class="w-full px-3 py-2 border border-slate-300 rounded-lg text-xs text-slate-900 focus:outline-hidden focus:ring-2 focus:ring-indigo-500">
        </div>

        <div class="p-3 bg-amber-50 border border-amber-200 rounded-xl">
            <label class="flex items-start space-x-2 cursor-pointer">
                <input type="checkbox" name="include_sensitive" value="1"
                    class="mt-0.5 w-4 h-4 rounded border-amber-400 text-amber-600 focus:ring-amber-500">
                <span>
                    <strong class="text-amber-900 block">対象帳票に個人情報・機微情報を含める（管理者・オペレーター限定）</strong>
                    <span class="text-[11px] text-amber-800">チェックを外すと、対応帳票はすべて機微情報をマスクして保存します。</span>
                </span>
            </label>
        </div>

        <div>
            <label for="bulk-snap-notes" class="block font-bold text-slate-700 mb-1">共通メモ（任意）</label>
            <textarea id="bulk-snap-notes" name="notes" rows="2" maxlength="1000"
                placeholder="この一括確定パックの用途・備考"
                class="w-full px-3 py-2 border border-slate-300 rounded-lg text-xs text-slate-900 focus:outline-hidden focus:ring-2 focus:ring-indigo-500"></textarea>
        </div>

        <p class="text-[11px] text-slate-500">
            ※帳票数によっては生成に数十秒かかる場合があります。送信後は完了画面まで閉じずにお待ちください。
        </p>

        <div class="pt-2 flex items-center justify-end space-x-2 border-t border-slate-100">
            <x-ui.button variant="secondary" type="button" data-close-target="#modal-bulk-snapshot">キャンセル</x-ui.button>
            <x-ui.button variant="primary" type="submit">📦 一括生成して保存</x-ui.button>
        </div>
    </form>
</x-ui.modal>
