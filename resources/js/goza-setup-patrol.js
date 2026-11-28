import { requestJson } from './utils/api.js';
import { showToast } from './utils/ui.js';

/**
 * 設営確認・消火器ブース持参配布画面 JavaScript (Strict CSP準拠・ノンリロードAJAX)
 */
document.addEventListener('DOMContentLoaded', () => {
    const searchInput = document.getElementById('patrolSearchInput');
    const filterButtons = Array.from(document.querySelectorAll('[data-patrol-filter]'));
    const clearBtn = document.getElementById('patrolClearFilterBtn');
    const extList = document.getElementById('patrolExtinguisherList');
    const boothList = document.getElementById('patrolBoothList');

    let currentFilter = 'all';

    const updateKpi = (summary) => {
        if (!summary) return;
        const setVal = (key, value) => {
            const el = document.querySelector(`[data-patrol-kpi="${key}"]`);
            if (el) el.textContent = String(value ?? 0);
        };
        setVal('patrol_completed', summary.patrol_completed);
        setVal('patrol_total', summary.patrol_total);
        setVal('extinguisher_distributed', summary.extinguisher_distributed);
        setVal('extinguisher_collected', summary.extinguisher_collected);
        setVal('extinguisher_total', summary.extinguisher_total);
        setVal('extinguisher_absent_skip', summary.extinguisher_absent_skip);
    };

    const applyFilters = () => {
        const kw = (searchInput?.value || '').trim().toLowerCase();

        // 消火器一覧フィルタ
        if (extList) {
            extList.querySelectorAll('[data-extinguisher-row]').forEach((row) => {
                const haystack = (row.dataset.search || '').toLowerCase();
                const distStatus = row.dataset.distributionStatus || 'planned';
                const delivState = row.dataset.deliveryState || 'normal';

                let matchFilter = true;
                if (currentFilter === 'patrol_incomplete') matchFilter = false;
                else if (currentFilter === 'ext_undistributed') matchFilter = delivState !== 'absent_skip' && distStatus === 'planned';
                else if (currentFilter === 'ext_uncollected') matchFilter = delivState !== 'absent_skip' && distStatus === 'distributed';
                else if (currentFilter === 'absent_related') matchFilter = delivState === 'absent_skip' || delivState === 'single_attending';

                const matchKw = kw === '' || haystack.includes(kw);
                row.classList.toggle('hidden', !(matchFilter && matchKw));
            });
        }

        // 設営確認一覧フィルタ
        if (boothList) {
            boothList.querySelectorAll('[data-patrol-row]').forEach((row) => {
                const haystack = (row.dataset.search || '').toLowerCase();
                const isCompleted = row.dataset.completed === '1';
                const isAbsent = row.dataset.absent === '1';

                let matchFilter = true;
                if (currentFilter === 'patrol_incomplete') matchFilter = !isCompleted && !isAbsent;
                else if (currentFilter === 'ext_undistributed' || currentFilter === 'ext_uncollected') matchFilter = false;
                else if (currentFilter === 'absent_related') matchFilter = isAbsent;

                const matchKw = kw === '' || haystack.includes(kw);
                row.classList.toggle('hidden', !(matchFilter && matchKw));
            });
        }

        filterButtons.forEach((btn) => {
            const active = btn.dataset.patrolFilter === currentFilter;
            btn.className = active
                ? 'px-3 py-1.5 rounded-lg text-xs font-bold bg-indigo-600 text-white border border-indigo-600 shadow-2xs transition cursor-pointer'
                : 'px-3 py-1.5 rounded-lg text-xs font-bold bg-white text-slate-700 border border-slate-300 hover:bg-slate-100 transition cursor-pointer';
        });

        clearBtn?.classList.toggle('hidden', kw === '' && currentFilter === 'all');
    };

    searchInput?.addEventListener('input', applyFilters);
    filterButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            currentFilter = btn.dataset.patrolFilter || 'all';
            applyFilters();
        });
    });
    clearBtn?.addEventListener('click', () => {
        if (searchInput) searchInput.value = '';
        currentFilter = 'all';
        applyFilters();
    });

    // 消火器 持参配布 / 17時回収 / リセット
    extList?.addEventListener('click', async (e) => {
        const btn = e.target.closest('[data-extinguisher-action]');
        if (!btn) return;
        const row = btn.closest('[data-extinguisher-row]');
        const url = row?.dataset.updateUrl;
        const action = btn.dataset.extinguisherAction;
        if (!row || !url || !action) return;

        btn.disabled = true;
        try {
            const data = await requestJson(url, { method: 'POST', body: { action } });
            const ext = data.extinguisher;
            if (ext) {
                row.dataset.distributionStatus = String(ext.distribution_status || 'planned');
                const badge = row.querySelector('[data-role="ext-status-badge"]');
                if (badge) {
                    badge.textContent = ext.distribution_label || '';
                    badge.className = `inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold border ${ext.distribution_badge_classes || ''}`;
                }
                const timesEl = row.querySelector('[data-role="ext-times"]');
                if (timesEl) {
                    const parts = [];
                    if (ext.distributed_at) parts.push(`配布 ${ext.distributed_at}`);
                    if (ext.collected_at) parts.push(`回収 ${ext.collected_at}`);
                    timesEl.textContent = parts.join(' ／ ');
                }
            }
            updateKpi(data.summary);
            applyFilters();
            if (data.message) showToast(String(data.message), 'success');
        } catch (err) {
            showToast(err.message || '消火器状態の更新に失敗しました。', 'error');
        } finally {
            btn.disabled = false;
        }
    });

    // 設営確認チェック保存ヘルパー
    const saveBoothSetupCheck = async (row) => {
        const url = row?.dataset.checkUrl;
        if (!row || !url) return;

        const statusEl = row.querySelector('[data-setup-status]');
        if (statusEl) {
            statusEl.textContent = '保存中...';
            statusEl.className = 'text-[10px] font-bold text-slate-500';
        }

        const weightChk = row.querySelector('input[data-field="weight_checked"]');
        const screenChk = row.querySelector('input[data-field="screen_checked"]');
        const permitChk = row.querySelector('input[data-field="permit_displayed"]');

        try {
            const data = await requestJson(url, {
                method: 'POST',
                body: {
                    weight_checked: Boolean(weightChk?.checked),
                    screen_checked: Boolean(screenChk?.checked),
                    permit_displayed: Boolean(permitChk?.checked),
                },
            });

            const booth = data.booth;
            if (booth) {
                const completed = Boolean(booth.is_completed);
                row.dataset.completed = completed ? '1' : '0';

                if (statusEl) {
                    if (completed) {
                        statusEl.textContent = booth.checked_at ? `✓ ${booth.checked_at} 確認済` : '✓ 確認済';
                        statusEl.className = 'inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200';
                    } else {
                        statusEl.textContent = '未完了';
                        statusEl.className = 'inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200';
                    }
                }

                const completeAllBtn = row.querySelector('[data-action="setup-complete-all"]');
                completeAllBtn?.classList.toggle('hidden', completed);
            }

            updateKpi(data.summary);
            applyFilters();
            if (data.message) showToast(String(data.message), 'success');
        } catch (err) {
            if (statusEl) {
                statusEl.textContent = '保存失敗';
                statusEl.className = 'inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-red-50 text-red-700 border border-red-200';
            }
            showToast(err.message || '設営確認の更新に失敗しました。', 'error');
        }
    };

    // チェックボックス変更時の即時自動保存
    boothList?.addEventListener('change', (e) => {
        const chk = e.target.closest('input[type="checkbox"][data-field]');
        if (!chk) return;
        const row = chk.closest('[data-patrol-row]');
        if (row) saveBoothSetupCheck(row);
    });

    // 「✓ 全項目OK」1タップボタン
    boothList?.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-action="setup-complete-all"]');
        if (!btn) return;
        const row = btn.closest('[data-patrol-row]');
        if (!row) return;

        const weightChk = row.querySelector('input[data-field="weight_checked"]');
        const screenChk = row.querySelector('input[data-field="screen_checked"]');
        const permitChk = row.querySelector('input[data-field="permit_displayed"]');
        const needsScreen = row.dataset.needsScreen === '1';

        if (weightChk) weightChk.checked = true;
        if (permitChk) permitChk.checked = true;
        if (screenChk && needsScreen) screenChk.checked = true;

        saveBoothSetupCheck(row);
    });

    applyFilters();
});
