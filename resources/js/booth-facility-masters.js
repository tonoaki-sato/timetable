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
 * 1. グループ別区分トグル・クイックフィルタボタン・セレクト自動サブミット
 */
function initFilters() {
    const categoryBar = document.getElementById('category-filter-bar');
    const hiddenCategories = document.getElementById('hiddenFilterCategories');
    const participationBtns = document.getElementById('participation-day-filter-buttons');
    const hiddenParticipation = document.getElementById('hiddenParticipationDays');
    const filterForm = document.getElementById('filterForm');

    if (!filterForm) return;

    const categoryBtns = categoryBar
        ? Array.from(categoryBar.querySelectorAll('.category-toggle-btn'))
        : [];
    const allCategoryKeys = categoryBtns
        .map((btn) => btn.dataset.category)
        .filter((key) => typeof key === 'string' && key !== '');

    const getCurrentSelectedSet = () => new Set(
        categoryBtns
            .filter((btn) => btn.getAttribute('aria-pressed') === 'true')
            .map((btn) => btn.dataset.category)
            .filter((key) => typeof key === 'string' && key !== '')
    );

    const submitCategories = (selectedSet) => {
        if (!hiddenCategories) return;

        if (selectedSet.size === allCategoryKeys.length) {
            hiddenCategories.value = '';
        } else if (selectedSet.size === 0) {
            hiddenCategories.value = 'none';
        } else {
            hiddenCategories.value = allCategoryKeys
                .filter((key) => selectedSet.has(key))
                .join(',');
        }
        filterForm.submit();
    };

    if (categoryBar && hiddenCategories && categoryBtns.length > 0) {
        categoryBtns.forEach((btn) => {
            btn.addEventListener('click', () => {
                const key = btn.dataset.category;
                if (!key) return;
                const next = getCurrentSelectedSet();
                if (next.has(key)) {
                    next.delete(key);
                } else {
                    next.add(key);
                }
                submitCategories(next);
            });
        });

        categoryBar.querySelector('[data-action="select-all-categories"]')?.addEventListener('click', () => {
            submitCategories(new Set(allCategoryKeys));
        });

        categoryBar.querySelector('[data-action="deselect-all-categories"]')?.addEventListener('click', () => {
            submitCategories(new Set());
        });

        categoryBar.querySelectorAll('[data-action="select-group-categories"]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const group = btn.dataset.group;
                if (!group) return;
                const next = getCurrentSelectedSet();
                categoryBtns
                    .filter((item) => item.dataset.categoryGroup === group && item.dataset.category)
                    .forEach((item) => next.add(item.dataset.category));
                submitCategories(next);
            });
        });

        categoryBar.querySelectorAll('[data-action="deselect-group-categories"]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const group = btn.dataset.group;
                if (!group) return;
                const next = getCurrentSelectedSet();
                categoryBtns
                    .filter((item) => item.dataset.categoryGroup === group && item.dataset.category)
                    .forEach((item) => next.delete(item.dataset.category));
                submitCategories(next);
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

    filterForm.querySelectorAll('select[name="area_id"]').forEach((selectEl) => {
        selectEl.addEventListener('change', () => {
            filterForm.submit();
        });
    });

    const searchInput = document.getElementById('filterSearch');
    if (searchInput) {
        let debounceTimer = null;
        let isComposing = false;
        let lastSubmittedValue = searchInput.value;

        const submitIfChanged = () => {
            if (searchInput.value === lastSubmittedValue) {
                return;
            }
            lastSubmittedValue = searchInput.value;
            filterForm.submit();
        };

        searchInput.addEventListener('compositionstart', () => {
            isComposing = true;
        });

        searchInput.addEventListener('compositionend', () => {
            isComposing = false;
            window.clearTimeout(debounceTimer);
            debounceTimer = window.setTimeout(submitIfChanged, 350);
        });

        searchInput.addEventListener('input', () => {
            if (isComposing) {
                return;
            }
            window.clearTimeout(debounceTimer);
            debounceTimer = window.setTimeout(submitIfChanged, 350);
        });

        searchInput.addEventListener('search', () => {
            window.clearTimeout(debounceTimer);
            submitIfChanged();
        });
    }
}

/**
 * 2. 閲覧専用詳細モーダル (#modal-master-detail)
 */
function initDetailModal() {
    const modal = document.getElementById('modal-master-detail');
    if (!modal) return;

    const iconEl = document.getElementById('detail-master-icon');
    const areaEl = document.getElementById('detail-master-area');
    const nameEl = document.getElementById('detail-master-name');
    const categoryEl = document.getElementById('detail-master-category');
    const participationDayEl = document.getElementById('detail-master-participation-day');
    const boothTypeEl = document.getElementById('detail-master-booth-type');
    const vendorEl = document.getElementById('detail-master-vendor');
    const locationEl = document.getElementById('detail-master-location');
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
            if (areaEl) areaEl.textContent = payload.area_name || '未設定';
            if (nameEl) nameEl.textContent = payload.display_name || '—';
            if (categoryEl) categoryEl.textContent = `${payload.category_icon || ''} ${payload.category_label || '—'}`.trim();
            if (participationDayEl) participationDayEl.textContent = `${payload.participation_day_icon || ''} ${payload.participation_day_label || '両日'}`.trim();
            if (boothTypeEl) {
                boothTypeEl.textContent = payload.booth_type_icon
                    ? `${payload.booth_type_icon} ${payload.booth_type_label || ''}`.trim()
                    : (payload.booth_type_label || '—');
            }
            if (vendorEl) vendorEl.textContent = payload.vendor_name || '—';
            if (locationEl) locationEl.textContent = payload.location_description || '—';
            if (notesEl) notesEl.textContent = payload.notes || '—';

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
                        pill.className = 'px-2 py-0.5 rounded bg-white text-sky-900 border border-sky-200 font-bold';
                        pill.textContent = `📦 ${eq.name || '資機材'} × ${eq.quantity || 1}${eq.unit || '個'}`;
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
    const selectArea = document.getElementById('selectMasterArea');
    const inputName = document.getElementById('inputMasterName');
    const rowVendor = document.getElementById('rowVendorSelect');
    const selectVendor = document.getElementById('selectVendor');

    const equipmentsRows = document.getElementById('masterEquipmentsRows');
    const equipmentsEmptyHint = document.getElementById('masterEquipmentsEmptyHint');
    const btnAddEquipmentRow = document.getElementById('btnAddMasterEquipmentRow');

    const inputLocation = document.getElementById('inputLocation');
    const textareaNotes = document.getElementById('textareaNotes');

    let masterEquipments = [];
    try {
        if (form.dataset.masterEquipments) masterEquipments = JSON.parse(form.dataset.masterEquipments);
    } catch {
        masterEquipments = [];
    }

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

        modal.classList.remove('hidden');
        setTimeout(() => inputName?.focus(), 50);
    });

    document.querySelectorAll('[data-action="open-edit-master-modal"]').forEach((btn) => {
        btn.addEventListener('click', () => {
            let payload = {};
            try {
                payload = JSON.parse(btn.dataset.master || '{}');
            } catch {
                payload = {};
            }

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

            modal.classList.remove('hidden');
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
