import { closeModal, openModal } from '../utils/modal.js';
import { confirmDialog } from '../utils/ui.js';

function bindModalCloseHandlers(modal) {
    if (!modal) return;
    modal.querySelectorAll('.btn-close-modal, .modal-backdrop').forEach((el) => {
        el.addEventListener('click', () => closeModal(modal));
    });
}

export function initSimpleModalTriggers() {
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

export function initEquipmentLineDetailModal() {
    const modal = document.getElementById('modal-rental-line-detail');
    if (!modal) return;

    bindModalCloseHandlers(modal);

    const nameEl = document.getElementById('detail-rental-name');
    const specEl = document.getElementById('detail-rental-spec');
    const qtyEl = document.getElementById('detail-rental-qty');
    const requiredEl = document.getElementById('detail-rental-required');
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

            const unit = payload.unit || '個';
            const qty = Number(payload.quantity || 0);

            if (nameEl) nameEl.textContent = payload.name || '—';
            if (specEl) specEl.textContent = payload.specification || '';
            if (qtyEl) {
                qtyEl.textContent = `${qty.toLocaleString('ja-JP')} ${unit}`;
            }
            if (requiredEl) {
                if (payload.required_quantity === null || payload.required_quantity === undefined) {
                    requiredEl.textContent = payload.is_spot ? '—（スポット追加）' : '—';
                } else {
                    const req = Number(payload.required_quantity);
                    const diff = qty - req;
                    let diffLabel = '一致';
                    if (diff < 0) diffLabel = `不足 ${diff}`;
                    else if (diff > 0) diffLabel = `余剰 +${diff}`;
                    requiredEl.textContent = `${req.toLocaleString('ja-JP')} ${unit}（${diffLabel}）`;
                }
            }
            if (priceEl) {
                priceEl.textContent = `¥${Number(payload.unit_price || 0).toLocaleString('ja-JP')} × ${qty.toLocaleString('ja-JP')} = ¥${Number(payload.subtotal || 0).toLocaleString('ja-JP')}`;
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
                        right.textContent = h.notes || h.creator_name || '';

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

export function initAddEquipmentModalAutofill() {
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

export function initEditEquipmentModal() {
    const modal = document.getElementById('modal-rental-edit-equipment');
    const form = document.getElementById('form-rental-edit-equipment');
    if (!modal || !form) return;

    bindModalCloseHandlers(modal);

    const masterInfoEl = document.getElementById('edit_equip_master_info');
    const nameEl = document.getElementById('edit_equip_name');
    const unitEl = document.getElementById('edit_equip_unit');
    const qtyEl = document.getElementById('edit_equip_qty');
    const priceEl = document.getElementById('edit_equip_price');
    const notesEl = document.getElementById('edit_equip_notes');

    document.querySelectorAll('.btn-edit-equipment-line').forEach((btn) => {
        btn.addEventListener('click', () => {
            let payload = {};
            try {
                payload = JSON.parse(btn.dataset.equipment || '{}');
            } catch (err) {
                console.error('Failed to parse equipment edit payload:', err);
                return;
            }

            if (payload.update_url) form.action = payload.update_url;
            if (nameEl) nameEl.value = payload.name || '';
            if (unitEl) unitEl.value = payload.unit || '個';
            if (qtyEl) qtyEl.value = String(payload.quantity ?? 0);
            if (priceEl) priceEl.value = String(payload.unit_price ?? 0);
            if (notesEl) notesEl.value = payload.notes || '';

            if (masterInfoEl) {
                if (!payload.is_spot && payload.master_name) {
                    const specSuffix = payload.specification ? `（${payload.specification}）` : '';
                    masterInfoEl.textContent = `マスター参照: ${payload.master_name}${specSuffix}`;
                    masterInfoEl.classList.remove('hidden');
                } else {
                    masterInfoEl.textContent = 'スポット追加品目（マスター非紐付き）';
                    masterInfoEl.classList.remove('hidden');
                }
            }

            openModal(modal);
        });
    });
}

export function initExpenseFormModal() {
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
    const rateEl = document.getElementById('expense_rate');
    const notesEl = document.getElementById('expense_notes');
    const fixedFields = document.getElementById('expense-fixed-fields');
    const overheadFields = document.getElementById('expense-overhead-fields');
    const discountHint = document.getElementById('expense-discount-hint');
    const previewEl = document.getElementById('expense-overhead-preview');

    const formatYen = (val) => `¥${val.toLocaleString('ja-JP')}`;

    const updateOverheadPreview = () => {
        if (!previewEl || !rateEl) return;
        const eqSubtotal = Math.max(0, parseInt(form.dataset.equipmentSubtotal || '0', 10) || 0);
        const laborSubtotal = Math.max(0, parseInt(form.dataset.laborExpenseSubtotal || '0', 10) || 0);
        const base = eqSubtotal + laborSubtotal;
        const rate = Math.max(0, Math.min(100, parseFloat(rateEl.value || '0') || 0));
        const rateBp = Math.round(rate * 100);
        const amount = (base <= 0 || rateBp <= 0) ? 0 : Math.floor((base * rateBp) / 10000);
        const rateLabel = Number.isInteger(rate) ? String(rate) : String(Math.round(rate * 100) / 100);

        previewEl.textContent = `算出プレビュー: (資機材費 ${formatYen(eqSubtotal)} ＋ 労務費等 ${formatYen(laborSubtotal)}) × ${rateLabel}% = ${formatYen(amount)}（円未満切り捨て）`;
    };

    const syncFieldsByType = () => {
        if (!typeEl) return;
        const isOverhead = typeEl.value === 'overhead';
        const isDiscount = typeEl.value === 'discount';

        if (fixedFields) fixedFields.classList.toggle('hidden', isOverhead);
        if (overheadFields) overheadFields.classList.toggle('hidden', !isOverhead);
        if (discountHint) discountHint.classList.toggle('hidden', !isDiscount);

        [qtyEl, unitEl, priceEl].forEach((el) => {
            if (!el) return;
            el.disabled = isOverhead;
            el.required = !isOverhead;
        });

        if (rateEl) {
            rateEl.disabled = !isOverhead;
            rateEl.required = isOverhead;
        }

        if (isOverhead) {
            updateOverheadPreview();
        }
    };

    if (typeEl) {
        typeEl.addEventListener('change', () => {
            if (typeEl.value === 'overhead' && nameEl && nameEl.value.trim() === '') {
                nameEl.value = '営業経費';
            }
            syncFieldsByType();
        });
    }

    if (rateEl) {
        rateEl.addEventListener('input', updateOverheadPreview);
    }

    const createBtn = document.getElementById('btn-open-add-expense-line');
    if (createBtn) {
        createBtn.addEventListener('click', () => {
            form.action = form.dataset.storeUrl || form.action;
            if (methodEl) methodEl.value = 'POST';
            if (titleEl) titleEl.textContent = '🚚 労務費等・営業経費・値引きの追加';
            if (typeEl) typeEl.value = 'expense';
            if (nameEl) nameEl.value = '';
            if (qtyEl) qtyEl.value = '1';
            if (unitEl) unitEl.value = '式';
            if (priceEl) priceEl.value = '0';
            if (rateEl) rateEl.value = '10';
            if (notesEl) notesEl.value = '';
            syncFieldsByType();
            openModal(modal);
        });
    }

    const createOverheadBtn = document.getElementById('btn-open-add-overhead-line');
    if (createOverheadBtn) {
        createOverheadBtn.addEventListener('click', () => {
            form.action = form.dataset.storeUrl || form.action;
            if (methodEl) methodEl.value = 'POST';
            if (titleEl) titleEl.textContent = '📊 営業経費（定率経費）の追加';
            if (typeEl) typeEl.value = 'overhead';
            if (nameEl) nameEl.value = '営業経費';
            if (qtyEl) qtyEl.value = '1';
            if (unitEl) unitEl.value = '式';
            if (priceEl) priceEl.value = '0';
            if (rateEl) rateEl.value = '10';
            if (notesEl) notesEl.value = '';
            syncFieldsByType();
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
            if (titleEl) titleEl.textContent = '✏️ 労務費等・営業経費・値引きの編集';
            if (typeEl) typeEl.value = payload.line_type || 'expense';
            if (nameEl) nameEl.value = payload.name || '';
            if (qtyEl) qtyEl.value = String(payload.quantity ?? 1);
            if (unitEl) unitEl.value = payload.unit || '式';
            if (priceEl) priceEl.value = String(payload.unit_price ?? 0);
            if (rateEl) rateEl.value = payload.rate !== null && payload.rate !== undefined ? String(payload.rate) : '10';
            if (notesEl) notesEl.value = payload.notes || '';
            syncFieldsByType();
            openModal(modal);
        });
    });
}

export function initDeleteLineButtons() {
    const deleteForm = document.getElementById('form-rental-line-delete');
    if (!deleteForm) return;

    document.querySelectorAll('.btn-delete-rental-line').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const url = btn.dataset.deleteUrl;
            const name = btn.dataset.lineName || 'この明細';
            if (!url) return;

            const ok = await confirmDialog(`「${name}」を削除しますか？`, {
                variant: 'danger',
                confirmText: '削除する',
            });
            if (!ok) return;

            deleteForm.action = url;
            deleteForm.submit();
        });
    });
}
