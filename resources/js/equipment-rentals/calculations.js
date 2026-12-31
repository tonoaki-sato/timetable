import { showToast } from '../utils/ui.js';

function formatYen(val) {
    if (val < 0) return `-¥${Math.abs(val).toLocaleString('ja-JP')}`;
    return `¥${val.toLocaleString('ja-JP')}`;
}

function updateRequirementDiffBadge(row, qty) {
    const rawReq = row.dataset.requiredQty;
    if (rawReq === undefined || rawReq === '') return;

    const badge = row.querySelector('.badge-req-diff');
    if (!badge) return;

    const req = parseInt(rawReq, 10) || 0;
    const diff = qty - req;

    const baseClass = 'badge-req-diff inline-flex items-center px-1.5 py-0.5 rounded-full text-[10px] font-bold border mt-0.5 ';
    if (diff === 0) {
        badge.className = `${baseClass}bg-emerald-50 text-emerald-700 border-emerald-200`;
        badge.textContent = '一致';
    } else if (diff < 0) {
        badge.className = `${baseClass}bg-rose-50 text-rose-700 border-rose-200`;
        badge.textContent = `不足 ${diff}`;
    } else {
        badge.className = `${baseClass}bg-sky-50 text-sky-700 border-sky-200`;
        badge.textContent = `余剰 +${diff}`;
    }
}

