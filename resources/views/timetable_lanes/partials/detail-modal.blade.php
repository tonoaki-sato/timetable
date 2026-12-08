<!-- 1. 閲覧専用 詳細モーダル -->
<x-ui.modal id="modal-tlane-detail" title="担当班編成の詳細" icon="🏷️" max-width="xl">
    <div class="space-y-4 text-xs">
        <div class="pb-3 border-b border-slate-100 space-y-1.5">
            <div class="flex flex-wrap items-center gap-2">
                <div id="detail-tlane-name" class="text-sm font-bold text-slate-900">班名</div>
                <span id="detail-tlane-type-badge" class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold border"></span>
            </div>
            <div id="detail-tlane-parent-wrap" class="hidden text-[11px] text-slate-600">
                🏛️ 統括親班: <span id="detail-tlane-parent" class="font-bold text-slate-800"></span>
            </div>
        </div>

        <div id="detail-tlane-children-wrap" class="hidden p-3 bg-indigo-50/50 rounded-xl border border-indigo-200 space-y-1.5">
            <div class="text-[11px] font-bold text-indigo-800">🗂️ 配下の子班一覧</div>
            <div id="detail-tlane-children-list" class="flex flex-wrap gap-1.5"></div>
        </div>

        <div class="p-3 bg-slate-50 rounded-xl border border-slate-200 space-y-1">
            <div class="text-[11px] font-bold text-slate-500">標準役割（マスター定義）</div>
            <div id="detail-tlane-description" class="text-slate-700 whitespace-pre-wrap leading-relaxed">-</div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div class="p-3 bg-slate-50 rounded-xl border border-slate-200 space-y-1">
                <div id="detail-tlane-lead-label" class="text-[11px] font-bold text-slate-500">👑 当日の班長</div>
                <div id="detail-tlane-lead" class="font-bold text-slate-800">未設定</div>
            </div>
            <div class="p-3 bg-slate-50 rounded-xl border border-slate-200 space-y-1">
                <div class="text-[11px] font-bold text-slate-500">📌 固定スタッフ</div>
                <div id="detail-tlane-fixed-staff" class="flex flex-wrap gap-1"></div>
            </div>
        </div>

        <div class="space-y-1">
            <div class="text-[11px] font-bold text-slate-500">📝 当日運用メモ</div>
            <div id="detail-tlane-notes" class="p-3 bg-slate-50 rounded-xl border border-slate-200 text-slate-700 whitespace-pre-wrap">-</div>
        </div>

        <div class="space-y-1.5">
            <div class="text-[11px] font-bold text-slate-500">
                📋 登録タスク（<span id="detail-tlane-tasks-count" class="font-mono">0</span> 件）
            </div>
            <div id="detail-tlane-tasks-list" class="max-h-40 overflow-y-auto space-y-1"></div>
        </div>

        <div class="space-y-1.5">
            <div class="text-[11px] font-bold text-slate-500">📣 班長からの応援・機材要請履歴</div>
            <div id="detail-tlane-requests-list" class="max-h-36 overflow-y-auto space-y-1"></div>
        </div>
    </div>

    <x-slot:footer>
        <x-ui.button variant="secondary" data-close-target="#modal-tlane-detail">閉じる</x-ui.button>
    </x-slot:footer>
</x-ui.modal>
