<!-- 1. 閲覧専用 詳細モーダル -->
<x-ui.modal id="modal-section-detail" title="担当班マスター詳細" icon="🏷️" max-width="lg">
    <div class="space-y-4 text-xs">
        <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100">
            <div class="flex flex-wrap items-center gap-2">
                <span id="detail-section-badge" class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-bold border bg-slate-100 text-slate-800 border-slate-300">
                    <span id="detail-section-badge-icon" class="mr-1.5">📋</span>
                    <span id="detail-section-badge-name">班名</span>
                </span>
                <span id="detail-section-type" class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold border"></span>
                <span id="detail-section-hq-badge" class="hidden inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-indigo-600 text-white">🏛️ 本部（応援元）</span>
                <span id="detail-section-status" class="px-2 py-0.5 rounded-full text-[11px] font-bold"></span>
            </div>
            <div class="text-[11px] text-slate-500 font-mono">
                表示順: <span id="detail-section-order" class="font-bold text-slate-700">-</span>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div class="p-3 bg-slate-50 rounded-xl border border-slate-200 space-y-1">
                <div class="text-[11px] font-bold text-slate-500">テーマカラー</div>
                <div id="detail-section-color" class="font-bold text-slate-800">-</div>
            </div>
            <div class="p-3 bg-slate-50 rounded-xl border border-slate-200 space-y-1">
                <div class="text-[11px] font-bold text-slate-500">開催回次体制での利用状況</div>
                <div class="font-bold text-slate-800">
                    <span id="detail-section-editions-count" class="text-indigo-700">0</span> 開催回次
                    ／
                    <span id="detail-section-tasks-count" class="text-slate-700">0</span> タスク
                </div>
            </div>
        </div>

        <div id="detail-section-parent-wrap" class="hidden p-3 bg-slate-50 rounded-xl border border-slate-200 text-[11px] text-slate-600">
            🏛️ 統括親班: <span id="detail-section-parent" class="font-bold text-slate-800"></span>
        </div>

        <div id="detail-section-children-wrap" class="hidden p-3 bg-indigo-50/50 rounded-xl border border-indigo-200 space-y-1.5">
            <div class="text-[11px] font-bold text-indigo-800">🗂️ 配下の子班一覧</div>
            <div id="detail-section-children-list" class="flex flex-wrap gap-1.5"></div>
        </div>

        <div class="space-y-1">
            <div class="text-[11px] font-bold text-slate-500">標準役割概要・担当範囲</div>
            <div id="detail-section-description" class="p-3 bg-slate-50 rounded-xl border border-slate-200 text-slate-700 whitespace-pre-wrap leading-relaxed">-</div>
        </div>

        <div class="space-y-1.5">
            <div class="text-[11px] font-bold text-slate-500">担当中のタスクグループ</div>
            <div id="detail-section-task-groups-list" class="flex flex-wrap gap-1.5"></div>
        </div>

        <div class="space-y-1.5">
            <div class="text-[11px] font-bold text-slate-500">編成されている開催回次</div>
            <div id="detail-section-editions-list" class="space-y-1.5"></div>
        </div>
    </div>

    <x-slot:footer>
        <x-ui.button variant="secondary" data-close-target="#modal-section-detail">閉じる</x-ui.button>
    </x-slot:footer>
</x-ui.modal>
