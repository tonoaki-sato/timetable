/**
 * 搬入出作業（便）作成・編集モーダル & 複製モーダル管理
 */
export function initLogisticsOperationModal() {
    const formModal = document.getElementById('logistics-operation-form-modal');
    const cloneModal = document.getElementById('logistics-clone-modal');
    const form = document.getElementById('logistics-operation-form');

    if (!formModal || !form) {
        return;
    }

    const titleEl = document.getElementById('logistics-form-modal-title');
    const submitBtn = document.getElementById('op-form-submit-btn');
    const methodInput = document.getElementById('op_form_method');
    const storeUrl = formModal.dataset.storeUrl || '';
    const editionDates = safeJsonParse(formModal.dataset.editionDates, {});
    const equipmentsList = safeJsonParse(formModal.dataset.equipments, []);
    const quickGroups = safeJsonParse(formModal.dataset.quickGroups, {});
    const equipmentsMap = new Map(equipmentsList.map((eq) => [Number(eq.id), eq]));

    const dayPhaseSelect = document.getElementById('op_day_phase');
    const targetDateInput = document.getElementById('op_target_date');
    const startTimeInput = document.getElementById('op_start_time');
    const endTimeInput = document.getElementById('op_end_time');
    const opTitleInput = document.getElementById('op_title');
    const opTypeSelect = document.getElementById('op_operation_type');
    const fromSelect = document.getElementById('op_from_location_id');
    const fromText = document.getElementById('op_from_location');
    const toSelect = document.getElementById('op_to_location_id');
    const toText = document.getElementById('op_to_location');
    const sectionSelect = document.getElementById('op_section_id');
    const operatorSelect = document.getElementById('op_operator_type');
    const statusSelect = document.getElementById('op_status');
    const witnessStaffSelect = document.getElementById('op_witness_staff_id');
    const witnessRequiredCheck = document.getElementById('op_witness_required');
    const notesTextarea = document.getElementById('op_notes');

    const equipmentPicker = document.getElementById('op_equipment_picker');
    const itemsTbody = document.getElementById('op-items-tbody');
    const itemsEmpty = document.getElementById('op-items-empty');

    let rowIndexCounter = 0;

    const closeAllModals = () => {
        formModal.classList.add('hidden');
        cloneModal?.classList.add('hidden');
        document.getElementById('logistics-detail-modal')?.classList.add('hidden');
    };

    const syncEmptyState = () => {
        if (!itemsTbody || !itemsEmpty) {
            return;
        }
        const hasRows = itemsTbody.querySelectorAll('tr').length > 0;
        itemsEmpty.classList.toggle('hidden', hasRows);
    };

    const addItemRow = (item = {}) => {
        if (!itemsTbody) {
            return;
        }
        const idx = rowIndexCounter++;
        const tr = document.createElement('tr');
        tr.className = 'hover:bg-slate-50/60';
        if (item.equipment_id) {
            tr.dataset.equipmentId = String(item.equipment_id);
        }

        // Hidden fields: id, equipment_id, is_checked
        const idInput = createHiddenInput(`items[${idx}][id]`, item.id || '');
        const eqIdInput = createHiddenInput(`items[${idx}][equipment_id]`, item.equipment_id || '');
        const checkedInput = createHiddenInput(`items[${idx}][is_checked]`, item.is_checked ? '1' : '0');

        const nameTd = document.createElement('td');
        nameTd.className = 'py-1.5 px-2';
        const nameInput = document.createElement('input');
        nameInput.type = 'text';
        nameInput.name = `items[${idx}][item_name]`;
        nameInput.required = true;
        nameInput.maxLength = 120;
        nameInput.value = item.item_name || '';
        nameInput.placeholder = '品目・荷物名';
        nameInput.className = 'w-full px-2 py-1 bg-white border border-slate-300 rounded text-xs font-bold text-slate-800';
        nameTd.append(idInput, eqIdInput, checkedInput, nameInput);

        const qtyTd = document.createElement('td');
        qtyTd.className = 'py-1.5 px-2';
        const qtyInput = document.createElement('input');
        qtyInput.type = 'number';
        qtyInput.name = `items[${idx}][quantity]`;
        qtyInput.min = '1';
        qtyInput.value = item.quantity !== null && item.quantity !== undefined ? String(item.quantity) : '';
        qtyInput.placeholder = '—';
        qtyInput.className = 'w-full px-2 py-1 bg-white border border-slate-300 rounded text-xs font-mono text-slate-800';
        qtyTd.appendChild(qtyInput);

        const unitTd = document.createElement('td');
        unitTd.className = 'py-1.5 px-2';
        const unitInput = document.createElement('input');
        unitInput.type = 'text';
        unitInput.name = `items[${idx}][unit]`;
        unitInput.maxLength = 20;
        unitInput.value = item.unit || '';
        unitInput.placeholder = '個/式';
        unitInput.className = 'w-full px-2 py-1 bg-white border border-slate-300 rounded text-xs text-slate-800';
        unitTd.appendChild(unitInput);

        const noteTd = document.createElement('td');
        noteTd.className = 'py-1.5 px-2';
        const noteInput = document.createElement('input');
        noteInput.type = 'text';
        noteInput.name = `items[${idx}][quantity_note]`;
        noteInput.maxLength = 120;
        noteInput.value = item.quantity_note || '';
        noteInput.placeholder = '補足メモ';
        noteInput.className = 'w-full px-2 py-1 bg-white border border-slate-300 rounded text-xs text-slate-700';
        noteTd.appendChild(noteInput);

        const delTd = document.createElement('td');
        delTd.className = 'py-1.5 px-2 text-center';
        const delBtn = document.createElement('button');
        delBtn.type = 'button';
        delBtn.textContent = '✕';
        delBtn.title = '行を削除';
        delBtn.className = 'px-2 py-1 text-red-600 hover:bg-red-50 rounded font-bold text-xs cursor-pointer';
        delBtn.addEventListener('click', () => {
            tr.remove();
            syncEmptyState();
        });
        delTd.appendChild(delBtn);

        tr.append(nameTd, qtyTd, unitTd, noteTd, delTd);
        itemsTbody.appendChild(tr);
        syncEmptyState();
    };

    const addEquipmentById = (eqId) => {
        const eq = equipmentsMap.get(Number(eqId));
        if (!eq) {
            return;
        }
        // 既に同じ資材IDが行にある場合は重複追加しない
        if (itemsTbody?.querySelector(`tr[data-equipment-id="${eq.id}"]`)) {
            return;
        }
        addItemRow({
            equipment_id: eq.id,
            item_name: eq.name,
            quantity: eq.quantity ?? '',
            unit: eq.unit ?? '',
            quantity_note: '',
            is_checked: false,
        });
    };

    const resetForCreate = () => {
        form.action = storeUrl;
        if (methodInput) {
            methodInput.value = 'POST';
        }
        if (titleEl) {
            titleEl.textContent = '搬入出作業（便）の登録';
        }
        if (submitBtn) {
            submitBtn.textContent = '作業を保存する';
        }

        if (dayPhaseSelect) {
            dayPhaseSelect.value = 'pre_day';
        }
        if (targetDateInput) {
            targetDateInput.value = editionDates.pre_day || '';
        }
        if (startTimeInput) {
            startTimeInput.value = '';
        }
        if (endTimeInput) {
            endTimeInput.value = '';
        }
        if (opTitleInput) {
            opTitleInput.value = '';
        }
        if (opTypeSelect) {
            opTypeSelect.value = 'move';
        }
        if (fromSelect) {
            fromSelect.value = '';
        }
        if (fromText) {
            fromText.value = '';
        }
        if (toSelect) {
            toSelect.value = '';
        }
        if (toText) {
            toText.value = '';
        }
        if (sectionSelect) {
            sectionSelect.value = '';
        }
        if (operatorSelect) {
            operatorSelect.value = 'committee';
        }
        if (statusSelect) {
            statusSelect.value = 'planned';
        }
        if (witnessStaffSelect) {
            witnessStaffSelect.value = '';
        }
        if (witnessRequiredCheck) {
            witnessRequiredCheck.checked = false;
        }
        if (notesTextarea) {
            notesTextarea.value = '';
        }
        if (itemsTbody) {
            itemsTbody.innerHTML = '';
        }
        rowIndexCounter = 0;
        syncEmptyState();
    };

    const populateForEdit = (op) => {
        form.action = op.update_url || storeUrl;
        if (methodInput) {
            methodInput.value = 'PUT';
        }
        if (titleEl) {
            titleEl.textContent = `搬入出作業（便）の編集: ${op.title || ''}`;
        }
        if (submitBtn) {
            submitBtn.textContent = '変更を保存する';
        }

        if (dayPhaseSelect) {
            dayPhaseSelect.value = op.day_phase || 'pre_day';
        }
        if (targetDateInput) {
            targetDateInput.value = op.target_date || '';
        }
        if (startTimeInput) {
            startTimeInput.value = op.start_time || '';
        }
        if (endTimeInput) {
            endTimeInput.value = op.end_time || '';
        }
        if (opTitleInput) {
            opTitleInput.value = op.title || '';
        }
        if (opTypeSelect) {
            opTypeSelect.value = op.operation_type || 'move';
        }
        if (fromSelect) {
            fromSelect.value = op.from_location_id ? String(op.from_location_id) : '';
        }
        if (fromText) {
            fromText.value = op.from_location || '';
        }
        if (toSelect) {
            toSelect.value = op.to_location_id ? String(op.to_location_id) : '';
        }
        if (toText) {
            toText.value = op.to_location || '';
        }
        if (sectionSelect) {
            sectionSelect.value = op.section_id ? String(op.section_id) : '';
        }
        if (operatorSelect) {
            operatorSelect.value = op.operator_type || 'committee';
        }
        if (statusSelect) {
            statusSelect.value = op.status || 'planned';
        }
        if (witnessStaffSelect) {
            witnessStaffSelect.value = op.witness_staff_id ? String(op.witness_staff_id) : '';
        }
        if (witnessRequiredCheck) {
            witnessRequiredCheck.checked = Boolean(op.witness_required);
        }
        if (notesTextarea) {
            notesTextarea.value = op.notes || '';
        }

        if (itemsTbody) {
            itemsTbody.innerHTML = '';
        }
        rowIndexCounter = 0;
        (op.items || []).forEach((item) => addItemRow(item));
        syncEmptyState();
    };

    // フェーズ変更時に日付を自動補完（新規作成時のみ）
    dayPhaseSelect?.addEventListener('change', () => {
        if (methodInput?.value !== 'POST' || !targetDateInput) {
            return;
        }
        const phase = dayPhaseSelect.value;
        const map = {
            other: editionDates.other,
            pre_day: editionDates.pre_day,
            day1_morning: editionDates.day1,
            day1_evening: editionDates.day1,
            day2_morning: editionDates.day2,
            day2_evening: editionDates.day2,
            post_day: editionDates.post_day,
        };
        if (map[phase]) {
            targetDateInput.value = map[phase];
        }
    });

    // 拠点セレクト変更時に表示テキストが空または連動していた場合に自動セット
    fromSelect?.addEventListener('change', () => {
        const selectedOption = fromSelect.selectedOptions[0];
        if (selectedOption && selectedOption.dataset.name && fromText) {
            fromText.value = selectedOption.dataset.name;
        }
    });
    toSelect?.addEventListener('change', () => {
        const selectedOption = toSelect.selectedOptions[0];
        if (selectedOption && selectedOption.dataset.name && toText) {
            toText.value = selectedOption.dataset.name;
        }
    });

    document.addEventListener('click', (event) => {
        if (event.target.closest('[data-action="close-modal"]')) {
            closeAllModals();
            return;
        }

        if (event.target.closest('[data-action="open-operation-create"]')) {
            closeAllModals();
            resetForCreate();
            formModal.classList.remove('hidden');
            return;
        }

        const editBtn = event.target.closest('[data-action="open-operation-edit"]');
        if (editBtn) {
            const card = editBtn.closest('[data-operation-card]');
            const op = safeJsonParse(card?.dataset.operation, null);
            if (op) {
                closeAllModals();
                populateForEdit(op);
                formModal.classList.remove('hidden');
            }
            return;
        }

        if (event.target.closest('[data-action="open-clone-modal"]')) {
            closeAllModals();
            cloneModal?.classList.remove('hidden');
            return;
        }

        if (event.target.closest('[data-action="add-picked-equipment"]')) {
            if (equipmentPicker && equipmentPicker.value) {
                addEquipmentById(equipmentPicker.value);
                equipmentPicker.value = '';
            }
            return;
        }

        if (event.target.closest('[data-action="add-freetext-item"]')) {
            addItemRow({ item_name: '', quantity: '', unit: '式', quantity_note: '', is_checked: false });
            return;
        }

        const quickBtn = event.target.closest('[data-quick-add]');
        if (quickBtn) {
            const groupKey = quickBtn.dataset.quickAdd;
            const ids = quickGroups[groupKey] || [];
            ids.forEach((id) => addEquipmentById(id));
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeAllModals();
        }
    });
}

function createHiddenInput(name, value) {
    const input = document.createElement('input');
    input.type = 'hidden';
    input.name = name;
    input.value = String(value);
    return input;
}

function safeJsonParse(str, fallback) {
    if (!str) {
        return fallback;
    }
    try {
        return JSON.parse(str);
    } catch {
        return fallback;
    }
}
