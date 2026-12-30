import { parseJsonDataset } from '../utils/dom.js';
import { closeModal, openModal } from '../utils/modal.js';

/**
 * ブース・設備マスター 新規登録・編集兼用 フォームモーダル (#modal-master-form)
 */
export function initMasterFormModal() {
    const modal = document.getElementById('modal-master-form');
    const form = document.getElementById('masterEditForm');
    if (!modal || !form) return;

    const modalTitle = document.getElementById('masterFormModalTitle');
    const closeBtn = document.getElementById('masterModalCloseBtn');
    const cancelBtn = document.getElementById('masterModalCancelBtn');
    const submitBtn = document.getElementById('masterModalSubmitBtn');
    const formMethod = document.getElementById('masterFormMethod');

    const selectCategory = document.getElementById('selectMasterCategory');
    const selectParticipationDays = document.getElementById('selectParticipationDays');
    const selectBoothType = document.getElementById('selectBoothType');
    const selectArea = document.getElementById('selectMasterArea');
    const inputName = document.getElementById('inputMasterName');
    const rowVendor = document.getElementById('rowVendorSelect');
    const selectVendor = document.getElementById('selectVendor');

    const equipmentsRows = document.getElementById('masterEquipmentsRows');
    const equipmentsEmptyHint = document.getElementById('masterEquipmentsEmptyHint');
    const btnAddEquipmentRow = document.getElementById('btnAddMasterEquipmentRow');

    const inputLocation = document.getElementById('inputLocation');
    const textareaNotes = document.getElementById('textareaNotes');

    const masterEquipments = parseJsonDataset(form, 'masterEquipments', []) || [];

    const getSelectedGroup = () => {
        if (!selectCategory) return 'booth';
        const opt = selectCategory.options[selectCategory.selectedIndex];
        return opt?.dataset.group || 'booth';
    };

    const updateModalTitle = (text) => {
        if (!modalTitle) return;
        const spans = modalTitle.querySelectorAll('span');
        if (spans.length >= 2) {
            spans[1].textContent = text;
        } else {
            modalTitle.textContent = text;
        }
    };

    const syncAreaOptions = (selectedAreaId = '') => {
        if (!selectArea) return;
        const selectedStr = selectedAreaId !== null && selectedAreaId !== undefined ? String(selectedAreaId) : '';
        Array.from(selectArea.options).forEach((option) => {
            if (option.dataset.inactive === '1') {
                const allowCurrent = selectedStr !== '' && option.value === selectedStr;
                option.disabled = !allowCurrent;
                option.hidden = !allowCurrent;
            } else {
                option.disabled = false;
                option.hidden = false;
            }
        });
    };

    const syncCategoryGroupUI = () => {
        const isBooth = getSelectedGroup() === 'booth';
        rowVendor?.classList.toggle('hidden', !isBooth);
    };

    const updateEquipmentsEmptyHint = () => {
        if (!equipmentsEmptyHint || !equipmentsRows) return;
        equipmentsEmptyHint.classList.toggle('hidden', equipmentsRows.children.length > 0);
    };

    const reindexEquipmentRows = () => {
        if (!equipmentsRows) return;
        Array.from(equipmentsRows.children).forEach((rowEl, idx) => {
            const selectEl = rowEl.querySelector('.master-equip-select');
            const qtyEl = rowEl.querySelector('.master-equip-qty');
            const noteEl = rowEl.querySelector('.master-equip-note');
            if (selectEl) selectEl.name = `equipments[${idx}][equipment_id]`;
            if (qtyEl) qtyEl.name = `equipments[${idx}][quantity]`;
            if (noteEl) noteEl.name = `equipments[${idx}][notes]`;
        });
    };

    const appendEquipmentRow = (preset = null) => {
        if (!equipmentsRows) return;

        const row = document.createElement('div');
        row.className = 'flex flex-wrap sm:flex-nowrap items-center gap-1.5 bg-white border border-sky-200 rounded-lg p-1.5';

        const selectEl = document.createElement('select');
        selectEl.className =
            'master-equip-select flex-1 min-w-[180px] bg-slate-50 border border-slate-300 rounded-md py-1 px-2 text-xs text-slate-800 focus:bg-white focus:ring-1 focus:ring-indigo-500';
        const placeholderOpt = document.createElement('option');
        placeholderOpt.value = '';
        placeholderOpt.textContent = '資機材を選択...';
        selectEl.appendChild(placeholderOpt);

        masterEquipments.forEach((eq) => {
            const opt = document.createElement('option');
            opt.value = String(eq.id);
            const specPart = eq.specification ? ` (${eq.specification})` : '';
            opt.textContent = `${eq.name}${specPart} [${eq.type_label}・${eq.unit}]`;
            selectEl.appendChild(opt);
        });
        if (preset?.equipment_id) selectEl.value = String(preset.equipment_id);

        const qtyEl = document.createElement('input');
        qtyEl.type = 'number';
        qtyEl.min = '1';
        qtyEl.max = '999';
        qtyEl.value = preset?.quantity ? String(preset.quantity) : '1';
        qtyEl.className =
            'master-equip-qty w-16 bg-slate-50 border border-slate-300 rounded-md py-1 px-2 text-xs font-mono font-bold text-right text-slate-800';
        qtyEl.placeholder = '数量';

        const noteEl = document.createElement('input');
        noteEl.type = 'text';
        noteEl.maxLength = '255';
        noteEl.value = preset?.notes ? String(preset.notes) : '';
        noteEl.className = 'master-equip-note w-32 sm:w-36 bg-slate-50 border border-slate-300 rounded-md py-1 px-2 text-xs text-slate-700';
        noteEl.placeholder = '用途メモ';

        const removeBtn = document.createElement('button');
        removeBtn.type = 'button';
        removeBtn.className =
            'px-2 py-1 bg-red-50 hover:bg-red-100 text-red-600 border border-red-200 rounded-md text-[11px] font-bold transition cursor-pointer shrink-0';
        removeBtn.textContent = '✕';
        removeBtn.addEventListener('click', () => {
            row.remove();
            reindexEquipmentRows();
            updateEquipmentsEmptyHint();
        });

        row.append(selectEl, qtyEl, noteEl, removeBtn);
        equipmentsRows.appendChild(row);
        reindexEquipmentRows();
        updateEquipmentsEmptyHint();
    };

    const renderEquipmentRows = (items) => {
        if (!equipmentsRows) return;
        equipmentsRows.replaceChildren();
        if (Array.isArray(items)) {
            items.forEach((item) => appendEquipmentRow(item));
        }
        updateEquipmentsEmptyHint();
    };

    const close = () => closeModal(modal);

    closeBtn?.addEventListener('click', close);
    cancelBtn?.addEventListener('click', close);
    modal.addEventListener('click', (e) => {
        if (e.target === modal) close();
    });

    btnAddEquipmentRow?.addEventListener('click', () => appendEquipmentRow());
    selectCategory?.addEventListener('change', () => {
        syncCategoryGroupUI();
    });

    document.getElementById('btnOpenCreateMasterModal')?.addEventListener('click', () => {
        form.action = form.dataset.storeUrl;
        if (formMethod) formMethod.value = 'POST';

        updateModalTitle('新規ブース・設備マスター登録');
        if (submitBtn) submitBtn.textContent = '➕ 登録する';

        if (selectCategory) selectCategory.selectedIndex = 0;
        if (selectParticipationDays) selectParticipationDays.value = 'both';
        if (selectBoothType) selectBoothType.value = 'tent';
        syncAreaOptions('');
        if (selectArea) selectArea.value = '';
        if (inputName) inputName.value = '';
        if (selectVendor) selectVendor.value = '';
        if (inputLocation) inputLocation.value = '';
        if (textareaNotes) textareaNotes.value = '';
        renderEquipmentRows([]);

        syncCategoryGroupUI();

        openModal(modal);
        setTimeout(() => inputName?.focus(), 50);
    });

    document.querySelectorAll('[data-action="open-edit-master-modal"]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const payload = parseJsonDataset(btn, 'master', {}) || {};

            form.action = payload.update_url || `${form.dataset.baseUpdateUrl}/${payload.id}`;
            if (formMethod) formMethod.value = 'PUT';

            updateModalTitle(`マスター編集 (${payload.display_name || ''})`);
            if (submitBtn) submitBtn.textContent = '💾 変更を保存する';

            if (selectCategory && payload.category) selectCategory.value = payload.category;
            if (selectParticipationDays) selectParticipationDays.value = payload.participation_days || 'both';
            if (selectBoothType) selectBoothType.value = payload.booth_type || '';
            syncAreaOptions(payload.area_id || '');
            if (selectArea) selectArea.value = payload.area_id || '';
            if (inputName) inputName.value = payload.name || '';
            if (selectVendor) selectVendor.value = payload.vendor_id || '';
            if (inputLocation) inputLocation.value = payload.location_description || '';
            if (textareaNotes) textareaNotes.value = payload.notes || '';

            renderEquipmentRows(Array.isArray(payload.equipments) ? payload.equipments : []);
            syncCategoryGroupUI();

            openModal(modal);
            setTimeout(() => inputName?.focus(), 50);
        });
    });

    form.addEventListener('submit', () => {
        if (getSelectedGroup() !== 'booth') {
            if (selectVendor) selectVendor.value = '';
        }
        reindexEquipmentRows();
    });
}
