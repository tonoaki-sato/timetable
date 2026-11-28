import { requestJson } from './utils/api.js';
import { showToast } from './utils/ui.js';
import { nextCycleStatus, timelineProgressInfo } from './logistics/status-helpers.js';

/**
 * 搬出入タイムライン スクリプト (CSP完全準拠・バニラJS・1タップ進捗更新)
 */
document.addEventListener('DOMContentLoaded', () => {
    const applyFilter = initLogisticsTimelineFilter();
    initLogisticsTimelineStatusToggle(applyFilter);
});

/**
 * 機材・資材行の絞り込みフィルター（キーワード検索、区分、進捗ステータス）
 */
function initLogisticsTimelineFilter() {
    const searchInput = document.getElementById('logistics-timeline-search');
    const typeButtons = document.querySelectorAll('[data-filter-type]');
    const statusButtons = document.querySelectorAll('[data-filter-status]');
    const rows = document.querySelectorAll('tr.equipment-row');

    if (rows.length === 0) {
        return () => {};
    }

    let currentSearch = '';
    let currentType = 'all';
    let currentStatus = 'all';

    function applyFilter() {
        const q = currentSearch.toLowerCase();

        rows.forEach((row) => {
            const name = (row.dataset.equipmentName || '').toLowerCase();
            const storage = (row.dataset.equipmentStorage || '').toLowerCase();
            const type = row.dataset.equipmentType || '';
            const hasPlanned = row.dataset.hasPlanned === '1';
            const hasInProgress = row.dataset.hasInProgress === '1';
            const hasCompleted = row.dataset.hasCompleted === '1';

            const matchSearch = !q || name.includes(q) || storage.includes(q);
            const matchType = currentType === 'all' || type === currentType;

            let matchStatus = true;
            if (currentStatus === 'planned') {
                matchStatus = hasPlanned;
            } else if (currentStatus === 'in_progress') {
                matchStatus = hasInProgress;
            } else if (currentStatus === 'completed') {
                matchStatus = hasCompleted;
            }

            row.classList.toggle('hidden', !(matchSearch && matchType && matchStatus));
        });
    }

    if (searchInput) {
        searchInput.addEventListener('input', (e) => {
            currentSearch = e.target.value.trim();
            applyFilter();
        });
    }

    typeButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            currentType = btn.getAttribute('data-filter-type') || 'all';

            typeButtons.forEach((b) => {
                b.classList.remove('bg-indigo-600', 'text-white', 'border-indigo-600');
                b.classList.add('bg-white', 'text-slate-700', 'border-slate-200');
            });

            btn.classList.remove('bg-white', 'text-slate-700', 'border-slate-200');
            btn.classList.add('bg-indigo-600', 'text-white', 'border-indigo-600');

            applyFilter();
        });
    });

    statusButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            currentStatus = btn.getAttribute('data-filter-status') || 'all';

            statusButtons.forEach((b) => {
                b.classList.remove('bg-slate-800', 'text-white', 'border-slate-800');
                b.classList.add('bg-white', 'text-slate-700', 'border-slate-200');
            });

            btn.classList.remove('bg-white', 'text-slate-700', 'border-slate-200');
            btn.classList.add('bg-slate-800', 'text-white', 'border-slate-800');

            applyFilter();
        });
    });

    return applyFilter;
}

/**
 * タイムライン上のステップカード 1タップ進捗更新
 */
function initLogisticsTimelineStatusToggle(applyFilter) {
    document.addEventListener('click', async (e) => {
        const btn = e.target.closest('button[data-action="timeline-cycle-status"]');
        if (!btn) return;

        const card = btn.closest('[data-timeline-plan-card]');
        const planId = card?.dataset.planId;
        const url = card?.dataset.statusUrl;
        const currentStatus = card?.dataset.status || 'planned';
        const nextStatus = nextCycleStatus(currentStatus);

        if (!card || !planId || !url) return;

        btn.disabled = true;
        try {
            const data = await requestJson(url, {
                method: 'PATCH',
                body: { status: nextStatus },
            });

            const updatedStatus = String(data.status || nextStatus);

            // 同一計画カードを更新
            document.querySelectorAll(`[data-timeline-plan-card][data-plan-id="${planId}"]`).forEach((c) => {
                c.dataset.status = updatedStatus;
                const b = c.querySelector('[data-action="timeline-cycle-status"]');
                if (b) {
                    const info = timelineProgressInfo(updatedStatus, {
                        witnessRequired: c.dataset.witnessRequired === '1',
                        operatorFallback: c.dataset.operatorLabel || '委員会',
                    });
                    b.textContent = info.text;
                    b.className = `${info.badgeClass} cursor-pointer hover:opacity-80 transition shrink-0`;
                }

                // 親資材行の所持ステータス属性を再計算
                const row = c.closest('tr.equipment-row');
                if (row) {
                    const rowCards = Array.from(row.querySelectorAll('[data-timeline-plan-card]'));
                    row.dataset.hasPlanned = rowCards.some((rc) => rc.dataset.status === 'planned') ? '1' : '0';
                    row.dataset.hasInProgress = rowCards.some((rc) => rc.dataset.status === 'in_progress') ? '1' : '0';
                    row.dataset.hasCompleted = rowCards.some((rc) => rc.dataset.status === 'completed') ? '1' : '0';
                }
            });

            // 上部フィルター件数を更新
            if (data.status_counts) {
                ['planned', 'in_progress', 'completed'].forEach((key) => {
                    const el = document.querySelector(`[data-status-count="${key}"]`);
                    if (el && typeof data.status_counts[key] === 'number') {
                        el.textContent = String(data.status_counts[key]);
                    }
                });
            }

            applyFilter();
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
