/**
 * ブース・設備マスター台帳管理 JavaScript (CSP完全準拠・安全なDOM構築)
 */

document.addEventListener('DOMContentLoaded', () => {
    initFilters();
    initDetailModal();
    initMasterFormModal();
    initCopyModal();
});

/**
 * 1. クイックフィルタボタン・セレクト自動サブミット
 */
function initFilters() {
    const groupBtns = document.getElementById('group-filter-buttons');
    const hiddenGroup = document.getElementById('hiddenFilterGroup');
    const participationBtns = document.getElementById('participation-day-filter-buttons');
    const hiddenParticipation = document.getElementById('hiddenParticipationDays');
    const placementBtns = document.getElementById('placement-status-filter-buttons');
    const hiddenPlacement = document.getElementById('hiddenPlacementStatus');
    const filterForm = document.getElementById('filterForm');

    if (!filterForm) return;

    if (groupBtns && hiddenGroup) {
        groupBtns.querySelectorAll('.group-filter-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                const val = btn.dataset.groupFilter || '';
                hiddenGroup.value = val === 'all' ? '' : val;
                filterForm.submit();
            });
        });
    }

    if (participationBtns && hiddenParticipation) {
        participationBtns.querySelectorAll('.participation-filter-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                const val = btn.dataset.participationFilter || '';
                hiddenParticipation.value = val === 'all' ? '' : val;
                filterForm.submit();
            });
        });
    }

    if (placementBtns && hiddenPlacement) {
        placementBtns.querySelectorAll('.placement-filter-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                const val = btn.dataset.placementFilter || '';
                hiddenPlacement.value = val === 'all' ? '' : val;
                filterForm.submit();
            });
        });
    }

    filterForm.querySelectorAll('select[name="festival_edition_id"], select[name="area_id"], select[name="category"]').forEach((selectEl) => {
        selectEl.addEventListener('change', () => {
            filterForm.submit();
        });
    });
}

/**
 * 2. 閲覧専用詳細モーダル (#modal-master-detail)
 */
function initDetailModal() {
    const modal = document.getElementById('modal-master-detail');
    if (!modal) return;

    const iconEl = document.getElementById('detail-master-icon');
    const codeEl = document.getElementById('detail-master-code');
    const areaEl = document.getElementById('detail-master-area');
    const nameEl = document.getElementById('detail-master-name');
    const categoryEl = document.getElementById('detail-master-category');
    const participationDayEl = document.getElementById('detail-master-participation-day');
    const boothTypeEl = document.getElementById('detail-master-booth-type');
    const vendorEl = document.getElementById('detail-master-vendor');
    const locationEl = document.getElementById('detail-master-location');
    const gozaBox = document.getElementById('detail-master-goza-box');
    const gozaCodeEl = document.getElementById('detail-master-goza-code');
    const boothUnitsEl = document.getElementById('detail-master-booth-units');
    const fireEl = document.getElementById('detail-master-fire');
    const ownStorefrontEl = document.getElementById('detail-master-own-storefront');
    const handwashEl = document.getElementById('detail-master-handwash');
    const equipmentsList = document.getElementById('detail-master-equipments-list');
    const notesEl = document.getElementById('detail-master-notes');
    const closeTopBtn = document.getElementById('detailModalCloseBtn');
    const closeFooterBtn = document.getElementById('detailModalFooterCloseBtn');

    const closeModal = () => modal.classList.add('hidden');

    closeTopBtn?.addEventListener('click', closeModal);
    closeFooterBtn?.addEventListener('click', closeModal);
    modal.addEventListener('click', (e) => {
        if (e.target === modal) closeModal();
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !modal.classList.contains('hidden')) closeModal();
    });

    document.querySelectorAll('.btn-view-master').forEach((btn) => {
        btn.addEventListener('click', () => {
            let payload = {};
            try {
                payload = JSON.parse(btn.dataset.master || '{}');
            } catch {
                payload = {};
            }

            if (iconEl) iconEl.textContent = payload.category_icon || '🗂️';
            if (codeEl) codeEl.textContent = payload.code || '—';
            if (areaEl) areaEl.textContent = payload.area_name || '未設定';
            if (nameEl) nameEl.textContent = payload.display_name || '—';
            if (categoryEl) categoryEl.textContent = `${payload.category_icon || ''} ${payload.category_label || '—'}`.trim();
            if (participationDayEl) participationDayEl.textContent = `${payload.participation_day_icon || ''} ${payload.participation_day_label || '両日'}`.trim();
            if (boothTypeEl) boothTypeEl.textContent = payload.booth_type_label || '—';
            if (vendorEl) vendorEl.textContent = payload.vendor_name || '—';
            if (locationEl) locationEl.textContent = payload.location_description || '—';
            if (notesEl) notesEl.textContent = payload.notes || '—';

            if (gozaBox) {
                const hasGoza = Boolean(payload.goza_application_id);
                gozaBox.classList.toggle('hidden', !hasGoza);
                if (hasGoza) {
                    if (gozaCodeEl) gozaCodeEl.textContent = payload.goza_application_code || '';
                    if (boothUnitsEl) boothUnitsEl.textContent = `${Number(payload.booth_units || 1).toFixed(1)}コマ`;
                    if (fireEl) fireEl.textContent = payload.fire_usage_label || '—';
                    ownStorefrontEl?.classList.toggle('hidden', !payload.is_own_storefront);
                    handwashEl?.classList.toggle('hidden', !payload.has_in_store_handwash);
                }
            }

            if (equipmentsList) {
                equipmentsList.replaceChildren();
                const items = Array.isArray(payload.resolved_equipments) ? payload.resolved_equipments : [];
                if (items.length === 0) {
                    const emptySpan = document.createElement('span');
                    emptySpan.className = 'text-slate-400';
                    emptySpan.textContent = '登録なし';
                    equipmentsList.appendChild(emptySpan);
                } else {
                    items.forEach((eq) => {
                        const pill = document.createElement('span');
                        pill.className = eq.is_goza_rental
                            ? 'px-2 py-0.5 rounded bg-orange-50 text-orange-800 border border-orange-200 font-bold'
                            : 'px-2 py-0.5 rounded bg-white text-sky-900 border border-sky-200 font-bold';
                        pill.textContent = `${eq.is_goza_rental ? '🎪' : '📦'} ${eq.name || '資機材'} × ${eq.quantity || 1}${eq.unit || '個'}`;
                        equipmentsList.appendChild(pill);
                    });
                }
            }

            modal.classList.remove('hidden');
        });
    });
}

