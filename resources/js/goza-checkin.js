import { initCheckinDetailModal } from './goza-checkin/detail-modal.js';
import { initCheckinFilters } from './goza-checkin/filters.js';
import { initItemSales } from './goza-checkin/item-sales.js';
import { createKpiCalculator } from './goza-checkin/kpi-calculator.js';

/**
 * ござ市 当日受付・集金（開催回次統合・両日一括転記）画面エントリポイント (Strict CSP準拠・ES Module)
 */
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('gozaBulkCheckinForm');
    if (!form) {
        return;
    }

    const dirtyBadge = document.getElementById('gozaDirtyBadge');
    const bulkFillBtn = document.getElementById('btnBulkFillAttended');

    const getCheckinRows = () => Array.from(document.querySelectorAll('[data-checkin-row]'));
    const getSaleRows = () => Array.from(document.querySelectorAll('[data-item-sale-row]'));

    const markDirty = () => {
        if (dirtyBadge) {
            dirtyBadge.classList.remove('hidden');
        }
    };

    const { recalcKpis } = createKpiCalculator({ getCheckinRows, getSaleRows });
    const { applyFilters } = initCheckinFilters({ getCheckinRows });
    const { updateSaleEmptyState } = initItemSales({ getSaleRows, markDirty, recalcKpis });
    initCheckinDetailModal();

    // 集金チェック連動・変更検知
    form.addEventListener('change', (e) => {
        const target = e.target;
        if (!(target instanceof HTMLElement)) {
            return;
        }
        if (target.matches('[data-role="payment-completed"]')) {
            const row = target.closest('[data-checkin-row]');
            const amtInput = row?.querySelector('[data-role="collected-amount"]');
            const daySelect = row?.querySelector('[data-role="collected-day"]');
            if (amtInput instanceof HTMLInputElement) {
                amtInput.value = target.checked ? String(row?.dataset.totalFee || 0) : '0';
            }
            if (daySelect instanceof HTMLSelectElement) {
                if (target.checked && daySelect.value === '') {
                    daySelect.value = row?.dataset.day1Active === '1' ? '1' : '2';
                } else if (!target.checked) {
                    daySelect.value = '';
                }
            }
        }
        markDirty();
        recalcKpis();
        applyFilters();
    });

    form.addEventListener('input', (e) => {
        const target = e.target;
        if (!(target instanceof HTMLElement)) {
            return;
        }
        markDirty();
        recalcKpis();
    });

    // 未転記を全員「両日出席・満額集金済(1日目)」に一括セット
    if (bulkFillBtn) {
        bulkFillBtn.addEventListener('click', () => {
            getCheckinRows().forEach((row) => {
                const d1Active = row.dataset.day1Active === '1';
                const d2Active = row.dataset.day2Active === '1';
                const d1Select = row.querySelector('[data-role="day1-attendance"]');
                const d2Select = row.querySelector('[data-role="day2-attendance"]');

                if (d1Active && d1Select instanceof HTMLSelectElement && !d1Select.disabled && d1Select.value === 'expected') {
                    d1Select.value = 'checked_in';
                }
                if (d2Active && d2Select instanceof HTMLSelectElement && !d2Select.disabled && d2Select.value === 'expected') {
                    d2Select.value = 'checked_in';
                }

                const payChk = row.querySelector('[data-role="payment-completed"]');
                const amtInput = row.querySelector('[data-role="collected-amount"]');
                const daySelect = row.querySelector('[data-role="collected-day"]');
                if (payChk instanceof HTMLInputElement && !payChk.disabled && !payChk.checked) {
                    payChk.checked = true;
                    if (amtInput instanceof HTMLInputElement && !amtInput.disabled) {
                        amtInput.value = String(row.dataset.totalFee || 0);
                    }
                    if (daySelect instanceof HTMLSelectElement && !daySelect.disabled && daySelect.value === '') {
                        daySelect.value = d1Active ? '1' : '2';
                    }
                }
            });

            markDirty();
            recalcKpis();
            applyFilters();
        });
    }

    updateSaleEmptyState();
    recalcKpis();
    applyFilters();
});
