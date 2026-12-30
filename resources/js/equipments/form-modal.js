import { parseJsonDataset } from '../utils/dom.js';
import { closeModal, openModal } from '../utils/modal.js';

/**
 * 機材・備品管理 新規登録・編集兼用モーダル (#modal-equipment-form)
 */
export function initEquipmentFormModal() {
    const modal = document.getElementById('modal-equipment-form');
    const form = document.getElementById('form-equipment-mutation');
    if (!modal || !form) return;

    const modalTitleEl = document.getElementById('equipment-form-modal-title');
    const methodInput = document.getElementById('equipment-form-method');
    const actionMirrorInput = document.getElementById('equipment-form-action-mirror');
    const methodMirrorInput = document.getElementById('equipment-form-method-mirror');
    const submitBtn = document.getElementById('equipment-form-submit-btn');

    const nameInput = document.getElementById('equipment_name');
    const codeInput = document.getElementById('equipment_code');
    const specInput = document.getElementById('equipment_specification');
    const typeSelect = document.getElementById('equipment_type');
    const unitInput = document.getElementById('equipment_unit');
    const storageSelect = document.getElementById('storage_location_id');
    const storageField = document.getElementById('storage-location-field');
    const storageRequiredMark = document.getElementById('storage-required-mark');
    const ownerContainer = document.getElementById('owner-container');
    const ownerSelect = document.getElementById('owner_staff_id');
    const rentalNotice = document.getElementById('rental-notice');
    const rentalPriceFields = document.getElementById('rental-price-fields');
    const rentalUnitPriceInput = document.getElementById('equipment_rental_unit_price');
    const rentalRevisedAtInput = document.getElementById('equipment_rental_price_revised_at');
    const rentalRevisionNoteInput = document.getElementById('equipment_rental_price_revision_note');
    const descriptionTextarea = document.getElementById('equipment_description');

    const toggleEquipmentType = (type) => {
        const isRental = type === 'rental';
        const isCommittee = type === 'committee';
        const isPersonal = type === 'personal';

        if (storageField) {
            storageField.classList.toggle('hidden', isRental);
        }
        if (rentalNotice) {
            rentalNotice.classList.toggle('hidden', !isRental);
        }
        if (storageRequiredMark) {
            storageRequiredMark.classList.toggle('hidden', !isCommittee);
        }
        if (storageSelect) {
            storageSelect.disabled = isRental;
            storageSelect.required = isCommittee;
        }
        if (ownerContainer) {
            ownerContainer.classList.toggle('hidden', !isPersonal);
        }
        if (ownerSelect) {
            ownerSelect.disabled = !isPersonal;
            ownerSelect.required = isPersonal;
        }
        if (rentalPriceFields) {
            rentalPriceFields.classList.toggle('hidden', !isRental);
        }
        if (rentalUnitPriceInput) {
            rentalUnitPriceInput.disabled = !isRental;
        }
        if (rentalRevisedAtInput) {
            rentalRevisedAtInput.disabled = !isRental;
        }
        if (rentalRevisionNoteInput) {
            rentalRevisionNoteInput.disabled = !isRental;
        }
    };

    const removeTempOptions = (selectEl) => {
        if (!selectEl) return;
        selectEl.querySelectorAll('option[data-temp-option="1"]').forEach((opt) => opt.remove());
    };

    const setTitleText = (text) => {
        if (!modalTitleEl) return;
        const spans = modalTitleEl.querySelectorAll('span');
        if (spans.length >= 2) {
            spans[1].textContent = text;
        } else {
            modalTitleEl.textContent = text;
        }
    };

    const close = () => closeModal(modal);

    if (typeSelect) {
        typeSelect.addEventListener('change', (e) => {
            toggleEquipmentType(e.target.value);
        });
    }

    const createBtn = document.getElementById('btn-open-create-equipment');
    if (createBtn) {
        createBtn.addEventListener('click', () => {
            removeTempOptions(storageSelect);
            removeTempOptions(ownerSelect);

            const storeUrl = createBtn.dataset.storeUrl || form.action;
            form.action = storeUrl;
            if (methodInput) methodInput.value = 'POST';
            if (actionMirrorInput) actionMirrorInput.value = storeUrl;
            if (methodMirrorInput) methodMirrorInput.value = 'POST';

            setTitleText('新規備品の登録');
            if (submitBtn) submitBtn.textContent = '備品を登録する';

            if (nameInput) nameInput.value = '';
            if (codeInput) codeInput.value = '';
            if (specInput) specInput.value = '';
            if (typeSelect) typeSelect.value = 'committee';
            if (unitInput) unitInput.value = '個';
            if (storageSelect) storageSelect.value = '';
            if (ownerSelect) ownerSelect.value = '';
            if (rentalUnitPriceInput) rentalUnitPriceInput.value = '';
            if (rentalRevisedAtInput) rentalRevisedAtInput.value = new Date().toISOString().slice(0, 10);
            if (rentalRevisionNoteInput) rentalRevisionNoteInput.value = '';
            if (descriptionTextarea) descriptionTextarea.value = '';

            toggleEquipmentType('committee');
            openModal(modal);
        });
    }

    document.querySelectorAll('.btn-edit-equipment').forEach((btn) => {
        btn.addEventListener('click', () => {
            const payload = parseJsonDataset(btn, 'equipment');
            if (!payload) return;

            removeTempOptions(storageSelect);
            removeTempOptions(ownerSelect);

            const updateUrl = payload.update_url || '';
            form.action = updateUrl;
            if (methodInput) methodInput.value = 'PUT';
            if (actionMirrorInput) actionMirrorInput.value = updateUrl;
            if (methodMirrorInput) methodMirrorInput.value = 'PUT';

            setTitleText('備品の編集');
            if (submitBtn) submitBtn.textContent = '変更内容を保存する';

            const equipmentType = payload.type || 'committee';
            if (nameInput) nameInput.value = payload.name || '';
            if (codeInput) codeInput.value = payload.code || '';
            if (specInput) specInput.value = payload.specification || '';
            if (typeSelect) typeSelect.value = equipmentType;
            if (unitInput) unitInput.value = payload.unit || '個';
            if (rentalUnitPriceInput) {
                rentalUnitPriceInput.value =
                    payload.rental_unit_price !== null && payload.rental_unit_price !== undefined
                        ? String(payload.rental_unit_price)
                        : '';
            }
            if (rentalRevisedAtInput) {
                rentalRevisedAtInput.value = payload.rental_price_revised_at || new Date().toISOString().slice(0, 10);
            }
            if (rentalRevisionNoteInput) {
                rentalRevisionNoteInput.value = payload.rental_price_revision_note || '';
            }
            if (descriptionTextarea) descriptionTextarea.value = payload.description || '';

            if (storageSelect) {
                const locId =
                    payload.storage_location_id !== null && payload.storage_location_id !== undefined
                        ? String(payload.storage_location_id)
                        : '';

                if (locId !== '') {
                    const hasOption = Array.from(storageSelect.options).some((opt) => opt.value === locId);
                    if (!hasOption) {
                        const tempOption = document.createElement('option');
                        tempOption.value = locId;
                        tempOption.textContent = `${payload.storage_location_name || '選択中の拠点'}（無効）`;
                        tempOption.dataset.tempOption = '1';
                        storageSelect.appendChild(tempOption);
                    }
                }

                storageSelect.value = locId;
            }

            if (ownerSelect) {
                const ownerId =
                    payload.owner_staff_id !== null && payload.owner_staff_id !== undefined
                        ? String(payload.owner_staff_id)
                        : '';

                if (ownerId !== '') {
                    const hasOption = Array.from(ownerSelect.options).some((opt) => opt.value === ownerId);
                    if (!hasOption) {
                        const tempOption = document.createElement('option');
                        tempOption.value = ownerId;
                        tempOption.textContent = `${payload.owner_staff_name || '選択中のスタッフ'}（停止中）`;
                        tempOption.dataset.tempOption = '1';
                        ownerSelect.appendChild(tempOption);
                    }
                }

                ownerSelect.value = ownerId;
            }

            toggleEquipmentType(equipmentType);
            openModal(modal);
        });
    });

    modal.querySelectorAll('.btn-close-modal, .modal-backdrop').forEach((el) => {
        el.addEventListener('click', close);
    });

    if (typeSelect) {
        toggleEquipmentType(typeSelect.value);
    }

    if (modal.dataset.reopenOnError === '1') {
        const oldMethod = (modal.dataset.oldMethod || 'POST').toUpperCase();
        const oldAction = modal.dataset.oldAction || form.action;
        form.action = oldAction;
        if (methodInput) methodInput.value = oldMethod;
        if (actionMirrorInput) actionMirrorInput.value = oldAction;
        if (methodMirrorInput) methodMirrorInput.value = oldMethod;

        if (oldMethod === 'PUT') {
            setTitleText('備品の編集');
            if (submitBtn) submitBtn.textContent = '変更内容を保存する';
        } else {
            setTitleText('新規備品の登録');
            if (submitBtn) submitBtn.textContent = '備品を登録する';
        }

        openModal(modal);
    }
}
