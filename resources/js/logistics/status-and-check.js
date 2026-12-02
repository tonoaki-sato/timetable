/**
 * 搬入出作業の1タップ進捗更新 & 対象機材明細の1タップ検品チェック
 */
export function initLogisticsStatusAndCheck() {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

    const nextCycleStatus = (current) => {
        if (current === 'planned') {
            return 'in_progress';
        }
        if (current === 'in_progress') {
            return 'completed';
        }
        return 'planned';
    };

    const updateKpiSummary = (stats) => {
        if (!stats) {
            return;
        }
        const setText = (id, val) => {
            const el = document.getElementById(id);
            if (el && val !== undefined && val !== null) {
                el.textContent = String(val);
            }
        };
        setText('kpi-ops-completed', stats.completed);
        setText('kpi-ops-active-total', stats.active_total);
        setText('kpi-ops-percent', stats.progress_percent);
        setText('kpi-ops-in-progress', stats.in_progress);
        setText('kpi-items-checked', stats.items_checked);
        setText('kpi-items-total', stats.items_total);
        setText('kpi-witness-total', stats.witness_total);
        setText('kpi-witness-pending', stats.witness_pending);
        setText('kpi-time-unspecified', stats.time_unspecified);
    };

    const syncCardItemsUI = (card, payload) => {
        if (!card || !payload) {
            return;
        }
        card.dataset.operation = JSON.stringify(payload);
        const progressEl = card.querySelector('[data-items-progress-label]');
        if (progressEl) {
            const total = payload.total_items_count || 0;
            const checked = payload.checked_items_count || 0;
            progressEl.textContent = total === 0 ? '対象機材・荷物 (明細なし)' : `対象機材・荷物 (${checked}/${total}品目 検品済)`;
        }

        const checkAllBtn = card.querySelector('[data-action="check-all-items"]');
        if (checkAllBtn) {
            const total = payload.total_items_count || 0;
            const checked = payload.checked_items_count || 0;
            const shouldCheckAll = checked < total;
            checkAllBtn.dataset.nextChecked = shouldCheckAll ? '1' : '0';
            checkAllBtn.textContent = shouldCheckAll ? '☑ すべて確認済にする' : '☐ 確認をすべて解除';
        }

        (payload.items || []).forEach((item) => {
            const btn = card.querySelector(`[data-action="toggle-item-check"][data-item-id="${item.id}"]`);
            if (!btn) {
                return;
            }
            const isChecked = Boolean(item.is_checked);
            btn.dataset.checked = isChecked ? '1' : '0';
            const icon = btn.querySelector('[data-check-icon]');
            if (icon) {
                icon.textContent = isChecked ? '☑' : '☐';
            }
            btn.className = `inline-flex items-center space-x-1.5 px-2.5 py-1 rounded-lg border text-xs font-bold transition cursor-pointer ${
                isChecked
                    ? 'bg-emerald-50 text-emerald-800 border-emerald-300'
                    : 'bg-white text-slate-800 border-slate-300 hover:border-indigo-400'
            }`;
        });
    };

    document.addEventListener('click', async (event) => {
        // 1. 便の進捗ステータス 1タップ切替
        const statusBtn = event.target.closest('[data-action="cycle-operation-status"]');
        if (statusBtn) {
            const url = statusBtn.dataset.statusUrl;
            const current = statusBtn.dataset.currentStatus || 'planned';
            const nextStatus = nextCycleStatus(current);
            const card = statusBtn.closest('[data-operation-card]');
            if (!url || statusBtn.disabled) {
                return;
            }

            statusBtn.disabled = true;
            try {
                const res = await fetch(url, {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({ status: nextStatus }),
                });
                const data = await res.json();
                if (res.ok && data.success) {
                    statusBtn.dataset.currentStatus = data.status;
                    statusBtn.innerHTML = `<span>${data.status_icon}</span><span>${data.status_label}</span>`;
                    statusBtn.className = `inline-flex items-center space-x-1 px-2.5 py-1 rounded-lg text-xs font-bold border transition cursor-pointer hover:opacity-80 ${data.status_badge_class}`;
                    if (card) {
                        card.className = `rounded-xl border shadow-2xs p-3.5 sm:p-4 space-y-2.5 transition ${data.card_highlight_class}`;
                        if (data.operation) {
                            card.dataset.operation = JSON.stringify(data.operation);
                        }
                    }
                    updateKpiSummary(data.stats);
                }
            } finally {
                statusBtn.disabled = false;
            }
            return;
        }

        // 2. 明細チップ 1タップ検品チェック切替
        const itemBtn = event.target.closest('[data-action="toggle-item-check"]');
        if (itemBtn) {
            const url = itemBtn.dataset.toggleUrl;
            const card = itemBtn.closest('[data-operation-card]');
            if (!url || itemBtn.disabled) {
                return;
            }

            itemBtn.disabled = true;
            try {
                const res = await fetch(url, {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({}),
                });
                const data = await res.json();
                if (res.ok && data.success) {
                    syncCardItemsUI(card, data.operation);
                    updateKpiSummary(data.stats);
                }
            } finally {
                itemBtn.disabled = false;
            }
            return;
        }

        // 3. 便内全品目一括チェック
        const checkAllBtn = event.target.closest('[data-action="check-all-items"]');
        if (checkAllBtn) {
            const url = checkAllBtn.dataset.checkAllUrl;
            const checked = checkAllBtn.dataset.nextChecked === '1';
            const card = checkAllBtn.closest('[data-operation-card]');
            if (!url || checkAllBtn.disabled) {
                return;
            }

            checkAllBtn.disabled = true;
            try {
                const res = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({ checked }),
                });
                const data = await res.json();
                if (res.ok && data.success) {
                    syncCardItemsUI(card, data.operation);
                    updateKpiSummary(data.stats);
                }
            } finally {
                checkAllBtn.disabled = false;
            }
        }
    });
}
