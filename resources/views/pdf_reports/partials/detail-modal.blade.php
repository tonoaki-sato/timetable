<!-- 帳票仕様詳細モーダル（閲覧専用） -->
<x-ui.modal id="modal-report-detail" title="帳票仕様・最新履歴" icon="📄" maxWidth="lg">
    <div class="space-y-3 text-xs">
        <div>
            <div class="flex flex-wrap items-center gap-1.5 mb-1">
                <span id="detail-category" class="inline-flex items-center px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 border border-slate-200 text-[10px] font-bold"></span>
                <span id="detail-paper" class="inline-flex items-center px-2 py-0.5 rounded bg-slate-100 text-slate-700 border border-slate-200 text-[10px] font-mono font-bold"></span>
                <span id="detail-scope" class="inline-flex items-center px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200 text-[10px] font-bold"></span>
                <span id="detail-sensitive-badge" class="hidden inline-flex items-center px-2 py-0.5 rounded-full bg-amber-50 text-amber-800 border border-amber-200 text-[10px] font-bold">個人情報含む</span>
            </div>
            <h4 id="detail-title" class="text-base font-bold text-slate-900"></h4>
            <p id="detail-subtitle" class="text-slate-500 mt-0.5"></p>
        </div>

        <dl class="divide-y divide-slate-100 border border-slate-200 rounded-xl overflow-hidden">
            <div class="px-3.5 py-2.5 bg-slate-50/60">
                <dt class="text-[11px] font-bold text-slate-500">主な用途</dt>
                <dd id="detail-purpose" class="text-slate-800 mt-0.5"></dd>
            </div>
            <div class="px-3.5 py-2.5">
                <dt class="text-[11px] font-bold text-slate-500">仕様イメージ・出力内容</dt>
                <dd id="detail-spec" class="text-slate-800 mt-0.5 leading-relaxed"></dd>
            </div>
            <div class="px-3.5 py-2.5 bg-slate-50/60 flex items-center justify-between gap-2">
                <dt class="text-[11px] font-bold text-slate-500">現在の対象件数</dt>
                <dd id="detail-count" class="font-mono font-bold text-slate-800"></dd>
            </div>
            <div class="px-3.5 py-2.5">
                <dt class="text-[11px] font-bold text-slate-500">最新確定版スナップショット</dt>
                <dd id="detail-latest-snapshot" class="text-slate-700 mt-0.5"></dd>
            </div>
        </dl>
    </div>

    <x-slot:footer>
        <x-ui.button variant="secondary" type="button" data-close-target="#modal-report-detail">閉じる</x-ui.button>
    </x-slot:footer>
</x-ui.modal>
