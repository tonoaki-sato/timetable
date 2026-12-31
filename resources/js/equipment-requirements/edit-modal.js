import { parseJsonDataset } from '../utils/dom.js';
import { closeModal, openModal } from '../utils/modal.js';
import { formatBalanceState } from './balance.js';

/**
 * 年次 資機材必要数・在庫管理: 個別編集モーダル (#modal-equipment-requirement-edit)
 *
 * @param {{ hasOtherRowDirtyChanges?: (excludeEquipmentId: string|number|null|undefined) => boolean }} options
 */
export function initRequirementEditModal({ hasOtherRowDirtyChanges = () => false } = {}) {
    const modal = document.getElementById('modal-equipment-requirement-edit');
    const form = document.getElementById('form-equipment-requirement-edit');
    if (!modal || !form) {
        return;
    }

    const nameEl = document.getElementById('edit-req-name');
    const typeEl = document.getElementById('edit-req-type');
    const codeEl = document.getElementById('edit-req-code');
    const specEl = document.getElementById('edit-req-spec');
    const autoQtyEl = document.getElementById('edit-req-auto-qty');

    const dirtyWarningEl = document.getElementById('edit-req-dirty-warning');

    const requiredInput = document.getElementById('edit_req_required_quantity');
    const stockFieldEl = document.getElementById('edit-req-stock-field');
    const stockInput = document.getElementById('edit_req_stock_quantity');
    const bringInFieldEl = document.getElementById('edit-req-bring-in-field');
    const bringInInput = document.getElementById('edit_req_bring_in_quantity');
    const notesInput = document.getElementById('edit_req_notes');

    const unitRequiredEl = document.getElementById('edit-req-unit-required');
    const unitStockEl = document.getElementById('edit-req-unit-stock');
    const unitBringInEl = document.getElementById('edit-req-unit-bring-in');

    const balanceRowEl = document.getElementById('edit-req-balance-row');
    const balancePreviewEl = document.getElementById('edit-req-balance-preview');

    const metaActionInput = document.getElementById('edit_meta_form_action');
    const metaEquipmentIdInput = document.getElementById('edit_meta_equipment_id');
    const metaTypeInput = document.getElementById('edit_meta_equipment_type');
    const metaNameInput = document.getElementById('edit_meta_equipment_name');
    const metaCodeInput = document.getElementById('edit_meta_equipment_code');
    const metaSpecInput = document.getElementById('edit_meta_equipment_spec');
    const metaUnitInput = document.getElementById('edit_meta_equipment_unit');
    const metaAutoQtyInput = document.getElementById('edit_meta_auto_qty');

    let currentType = '';
    let currentAutoQty = 0;

    const updateBalancePreview = () => {
        if (!balancePreviewEl || (currentType !== 'committee' && currentType !== 'personal')) {
            return;
        }
        const supplyRaw = currentType === 'personal'
            ? (bringInInput ? bringInInput.value : '')
            : (stockInput ? stockInput.value : '');
        const reqRaw = requiredInput ? requiredInput.value : '';
        const state = formatBalanceState(currentAutoQty, reqRaw, supplyRaw);
        balancePreviewEl.textContent = state.text;
        balancePreviewEl.className = state.className;
    };

    const applyTypeFields = (type) => {
        const isCommittee = type === 'committee';
        const isPersonal = type === 'personal';

        if (stockFieldEl) {
            stockFieldEl.classList.toggle('hidden', !isCommittee);
        }
        if (stockInput) {
            stockInput.disabled = !isCommittee;
        }

        if (bringInFieldEl) {
            bringInFieldEl.classList.toggle('hidden', !isPersonal);
        }
        if (bringInInput) {
            bringInInput.disabled = !isPersonal;
        }

        if (balanceRowEl) {
            balanceRowEl.classList.toggle('hidden', !isCommittee && !isPersonal);
        }
    };

    const populateHeaderAndMeta = (payload) => {
        const unit = payload.unit || '個';
        currentType = payload.type || '';
        currentAutoQty = parseInt(String(payload.auto_required_quantity ?? 0), 10) || 0;

        if (payload.update_url) {
            form.action = payload.update_url;
        }

        if (nameEl) {
            nameEl.textContent = payload.name || '—';
        }
        if (codeEl) {
            codeEl.textContent = payload.code || '—';
        }
        if (specEl) {
            specEl.textContent = payload.specification || '—';
        }
        if (autoQtyEl) {
            autoQtyEl.textContent = `${currentAutoQty.toLocaleString('ja-JP')} ${unit}`;
        }
        if (typeEl) {
            const icon = payload.type_icon ? `${payload.type_icon} ` : '';
            const label = payload.type_label || (currentType === 'committee' ? '実行委員会管理（自前保有）' : currentType === 'personal' ? '私物（個人持ち込み）' : 'イベント会社提携レンタル');
            typeEl.textContent = `${icon}${label}`;
            typeEl.className = `inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold border ${payload.type_badge_classes || 'bg-slate-100 text-slate-700 border-slate-200'}`;
        }

        if (unitRequiredEl) unitRequiredEl.textContent = unit;
        if (unitStockEl) unitStockEl.textContent = unit;
        if (unitBringInEl) unitBringInEl.textContent = unit;
        if (requiredInput) requiredInput.placeholder = String(currentAutoQty);

        if (metaActionInput) metaActionInput.value = form.action;
        if (metaEquipmentIdInput) metaEquipmentIdInput.value = String(payload.equipment_id ?? '');
        if (metaTypeInput) metaTypeInput.value = currentType;
        if (metaNameInput) metaNameInput.value = payload.name || '';
        if (metaCodeInput) metaCodeInput.value = payload.code || '';
        if (metaSpecInput) metaSpecInput.value = payload.specification || '';
        if (metaUnitInput) metaUnitInput.value = unit;
        if (metaAutoQtyInput) metaAutoQtyInput.value = String(currentAutoQty);

        applyTypeFields(currentType);
    };

    const openEdit = (btn, payload) => {
        if (!payload || typeof payload !== 'object') {
            return;
        }

        populateHeaderAndMeta(payload);

        // 同一行のインライン入力に直前の値があればそれを引き継ぐ
        const row = btn.closest('.edition-equip-row');
        const inlineReqInput = row?.querySelector('.input-required-qty');
        const inlineSupplyInput = row?.querySelector('.input-supply-qty');

        if (requiredInput) {
            if (inlineReqInput) {
                requiredInput.value = inlineReqInput.value;
            } else {
                requiredInput.value = payload.manual_required_quantity !== null && payload.manual_required_quantity !== undefined
                    ? String(payload.manual_required_quantity)
                    : '';
            }
        }

        if (stockInput) {
            if (currentType === 'committee' && inlineSupplyInput) {
                stockInput.value = inlineSupplyInput.value;
            } else {
                stockInput.value = payload.stock_quantity !== null && payload.stock_quantity !== undefined
                    ? String(payload.stock_quantity)
                    : '';
            }
        }

        if (bringInInput) {
            if (currentType === 'personal' && inlineSupplyInput) {
                bringInInput.value = inlineSupplyInput.value;
            } else {
                bringInInput.value = payload.bring_in_quantity !== null && payload.bring_in_quantity !== undefined
                    ? String(payload.bring_in_quantity)
                    : '';
            }
        }

        if (notesInput) {
            notesInput.value = payload.edition_notes || '';
        }

        if (dirtyWarningEl) {
            dirtyWarningEl.classList.toggle('hidden', !hasOtherRowDirtyChanges(payload.equipment_id));
        }

        updateBalancePreview();
        openModal(modal);
    };

    document.querySelectorAll('.btn-edit-requirement').forEach((btn) => {
        btn.addEventListener('click', () => {
            const payload = parseJsonDataset(btn, 'editRequirement');
            if (payload) {
                openEdit(btn, payload);
            }
        });
    });

    requiredInput?.addEventListener('input', updateBalancePreview);
    stockInput?.addEventListener('input', updateBalancePreview);
    bringInInput?.addEventListener('input', updateBalancePreview);

    modal.querySelectorAll('.btn-close-modal, .modal-backdrop').forEach((el) => {
        el.addEventListener('click', () => closeModal(modal));
    });

    if (modal.dataset.reopenOnError === '1' && modal.dataset.oldAction) {
        const type = modal.dataset.oldType || '';
        const typeMeta = type === 'committee'
            ? { icon: '🏛️', label: '実行委員会管理（自前保有）', badgeClasses: 'bg-emerald-50 text-emerald-800 border border-emerald-200' }
            : type === 'personal'
                ? { icon: '🎒', label: '私物（個人持ち込み）', badgeClasses: 'bg-amber-50 text-amber-800 border border-amber-200' }
                : { icon: '🏢', label: 'イベント会社提携レンタル', badgeClasses: 'bg-sky-50 text-sky-800 border border-sky-200' };

        populateHeaderAndMeta({
            equipment_id: modal.dataset.oldEquipmentId || '',
            type,
            type_icon: typeMeta.icon,
            type_label: typeMeta.label,
            type_badge_classes: typeMeta.badgeClasses,
            name: modal.dataset.oldName || '',
            code: modal.dataset.oldCode || '',
            specification: modal.dataset.oldSpec || '',
            unit: modal.dataset.oldUnit || '個',
            auto_required_quantity: modal.dataset.oldAutoQty || '0',
            update_url: modal.dataset.oldAction,
        });
        updateBalancePreview();
        openModal(modal);
    }
}
