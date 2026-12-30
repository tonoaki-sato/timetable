import { requestJsonResult } from '../utils/api.js';
import { initSortableRows } from '../utils/sortable-rows.js';
import { showToast } from '../utils/ui.js';

/**
 * 組織管理 タブ切り替え制御 & テーブルドラッグ＆ドロップ並び替え
 */
export function initOrganizationTabs() {
    const tabButtons = document.querySelectorAll('.tab-button');
    const tabContents = document.querySelectorAll('.tab-content');

    tabButtons.forEach((button) => {
        button.addEventListener('click', () => {
            const targetId = button.dataset.tabTarget;
            if (!targetId) return;

            tabButtons.forEach((btn) => {
                btn.classList.remove('border-indigo-600', 'text-indigo-600');
                btn.classList.add('border-transparent', 'text-slate-500');
            });
            button.classList.add('border-indigo-600', 'text-indigo-600');
            button.classList.remove('border-transparent', 'text-slate-500');

            tabContents.forEach((content) => {
                content.classList.add('hidden');
            });
            const targetContent = document.getElementById(targetId);
            if (targetContent) {
                targetContent.classList.remove('hidden');
            }
        });
    });
}

export function initOrganizationTableReorder(reorderUrl) {
    const tableBody = document.getElementById('organizations-table-body');
    if (!tableBody || !reorderUrl) return;

    initSortableRows(tableBody, {
        itemSelector: 'tr[data-unit-id]',
        idDataKey: 'unitId',
        setDraggable: true,
        onReorder: async (rows) => {
            const ids = rows
                .map((r) => parseInt(r.dataset.unitId || '', 10))
                .filter((id) => !Number.isNaN(id) && id > 0);

            try {
                const { ok, message } = await requestJsonResult(reorderUrl, {
                    method: 'POST',
                    body: { ids },
                });

                if (ok) {
                    showToast('並び順を更新しました', 'success');
                } else {
                    showToast(message || '並び順の更新に失敗しました', 'error');
                }
            } catch (error) {
                console.error('並び順更新通信エラー:', error);
                showToast('並び順の更新中に通信エラーが発生しました', 'error');
            }
        },
    });
}
