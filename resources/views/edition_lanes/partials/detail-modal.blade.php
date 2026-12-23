<!-- 1. 閲覧専用 詳細モーダル -->
<x-ui.modal id="modal-elane-detail" title="担当班体制の詳細" icon="🏷️" max-width="xl">
    <div class="space-y-4 text-xs">
        <div class="pb-3 border-b border-slate-100 space-y-1.5">
            <div class="flex flex-wrap items-center gap-2">
                <div id="detail-elane-name" class="text-sm font-bold text-slate-900">班名</div>
                <span id="detail-elane-type-badge" class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold border"></span>
            </div>
            <div id="detail-elane-parent-wrap" class="hidden text-[11px] text-slate-600">
                🏛️ 統括親班: <span id="detail-elane-parent" class="font-bold text-slate-800"></span>
            </div>
        </div>

        <div id="detail-elane-children-wrap" class="hidden p-3 bg-indigo-50/50 rounded-xl border border-indigo-200 space-y-1.5">
            <div class="text-[11px] font-bold text-indigo-800">🗂️ 配下の子班一覧</div>
            <div id="detail-elane-children-list" class="flex flex-wrap gap-1.5"></div>
        </div>

        <div class="p-3 bg-slate-50 rounded-xl border border-slate-200 space-y-1">
            <div class="text-[11px] font-bold text-slate-500">標準役割（マスター定義）</div>
            <div id="detail-elane-description" class="text-slate-700 whitespace-pre-wrap leading-relaxed">-</div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div class="p-3 bg-slate-50 rounded-xl border border-slate-200 space-y-1">
                <div id="detail-elane-lead-label" class="text-[11px] font-bold text-slate-500">👑 班長</div>
                <div id="detail-elane-lead" class="font-bold text-slate-800">未設定</div>
            </div>
            <div class="p-3 bg-slate-50 rounded-xl border border-slate-200 space-y-1">
                <div class="text-[11px] font-bold text-slate-500">👥 メンバー（計画配置）</div>
                <div id="detail-elane-members" class="flex flex-wrap gap-1"></div>
            </div>
        </div>

        <div class="space-y-1.5">
            <div class="text-[11px] font-bold text-slate-500">📂 担当中のタスクグループ</div>
            <div id="detail-elane-task-groups-list" class="flex flex-wrap gap-1.5"></div>
        </div>

        <div class="space-y-1">
            <div class="text-[11px] font-bold text-slate-500">📝 体制メモ・申し送り</div>
            <div id="detail-elane-notes" class="p-3 bg-slate-50 rounded-xl border border-slate-200 text-slate-700 whitespace-pre-wrap">-</div>
        </div>
    </div>

    <x-slot:footer>
        <x-ui.button variant="secondary" data-close-target="#modal-elane-detail">閉じる</x-ui.button>
    </x-slot:footer>
</x-ui.modal>
