import { showToast } from '../utils/ui.js';
import { initSortableRows } from '../utils/sortable-rows.js';
import { requestJsonResult } from '../utils/api.js';

/**
 * 1. ドラッグ＆ドロップによる拠点表示順並び替え
 */
export function initDragAndDropReorder() {
    const container = document.getElementById('locations-container');
    if (!container) return;

    initSortableRows(container, {
        itemSelector: '[data-location-id]',
        idDataKey: 'locationId',
        onReorder: async (items) => {
            const locationIds = items
                .map((el) => parseInt(el.dataset.locationId || '', 10))
                .filter(Boolean);
            const reorderUrl = container.dataset.reorderUrl;
            if (!reorderUrl) return;

            try {
                const { ok, data, message } = await requestJsonResult(reorderUrl, {
                    method: 'POST',
                    body: { location_ids: locationIds },
                });

                if (ok && data.success) {
                    showToast(data.message || '拠点の表示順を更新しました。', 'success');
                } else {
                    showToast(message || '並び順の更新に失敗しました。', 'error');
                }
            } catch (err) {
                console.error('Reorder error:', err);
                showToast('通信エラーが発生しました。', 'error');
            }
        },
    });
}
