import { requestJson } from './utils/api.js';
import { showToast } from './utils/ui.js';

/**
 * 設営確認巡回画面 JavaScript (Strict CSP準拠・ノンリロードAJAX)
 */
document.addEventListener('DOMContentLoaded', () => {
    const searchInput = document.getElementById('patrolSearchInput');
    const filterButtons = Array.from(document.querySelectorAll('[data-patrol-filter]'));
    const clearBtn = document.getElementById('patrolClearFilterBtn');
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
        setVal('patrol_incomplete', summary.patrol_incomplete);
        setVal('patrol_absent', summary.patrol_absent);
    };

    const applyFilters = () => {
        const kw = (searchInput?.value || '').trim().toLowerCase();

        // 設営確認一覧フィルタ
        if (boothList) {
            boothList.querySelectorAll('[data-patrol-row]').forEach((row) => {
                const haystack = (row.dataset.search || '').toLowerCase();
                const isCompleted = row.dataset.completed === '1';
                const isAbsent = row.dataset.absent === '1';

                let matchFilter = true;
                if (currentFilter === 'patrol_incomplete') matchFilter = !isCompleted && !isAbsent;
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