/**
 * 3. 新規登録・編集兼用 フォームモーダル (#modal-master-form)
 */
function initMasterFormModal() {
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
    const inputCode = document.getElementById('inputMasterCode');
    const btnAutoSuggestCode = document.getElementById('btnAutoSuggestCode');
    const selectArea = document.getElementById('selectMasterArea');
    const inputName = document.getElementById('inputMasterName');
    const rowVendor = document.getElementById('rowVendorSelect');
    const selectVendor = document.getElementById('selectVendor');

    const gozaWrapper = document.getElementById('gozaBoothFieldsWrapper');
    const selectGozaApp = document.getElementById('selectGozaApplication');
    const inputBoothUnits = document.getElementById('inputBoothUnits');
    const gozaPreview = document.getElementById('gozaDelegatedPreview');
    const previewFireBadge = document.getElementById('previewFireBadge');
    const previewOwnBadge = document.getElementById('previewOwnStorefrontBadge');
    const previewHandwashBadge = document.getElementById('previewHandwashBadge');

    const equipmentsGozaNotice = document.getElementById('masterEquipmentsGozaNotice');
    const equipmentsEditor = document.getElementById('masterEquipmentsEditor');
    const equipmentsRows = document.getElementById('masterEquipmentsRows');
    const equipmentsEmptyHint = document.getElementById('masterEquipmentsEmptyHint');
    const btnAddEquipmentRow = document.getElementById('btnAddMasterEquipmentRow');

    const inputLocation = document.getElementById('inputLocation');
    const textareaNotes = document.getElementById('textareaNotes');

    let nextCodes = { by_area: {}, by_category: {}, default_booth: 'A01' };
    try {
        if (form.dataset.nextCodes) nextCodes = JSON.parse(form.dataset.nextCodes);
    } catch {
        // ignore parse errors
    }

    let masterEquipments = [];
    try {
        if (form.dataset.masterEquipments) masterEquipments = JSON.parse(form.dataset.masterEquipments);
    } catch {
        masterEquipments = [];
    }

    let isCreateMode = false;
    let isCodeAutoFilled = false;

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

    const updateGozaDelegatedPreview = () => {
        if (!gozaPreview || !selectGozaApp) return;
        const opt = selectGozaApp.options[selectGozaApp.selectedIndex];
        if (!opt || !opt.value) {
            gozaPreview.classList.add('hidden');
            return;
        }
        const d = opt.dataset;
        if (previewFireBadge) previewFireBadge.textContent = d.fireLabel || '火気なし';
        previewOwnBadge?.classList.toggle('hidden', d.isOwnStorefront !== '1');
        previewHandwashBadge?.classList.toggle('hidden', d.hasInStoreHandwash !== '1');
        gozaPreview.classList.remove('hidden');
    };

    const syncGozaEquipmentLock = () => {
        const isBooth = getSelectedGroup() === 'booth';
        const isGozaLinked = isBooth && Boolean(selectGozaApp?.value);
        equipmentsGozaNotice?.classList.toggle('hidden', !isGozaLinked);
        equipmentsEditor?.classList.toggle('hidden', isGozaLinked);
        btnAddEquipmentRow?.classList.toggle('hidden', isGozaLinked);
        if (equipmentsRows) {
            equipmentsRows.querySelectorAll('select, input').forEach((el) => {
                el.disabled = isGozaLinked;
            });
        }
    };

    const syncCategoryGroupUI = () => {
        const isBooth = getSelectedGroup() === 'booth';
        rowVendor?.classList.toggle('hidden', !isBooth);
        gozaWrapper?.classList.toggle('hidden', !isBooth);

        syncGozaEquipmentLock();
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
        selectEl.className = 'master-equip-select flex-1 min-w-[180px] bg-slate-50 border border-slate-300 rounded-md py-1 px-2 text-xs text-slate-800 focus:bg-white focus:ring-1 focus:ring-indigo-500';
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
        qtyEl.className = 'master-equip-qty w-16 bg-slate-50 border border-slate-300 rounded-md py-1 px-2 text-xs font-mono font-bold text-right text-slate-800';
        qtyEl.placeholder = '数量';

        const noteEl = document.createElement('input');
        noteEl.type = 'text';
        noteEl.maxLength = '255';
        noteEl.value = preset?.notes ? String(preset.notes) : '';
        noteEl.className = 'master-equip-note w-32 sm:w-36 bg-slate-50 border border-slate-300 rounded-md py-1 px-2 text-xs text-slate-700';
        noteEl.placeholder = '用途メモ';

        const removeBtn = document.createElement('button');
        removeBtn.type = 'button';
        removeBtn.className = 'px-2 py-1 bg-red-50 hover:bg-red-100 text-red-600 border border-red-200 rounded-md text-[11px] font-bold transition cursor-pointer shrink-0';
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

    const resolveSuggestedCode = () => {
        const group = getSelectedGroup();
        if (group === 'facility') {
            const cat = selectCategory?.value || '';
            return nextCodes.by_category?.[cat] || 'EQ-01';
        }
        const areaId = selectArea?.value || '';
        return (areaId && nextCodes.by_area?.[String(areaId)]) || nextCodes.default_booth || 'A01';
    };

    const applyAutoSuggestedCode = (force = false) => {
        if (!inputCode) return;
        if (force || (isCreateMode && (inputCode.value.trim() === '' || isCodeAutoFilled))) {
            inputCode.value = resolveSuggestedCode();
            isCodeAutoFilled = true;
        }
    };

    const closeModal = () => modal.classList.add('hidden');

    closeBtn?.addEventListener('click', closeModal);
    cancelBtn?.addEventListener('click', closeModal);
    modal.addEventListener('click', (e) => {
        if (e.target === modal) closeModal();
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !modal.classList.contains('hidden')) closeModal();
    });

    btnAddEquipmentRow?.addEventListener('click', () => appendEquipmentRow());
    btnAutoSuggestCode?.addEventListener('click', () => {
        applyAutoSuggestedCode(true);
        inputCode?.focus();
    });
    inputCode?.addEventListener('input', () => {
        isCodeAutoFilled = false;
    });
    selectCategory?.addEventListener('change', () => {
        syncCategoryGroupUI();
        applyAutoSuggestedCode(false);
    });
    selectArea?.addEventListener('change', () => applyAutoSuggestedCode(false));
    selectGozaApp?.addEventListener('change', () => {
        updateGozaDelegatedPreview();
        syncGozaEquipmentLock();
        const opt = selectGozaApp.options[selectGozaApp.selectedIndex];
        if (!opt || !opt.value) return;
        const d = opt.dataset;
        if (selectVendor && d.vendorId) selectVendor.value = d.vendorId;
        if (inputBoothUnits && d.boothUnits) inputBoothUnits.value = d.boothUnits;
    });

    document.getElementById('btnOpenCreateMasterModal')?.addEventListener('click', () => {
        isCreateMode = true;
        isCodeAutoFilled = false;
        form.action = form.dataset.storeUrl;
        if (formMethod) formMethod.value = 'POST';

        updateModalTitle('新規ブース・設備マスター登録');
        if (submitBtn) submitBtn.textContent = '➕ 登録する';

        if (selectCategory) selectCategory.selectedIndex = 0;
        if (selectParticipationDays) selectParticipationDays.value = 'both';
        if (selectBoothType) selectBoothType.value = 'tent';
        syncAreaOptions('');
        if (selectArea) selectArea.value = '';
        if (inputCode) inputCode.value = '';
        if (inputName) inputName.value = '';
        if (selectVendor) selectVendor.value = '';
        if (selectGozaApp) selectGozaApp.value = '';
        if (inputBoothUnits) inputBoothUnits.value = '1.0';
        if (inputLocation) inputLocation.value = '';
        if (textareaNotes) textareaNotes.value = '';
        renderEquipmentRows([]);

        syncCategoryGroupUI();
        updateGozaDelegatedPreview();
        applyAutoSuggestedCode(true);

        modal.classList.remove('hidden');
        setTimeout(() => inputCode?.focus(), 50);
    });

    document.querySelectorAll('[data-action="open-edit-master-modal"]').forEach((btn) => {
        btn.addEventListener('click', () => {
            isCreateMode = false;
            isCodeAutoFilled = false;

            let payload = {};
            try {
                payload = JSON.parse(btn.dataset.master || '{}');
            } catch {
                payload = {};
            }

            form.action = payload.update_url || `${form.dataset.baseUpdateUrl}/${payload.id}`;
            if (formMethod) formMethod.value = 'PUT';

            updateModalTitle(`マスター編集 (${payload.code || ''})`);
            if (submitBtn) submitBtn.textContent = '💾 変更を保存する';

            if (selectCategory && payload.category) selectCategory.value = payload.category;
            if (selectParticipationDays) selectParticipationDays.value = payload.participation_days || 'both';
            if (selectBoothType) selectBoothType.value = payload.booth_type || '';
            syncAreaOptions(payload.area_id || '');
            if (selectArea) selectArea.value = payload.area_id || '';
            if (inputCode) inputCode.value = payload.code || '';
            if (inputName) inputName.value = payload.name || '';
            if (selectVendor) selectVendor.value = payload.vendor_id || '';
            if (selectGozaApp) selectGozaApp.value = payload.goza_application_id || '';
            if (inputBoothUnits) inputBoothUnits.value = payload.booth_units || '1.0';
            if (inputLocation) inputLocation.value = payload.location_description || '';
            if (textareaNotes) textareaNotes.value = payload.notes || '';

            renderEquipmentRows(Array.isArray(payload.equipments) ? payload.equipments : []);
            syncCategoryGroupUI();
            updateGozaDelegatedPreview();

            modal.classList.remove('hidden');
            setTimeout(() => inputCode?.focus(), 50);
        });
    });

    form.addEventListener('submit', () => {
        if (getSelectedGroup() !== 'booth') {
            if (selectVendor) selectVendor.value = '';
            if (selectGozaApp) selectGozaApp.value = '';
            if (inputBoothUnits) inputBoothUnits.value = '';
        }
        reindexEquipmentRows();
        syncGozaEquipmentLock();
    });
}

/**
 * 4. 別日程コピー モーダル制御
 */
function initCopyModal() {
    const modal = document.getElementById('copyMastersModal');
    const openBtn = document.getElementById('btnOpenCopyMastersModal');
    if (!modal || !openBtn) return;

    const closeBtn = document.getElementById('copyModalCloseBtn');
    const cancelBtn = document.getElementById('copyModalCancelBtn');
    const closeModal = () => modal.classList.add('hidden');

    openBtn.addEventListener('click', () => modal.classList.remove('hidden'));
    closeBtn?.addEventListener('click', closeModal);
    cancelBtn?.addEventListener('click', closeModal);
    modal.addEventListener('click', (event) => {
        if (event.target === modal) closeModal();
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !modal.classList.contains('hidden')) closeModal();
    });
}
