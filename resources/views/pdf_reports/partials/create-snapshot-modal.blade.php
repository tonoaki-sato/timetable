<!-- 単体スナップショット確定保存モーダル -->
<x-ui.modal id="modal-create-snapshot" title="確定版スナップショット保存" icon="💾" maxWidth="lg">
    <form id="form-create-snapshot" action="{{ route('pdf-reports.snapshots.store') }}" method="POST"
        data-disable-on-submit="PDF生成・保存中..." class="space-y-3.5 text-xs">
        @csrf
        <input type="hidden" name="festival_edition_id" value="{{ $center->edition->id }}">
        <input type="hidden" name="report_key" id="create-snap-report-key" value="">
        <input type="hidden" name="target_id" id="create-snap-target-id" value="">
        <input type="hidden" name="staff_scope" value="{{ $center->staffScope }}">
        @if($center->targetDate)
            <input type="hidden" name="target_date" value="{{ $center->targetDate }}">
        @endif

        <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl">
            <div class="text-[11px] font-bold text-slate-500">保存対象</div>
            <div id="create-snap-report-title" class="text-sm font-bold text-slate-900 mt-0.5"></div>
            <div class="text-[11px] text-slate-500 mt-0.5">{{ $center->edition->name }}（{{ $center->edition->year }}年）</div>
        </div>

        <div>
            <label for="create-snap-version-label" class="block font-bold text-slate-700 mb-1">
                版名・用途ラベル <span class="text-red-500">*</span>
            </label>
            <input type="text" id="create-snap-version-label" name="version_label" required maxlength="100"
                value="{{ $center->edition->year }}年 確定版 {{ now()->format('m/d') }}"
                placeholder="例: 2026年 実行委最終確定版、保健所提出版"
                class="w-full px-3 py-2 border border-slate-300 rounded-lg text-xs text-slate-900 focus:outline-hidden focus:ring-2 focus:ring-indigo-500">
        </div>

        <div id="create-snap-sensitive-wrap" class="hidden p-3 bg-amber-50 border border-amber-200 rounded-xl space-y-1">
            <label class="flex items-start space-x-2 cursor-pointer">
                <input type="checkbox" name="include_sensitive" value="1" id="create-snap-include-sensitive"
                    class="mt-0.5 w-4 h-4 rounded border-amber-400 text-amber-600 focus:ring-amber-500">
                <span>
                    <strong class="text-amber-900 block">連絡先などの機微情報を含めて保存する（管理者・オペレーター限定）</strong>
                    <span class="text-[11px] text-amber-800">チェックを外すと機微情報をマスクして保存し、閲覧者アカウントでもダウンロード可能になります。</span>
                </span>
            </label>
        </div>

        <div>
            <label for="create-snap-notes" class="block font-bold text-slate-700 mb-1">メモ（任意）</label>
            <textarea id="create-snap-notes" name="notes" rows="3" maxlength="1000"
                placeholder="保存理由・提出先・前回版からの変更点など"
                class="w-full px-3 py-2 border border-slate-300 rounded-lg text-xs text-slate-900 focus:outline-hidden focus:ring-2 focus:ring-indigo-500"></textarea>
        </div>

        <div class="pt-2 flex items-center justify-end space-x-2 border-t border-slate-100">
            <x-ui.button variant="secondary" type="button" data-close-target="#modal-create-snapshot">キャンセル</x-ui.button>
            <x-ui.button variant="primary" type="submit">💾 生成して保存</x-ui.button>
        </div>
    </form>
</x-ui.modal>
