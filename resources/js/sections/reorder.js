import { requestJsonResult } from '../utils/api.js';
import { initSortableRows as bindSortableRows } from '../utils/sortable-rows.js';

/**
 * 担当班マスター ドラッグ＆ドロップ表示順変更
 */
export function initSectionSortableRows(reorderUrl) {
    const tbody = document.getElementById('sections-sortable-body');
    const feedback = document.getElementById('section-reorder-feedback');
    if (!tbody || !reorderUrl) return;

    const showFeedback = (message, isError = false) => {
        if (!feedback) return;
        feedback.textContent = message;
        feedback.className = isError
            ? 'px-3 py-2 rounded-xl text-xs font-bold border bg-red-50 border-red-200 text-red-700'
            : 'px-3 py-2 rounded-xl text-xs font-bold border bg-emerald-50 border-emerald-200 text-emerald-700';
        feedback.classList.remove('hidden');
        setTimeout(() => {
            feedback.classList.add('hidden');
        }, 3000);
    };

    const renumberRows = () => {
        tbody.querySelectorAll('tr.section-master-row').forEach((row, idx) => {
            const numEl = row.querySelector('.order-number');
            if (numEl) numEl.textContent = String(idx + 1);
        });
    };

    bindSortableRows(tbody, {
        itemSelector: 'tr.section-master-row',
        dragClass: 'opacity-50',
        idDataKey: 'sectionId',
        onReorder: async (rows) => {
            renumberRows();

            const sectionIds = rows
                .map((row) => parseInt(row.dataset.sectionId || '0', 10))
                .filter((id) => id > 0);

            if (sectionIds.length === 0) return;

            try {
                const { ok } = await requestJsonResult(reorderUrl, {
                    method: 'POST',
                    body: { section_ids: sectionIds },
                });

                if (ok) {
                    showFeedback('担当班マスターの表示順を更新しました。');
                } else {
                    showFeedback('表示順の保存に失敗しました。', true);
                }
            } catch (err) {
                console.error('Section reorder error:', err);
                showFeedback('通信エラーにより表示順を保存できませんでした。', true);
            }
        },
    });
}
