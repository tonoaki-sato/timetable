import { requestJson } from '../utils/api.js';
import { showToast } from '../utils/ui.js';
import { nextCycleStatus, statusBadgeInfo } from './status-helpers.js';

/**
 * 搬出入計画一覧（/timetables/{timetable}/logistics）1タップ進捗切替制御 (Strict CSP準拠)
 */
export function initLogisticsStatusToggle() {
    const accordions = document.getElementById('logistics-accordions');
    if (!accordions) return;

    accordions.addEventListener('click', async (e) => {
        const btn = e.target.closest('button[data-action="cycle-plan-status"]');
        if (!btn) return;

        const row = btn.closest('tr[data-plan-row]');
        const url = btn.dataset.statusUrl;
        const currentStatus = btn.dataset.currentStatus || 'planned';
        const nextStatus = nextCycleStatus(currentStatus);

        if (!row || !url) return;

        btn.disabled = true;
        try {
            const data = await requestJson(url, {
                method: 'PATCH',
                body: { status: nextStatus },
            });

            const updatedStatus = String(data.status || nextStatus);
            const info = statusBadgeInfo(updatedStatus, String(data.status_label || ''));
            btn.dataset.currentStatus = updatedStatus;
            btn.className = `${info.classes} cursor-pointer hover:opacity-80 transition`;
            btn.textContent = info.text;

            if (data.row_highlight_class) {
                row.className = `transition ${data.row_highlight_class}`;
            }
            if (data.plan) {
                row.dataset.plan = JSON.stringify(data.plan);
            }
            if (data.message) {
                showToast(String(data.message), 'success');
            }
        } catch (err) {
            showToast(err.message || '進捗ステータスの更新に失敗しました。', 'error');
        } finally {
            btn.disabled = false;
        }
    });
}
