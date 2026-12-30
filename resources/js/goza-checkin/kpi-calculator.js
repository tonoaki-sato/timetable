/**
 * ござ市 当日受付・集金 KPIリアルタイム集計
 */
export const formatYen = (value) => `¥${Number(value || 0).toLocaleString('ja-JP')}`;

export const setText = (el, text) => {
    if (el) {
        el.textContent = text;
    }
};

export function createKpiCalculator({ getCheckinRows, getSaleRows }) {
    const resolveSaleUnitPrice = (row) => {
        const select = row.querySelector('[data-role="sale-item"]');
        if (!select) {
            return 0;
        }
        const selectedVal = String(select.value || '');
        const originalItemId = select.dataset.originalItemId || '';
        const originalUnitPrice = select.dataset.originalUnitPrice;

        if (originalItemId !== '' && selectedVal === originalItemId && originalUnitPrice !== undefined) {
            return Number(originalUnitPrice || 0);
        }

        const opt = select.options[select.selectedIndex];
        return Number(opt?.dataset?.unitPrice || 0);
    };

    const recalcKpis = () => {
        let day1CheckedIn = 0;
        let day2CheckedIn = 0;
        let unpaidAll = 0;
        let collectedTotal = 0;
        let collectedDay1 = 0;
        let collectedDay2 = 0;

        getCheckinRows().forEach((row) => {
            const d1Active = row.dataset.day1Active === '1';
            const d2Active = row.dataset.day2Active === '1';
            const d1Select = row.querySelector('[data-role="day1-attendance"]');
            const d2Select = row.querySelector('[data-role="day2-attendance"]');
            const d1Status = d1Select instanceof HTMLSelectElement ? d1Select.value : row.dataset.day1Status || 'expected';
            const d2Status = d2Select instanceof HTMLSelectElement ? d2Select.value : row.dataset.day2Status || 'expected';

            const payChk = row.querySelector('[data-role="payment-completed"]');
            const amtInput = row.querySelector('[data-role="collected-amount"]');
            const daySelect = row.querySelector('[data-role="collected-day"]');
            const paid = Boolean(payChk instanceof HTMLInputElement && payChk.checked);
            const amt = paid && amtInput instanceof HTMLInputElement ? Math.max(0, Number(amtInput.value || 0)) : 0;
            const cDay = daySelect instanceof HTMLSelectElement ? daySelect.value : '';

            row.dataset.day1Status = d1Status;
            row.dataset.day2Status = d2Status;
            row.dataset.paid = paid ? '1' : '0';

            if (d1Active && d1Status === 'checked_in') {
                day1CheckedIn++;
            }
            if (d2Active && d2Status === 'checked_in') {
                day2CheckedIn++;
            }
            if (!paid) {
                unpaidAll++;
            }
            collectedTotal += amt;
            if (paid && cDay === '1') {
                collectedDay1 += amt;
            } else if (paid && cDay === '2') {
                collectedDay2 += amt;
            }
        });

        let itemSalesTotal = 0;
        let itemSalesDay1 = 0;
        let itemSalesDay2 = 0;
        getSaleRows().forEach((row) => {
            const daySelect = row.querySelector('[data-role="sale-day"]');
            const qtyInput = row.querySelector('[data-role="sale-qty"]');
            const subtotalEl = row.querySelector('[data-role="sale-subtotal"]');
            const qty = Math.max(0, Number(qtyInput?.value || 0));
            const subtotal = qty * resolveSaleUnitPrice(row);
            setText(subtotalEl, formatYen(subtotal));
            itemSalesTotal += subtotal;
            if (daySelect instanceof HTMLSelectElement && daySelect.value === '2') {
                itemSalesDay2 += subtotal;
            } else {
                itemSalesDay1 += subtotal;
            }
        });

        setText(document.querySelector('[data-kpi="day1_checked_in"]'), String(day1CheckedIn));
        setText(document.querySelector('[data-kpi="day2_checked_in"]'), String(day2CheckedIn));
        setText(document.querySelector('[data-kpi="unpaid_all"]'), String(unpaidAll));
        setText(document.querySelector('[data-kpi="collected_amount"]'), formatYen(collectedTotal));
        setText(document.querySelector('[data-kpi="item_sales_amount"]'), formatYen(itemSalesTotal));
        setText(document.querySelector('[data-kpi="item_sales_day1"]'), formatYen(itemSalesDay1));
        setText(document.querySelector('[data-kpi="item_sales_day2"]'), formatYen(itemSalesDay2));
        setText(document.querySelector('[data-kpi="total_cash_amount"]'), formatYen(collectedTotal + itemSalesTotal));
        setText(document.querySelector('[data-kpi="total_cash_day1"]'), formatYen(collectedDay1 + itemSalesDay1));
        setText(document.querySelector('[data-kpi="total_cash_day2"]'), formatYen(collectedDay2 + itemSalesDay2));
    };

    return { resolveSaleUnitPrice, recalcKpis };
}