export function initRealtimeCalculations() {
    const bulkForm = document.getElementById('form-rental-bulk-save');
    if (!bulkForm) return;

    const taxRate = parseFloat(bulkForm.dataset.taxRate || '10');
    const laborExpenseSubtotal = parseInt(bulkForm.dataset.laborExpenseSubtotal || '0', 10);
    const discountSubtotal = parseInt(bulkForm.dataset.discountSubtotal || '0', 10);

    // モーダルのプレビュー計算参照用
    const expenseMutationForm = document.getElementById('form-rental-expense-mutation');

    // 下部サマリー
    const eqSubEl = document.getElementById('summary-equipment-subtotal');
    const overheadSubEl = document.getElementById('summary-overhead-subtotal');
    const exclEl = document.getElementById('summary-subtotal-excl-tax');
    const taxEl = document.getElementById('summary-tax-amount');
    const inclEl = document.getElementById('summary-total-incl-tax');

    // KPI カード
    const kpiInclEl = document.getElementById('kpi-rental-total-incl-tax');
    const kpiExclEl = document.getElementById('kpi-rental-subtotal-excl-tax');
    const kpiTaxEl = document.getElementById('kpi-rental-tax-amount');
    const kpiEqSubEl = document.getElementById('kpi-rental-equipment-subtotal');
    const kpiOverheadEl = document.getElementById('kpi-rental-overhead-subtotal');
    const kpiOrderedCountEl = document.getElementById('kpi-rental-ordered-count');
    const kpiTotalQtyEl = document.getElementById('kpi-rental-total-qty');

    // フィルター件数・未保存表示
    const filterOrderedCountEl = document.getElementById('filter-count-ordered');
    const unsavedBadge = document.getElementById('rental-unsaved-badge');
    const saveBtn = document.getElementById('btn-rental-bulk-save');

    const trackedInputs = Array.from(
        bulkForm.querySelectorAll('.input-line-qty, .input-line-unit-price, .input-line-notes')
    );
    const initialValues = new Map(trackedInputs.map((el) => [el, el.value]));

    const updateUnsavedState = () => {
        const hasChanges = trackedInputs.some((el) => el.value !== initialValues.get(el));
        if (unsavedBadge) {
            unsavedBadge.classList.toggle('hidden', !hasChanges);
        }
        if (saveBtn) {
            saveBtn.classList.toggle('ring-2', hasChanges);
            saveBtn.classList.toggle('ring-amber-400', hasChanges);
            saveBtn.classList.toggle('ring-offset-1', hasChanges);
        }
    };

    const recalculate = () => {
        let equipSubtotal = 0;
        let orderedItemCount = 0;
        let totalQty = 0;

        bulkForm.querySelectorAll('.rental-equipment-row').forEach((row) => {
            const qtyInput = row.querySelector('.input-line-qty');
            const priceInput = row.querySelector('.input-line-unit-price');
            const subtotalCell = row.querySelector('.cell-line-subtotal');

            const qty = Math.max(0, parseInt(qtyInput?.value || '0', 10) || 0);
            const unitPrice = Math.max(0, parseInt(priceInput?.value || '0', 10) || 0);
            const lineSubtotal = qty * unitPrice;

            if (subtotalCell) subtotalCell.textContent = formatYen(lineSubtotal);
            updateRequirementDiffBadge(row, qty);

            equipSubtotal += lineSubtotal;
            totalQty += qty;
            if (qty > 0) orderedItemCount++;
        });

        const overheadBase = equipSubtotal + laborExpenseSubtotal;
        let overheadSubtotal = 0;
        document
            .querySelectorAll('#rental-expense-tbody .rental-expense-row[data-line-type="overhead"]')
            .forEach((row) => {
                const rate = Math.max(0, parseFloat(row.dataset.rate || '0') || 0);
                const rateBasisPoints = Math.round(rate * 100);
                const amount = (overheadBase <= 0 || rateBasisPoints <= 0)
                    ? 0
                    : Math.floor((overheadBase * rateBasisPoints) / 10000);
                const amountCell = row.querySelector('.cell-overhead-amount');
                if (amountCell) amountCell.textContent = formatYen(amount);
                overheadSubtotal += amount;
            });

        if (expenseMutationForm) {
            expenseMutationForm.dataset.equipmentSubtotal = String(equipSubtotal);
        }

        const exclTotal = Math.max(0, equipSubtotal + laborExpenseSubtotal + overheadSubtotal + discountSubtotal);
        const taxRateTenths = Math.round(taxRate * 10);
        const taxAmount = (exclTotal <= 0 || taxRateTenths <= 0)
            ? 0
            : Math.floor((exclTotal * taxRateTenths) / 1000);
        const inclTotal = exclTotal + taxAmount;

        if (eqSubEl) eqSubEl.textContent = formatYen(equipSubtotal);
        if (overheadSubEl) overheadSubEl.textContent = formatYen(overheadSubtotal);
        if (exclEl) exclEl.textContent = formatYen(exclTotal);
        if (taxEl) taxEl.textContent = formatYen(taxAmount);
        if (inclEl) inclEl.textContent = formatYen(inclTotal);

        if (kpiInclEl) kpiInclEl.textContent = formatYen(inclTotal);
        if (kpiExclEl) kpiExclEl.textContent = formatYen(exclTotal);
        if (kpiTaxEl) kpiTaxEl.textContent = formatYen(taxAmount);
        if (kpiEqSubEl) kpiEqSubEl.textContent = formatYen(equipSubtotal);
        if (kpiOverheadEl) kpiOverheadEl.textContent = formatYen(overheadSubtotal);
        if (kpiOrderedCountEl) kpiOrderedCountEl.textContent = String(orderedItemCount);
        if (kpiTotalQtyEl) kpiTotalQtyEl.textContent = totalQty.toLocaleString('ja-JP');
        if (filterOrderedCountEl) filterOrderedCountEl.textContent = String(orderedItemCount);

        updateUnsavedState();
    };

    trackedInputs.forEach((input) => {
        input.addEventListener('input', recalculate);
    });

    // 個別行の現行マスター単価ワンクリック反映
    bulkForm.querySelectorAll('.btn-apply-single-master-price').forEach((btn) => {
        btn.addEventListener('click', () => {
            const row = btn.closest('.rental-equipment-row');
            const priceInput = row?.querySelector('.input-line-unit-price');
            const masterPrice = btn.dataset.masterPrice;
            if (!priceInput || masterPrice === undefined || masterPrice === '') return;

            priceInput.value = masterPrice;
            recalculate();
            showToast('適用単価欄に現行マスター単価を反映しました。「数量・単価を一括保存」で確定してください。', 'info');
        });
    });
}
