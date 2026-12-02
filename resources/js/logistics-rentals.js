/**
 * レンタル資機材 数量・レンタル料管理スクリプト (CSP準拠・外部JavaScriptモジュール)
 */
document.addEventListener('DOMContentLoaded', () => {
    initSimpleModalTriggers();
    initEquipmentLineDetailModal();
    initAddEquipmentModalAutofill();
    initExpenseFormModal();
    initDeleteLineButtons();
    initRealtimeSubtotalPreview();
});

function openModal(modal) {
    if (!modal) return;
    modal.classList.remove('hidden');
    document.body.classList.add('overflow-hidden');
}

function closeModal(modal) {
    if (!modal) return;
    modal.classList.add('hidden');
    document.body.classList.remove('overflow-hidden');
}

function bindModalCloseHandlers(modal) {
    if (!modal) return;
    modal.querySelectorAll('.btn-close-modal, .modal-backdrop').forEach((el) => {
        el.addEventListener('click', () => closeModal(modal));
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
            closeModal(modal);
        }
    });
}

function initSimpleModalTriggers() {
    const pairs = [
        ['btn-open-rental-order-meta', 'modal-rental-order-meta'],
        ['btn-open-add-equipment-line', 'modal-rental-add-equipment'],
        ['btn-open-rental-clone', 'modal-rental-clone'],
    ];

    pairs.forEach(([btnId, modalId]) => {
        const btn = document.getElementById(btnId);
        const modal = document.getElementById(modalId);
        if (!modal) return;

        bindModalCloseHandlers(modal);
        if (btn) {
            btn.addEventListener('click', () => openModal(modal));
        }
    });
}

function initEquipmentLineDetailModal() {
    const modal = document.getElementById('modal-rental-line-detail');
    if (!modal) return;

    bindModalCloseHandlers(modal);

    const nameEl = document.getElementById('detail-rental-name');
    const specEl = document.getElementById('detail-rental-spec');
    const qtyEl = document.getElementById('detail-rental-qty');
    const priceEl = document.getElementById('detail-rental-price');
    const notesEl = document.getElementById('detail-rental-notes');
    const masterPriceEl = document.getElementById('detail-rental-master-price');
    const historiesEl = document.getElementById('detail-rental-histories');

    document.querySelectorAll('.btn-view-rental-line').forEach((btn) => {
        btn.addEventListener('click', () => {
            let payload = {};
            try {
                payload = JSON.parse(btn.dataset.line || '{}');
            } catch (err) {
                console.error('Failed to parse rental line detail payload:', err);
                return;
            }

            if (nameEl) nameEl.textContent = payload.name || '—';
            if (specEl) specEl.textContent = payload.specification || '';
            if (qtyEl) {
                const unit = payload.unit || '個';
                qtyEl.textContent = `計 ${Number(payload.total_quantity || 0).toLocaleString('ja-JP')}${unit} (運営 ${payload.quantity || 0} + ござ市 ${payload.goza_quantity || 0})`;
            }
            if (priceEl) {
                priceEl.textContent = `¥${Number(payload.unit_price || 0).toLocaleString('ja-JP')} × ${payload.total_quantity || 0} = ¥${Number(payload.subtotal || 0).toLocaleString('ja-JP')}`;
            }
            if (notesEl) notesEl.textContent = payload.notes || '—';
            if (masterPriceEl) {
                masterPriceEl.textContent = payload.master_unit_price !== null && payload.master_unit_price !== undefined
                    ? `現行マスター: ¥${Number(payload.master_unit_price).toLocaleString('ja-JP')} (${payload.master_revised_at || '—'})`
                    : 'マスター単価未設定';
            }

            if (historiesEl) {
                historiesEl.replaceChildren();
                const histories = Array.isArray(payload.histories) ? payload.histories : [];
                if (!histories.length) {
                    const empty = document.createElement('p');
                    empty.className = 'text-slate-400';
                    empty.textContent = '単価改定履歴はまだ記録されていません。';
                    historiesEl.appendChild(empty);
                } else {
                    histories.forEach((h) => {
                        const row = document.createElement('div');
                        row.className = 'flex items-center justify-between gap-2 bg-white border border-sky-200/70 rounded-lg px-2.5 py-1.5';

                        const left = document.createElement('span');
                        left.className = 'font-mono text-slate-700';
                        left.textContent = `${h.revised_at || '—'} : ${h.formatted_price || '¥0'}`;

                        const right = document.createElement('span');
                        right.className = 'text-slate-500 truncate max-w-xs';
                        right.textContent = h.note || h.creator_name || '';

                        row.appendChild(left);
                        row.appendChild(right);
                        historiesEl.appendChild(row);
                    });
                }
            }

            openModal(modal);
        });
    });
}

function initAddEquipmentModalAutofill() {
    const selectEl = document.getElementById('add_equip_master_id');
    const nameEl = document.getElementById('add_equip_name');
    const unitEl = document.getElementById('add_equip_unit');
    const priceEl = document.getElementById('add_equip_price');
    if (!selectEl) return;

    selectEl.addEventListener('change', () => {
        const selected = selectEl.options[selectEl.selectedIndex];
        if (!selected || !selected.value) return;

        if (nameEl && selected.dataset.name) nameEl.value = selected.dataset.name;
        if (unitEl && selected.dataset.unit) unitEl.value = selected.dataset.unit;
        if (priceEl) {
            priceEl.value = selected.dataset.price !== undefined && selected.dataset.price !== ''
                ? selected.dataset.price
                : '0';
        }
    });
}

function initExpenseFormModal() {
    const modal = document.getElementById('modal-rental-expense-form');
    const form = document.getElementById('form-rental-expense-mutation');
    if (!modal || !form) return;

    bindModalCloseHandlers(modal);

    const titleEl = document.getElementById('rental-expense-modal-title');
    const methodEl = document.getElementById('expense-form-method');
    const typeEl = document.getElementById('expense_line_type');
    const nameEl = document.getElementById('expense_name');
    const qtyEl = document.getElementById('expense_quantity');
    const unitEl = document.getElementById('expense_unit');
    const priceEl = document.getElementById('expense_unit_price');
    const notesEl = document.getElementById('expense_notes');

    const createBtn = document.getElementById('btn-open-add-expense-line');
    if (createBtn) {
        createBtn.addEventListener('click', () => {
            form.action = form.dataset.storeUrl || form.action;
            if (methodEl) methodEl.value = 'POST';
            if (titleEl) titleEl.textContent = '🚚 諸経費・値引きの追加';
            if (typeEl) typeEl.value = 'expense';
            if (nameEl) nameEl.value = '';
            if (qtyEl) qtyEl.value = '1';
            if (unitEl) unitEl.value = '式';
            if (priceEl) priceEl.value = '0';
            if (notesEl) notesEl.value = '';
            openModal(modal);
        });
    }

    document.querySelectorAll('.btn-edit-expense-line').forEach((btn) => {
        btn.addEventListener('click', () => {
            let payload = {};
            try {
                payload = JSON.parse(btn.dataset.expense || '{}');
            } catch (err) {
                console.error('Failed to parse expense payload:', err);
                return;
            }

            if (payload.update_url) form.action = payload.update_url;
            if (methodEl) methodEl.value = 'PUT';
            if (titleEl) titleEl.textContent = '✏️ 諸経費・値引きの編集';
            if (typeEl) typeEl.value = payload.line_type || 'expense';
            if (nameEl) nameEl.value = payload.name || '';
            if (qtyEl) qtyEl.value = String(payload.quantity ?? 1);
            if (unitEl) unitEl.value = payload.unit || '式';
            if (priceEl) priceEl.value = String(payload.unit_price ?? 0);
            if (notesEl) notesEl.value = payload.notes || '';
            openModal(modal);
        });
    });
}

function initDeleteLineButtons() {
    const deleteForm = document.getElementById('form-rental-line-delete');
    if (!deleteForm) return;

    document.querySelectorAll('.btn-delete-rental-line').forEach((btn) => {
        btn.addEventListener('click', () => {
            const url = btn.dataset.deleteUrl;
            const name = btn.dataset.lineName || 'この明細';
            if (!url) return;
            if (!window.confirm(`「${name}」を削除しますか？`)) return;

            deleteForm.action = url;
            deleteForm.submit();
        });
    });
}

function initRealtimeSubtotalPreview() {
    const bulkForm = document.getElementById('form-rental-bulk-save');
    if (!bulkForm) return;

    const taxRate = parseFloat(bulkForm.dataset.taxRate || '10');
    const expenseSubtotal = parseInt(bulkForm.dataset.expenseSubtotal || '0', 10);
    const eqSubEl = document.getElementById('summary-equipment-subtotal');
    const exclEl = document.getElementById('summary-subtotal-excl-tax');
    const taxEl = document.getElementById('summary-tax-amount');
    const inclEl = document.getElementById('summary-total-incl-tax');
    const kpiInclEl = document.getElementById('kpi-rental-total-incl-tax');

    const formatYen = (val) => {
        if (val < 0) return `-¥${Math.abs(val).toLocaleString('ja-JP')}`;
        return `¥${val.toLocaleString('ja-JP')}`;
    };

    const recalculate = () => {
        let equipSubtotal = 0;
        bulkForm.querySelectorAll('.rental-equipment-row').forEach((row) => {
            const qtyInput = row.querySelector('.input-line-qty');
            const gozaInput = row.querySelector('.input-line-goza-qty');
            const priceInput = row.querySelector('.input-line-unit-price');
            const totalQtyCell = row.querySelector('.cell-line-total-qty');
            const subtotalCell = row.querySelector('.cell-line-subtotal');

            const qty = Math.max(0, parseInt(qtyInput?.value || '0', 10) || 0);
            const gozaQty = Math.max(0, parseInt(gozaInput?.value || '0', 10) || 0);
            const unitPrice = Math.max(0, parseInt(priceInput?.value || '0', 10) || 0);
            const totalQty = qty + gozaQty;
            const lineSubtotal = totalQty * unitPrice;

            if (totalQtyCell) totalQtyCell.textContent = totalQty.toLocaleString('ja-JP');
            if (subtotalCell) subtotalCell.textContent = formatYen(lineSubtotal);
            equipSubtotal += lineSubtotal;
        });

        const exclTotal = Math.max(0, equipSubtotal + expenseSubtotal);
        const taxAmount = Math.floor(exclTotal * (taxRate / 100));
        const inclTotal = exclTotal + taxAmount;

        if (eqSubEl) eqSubEl.textContent = formatYen(equipSubtotal);
        if (exclEl) exclEl.textContent = formatYen(exclTotal);
        if (taxEl) taxEl.textContent = formatYen(taxAmount);
        if (inclEl) inclEl.textContent = formatYen(inclTotal);
        if (kpiInclEl) kpiInclEl.textContent = formatYen(inclTotal);
    };

    bulkForm.querySelectorAll('.input-line-qty, .input-line-goza-qty, .input-line-unit-price').forEach((input) => {
        input.addEventListener('input', recalculate);
    });
}
