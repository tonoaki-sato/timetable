/**
 * コマ割り・現場配置管理 JavaScript (CSP完全準拠・Vanilla JS)
 */

document.addEventListener('DOMContentLoaded', () => {
    initTypeFilter();
    initBoothDetailModal();
    initItemFormModal();
    initCopyLayoutModal();
});

/**
 * 表示種別クイックチップ (すべて / 出店ブース / 現場設備) および エリア・区分絞り込み自動サブミット
 */
function initTypeFilter() {
    const filterGroup = document.getElementById('item-type-filter-group');
    const hiddenItemType = document.getElementById('hiddenItemType');
    const placementFilterGroup = document.getElementById('placement-status-filter-group');
    const hiddenPlacementStatus = document.getElementById('hiddenPlacementStatus');
    const filterForm = document.getElementById('filterForm');

    if (!filterForm) return;

    if (filterGroup && hiddenItemType) {
        filterGroup.querySelectorAll('.type-filter-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                const typeFilter = btn.dataset.typeFilter || '';
                hiddenItemType.value = typeFilter === 'all' ? '' : typeFilter;
                filterForm.submit();
            });
        });
    }

    if (placementFilterGroup && hiddenPlacementStatus) {
        placementFilterGroup.querySelectorAll('.placement-filter-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                const statusFilter = btn.dataset.placementFilter || '';
                hiddenPlacementStatus.value = statusFilter === 'all' ? '' : statusFilter;
                filterForm.submit();
            });
        });
    }

    // エリア・区分のセレクトボックス変更時に即時絞り込み
    filterForm.querySelectorAll('select[name="area_id"], select[name="category"]').forEach(select => {
        select.addEventListener('change', () => {
            filterForm.submit();
        });
    });
}

/**
 * 閲覧専用詳細モーダルの制御
 */
function initBoothDetailModal() {
    const detailModal = document.getElementById('modal-item-detail');
    if (!detailModal) return;

    const statusIcon = document.getElementById('detail-status-icon');
    const itemName = document.getElementById('detail-name');
    const itemCode = document.getElementById('detail-code');
    const areaName = document.getElementById('detail-area-name');
    const statusLabel = document.getElementById('detail-status-label');
    const typeLabel = document.getElementById('detail-type-label');
    const boothTypeLabel = document.getElementById('detail-booth-type-label');
    const vendorSection = document.getElementById('detail-vendor-section');
    const vendorName = document.getElementById('detail-vendor-name');
    const vendorContactPerson = document.getElementById('detail-vendor-contact-person');
    const vendorContact = document.getElementById('detail-vendor-contact');
    const multipleContainer = document.getElementById('detail-vendor-multiple-booths-container');
    const boothsCount = document.getElementById('detail-vendor-booths-count');
    const boothsList = document.getElementById('detail-vendor-booths-list');
    const location = document.getElementById('detail-location');
    const detailEquipmentsSection = document.getElementById('detail-equipments-section');
    const detailEquipmentsTitle = document.getElementById('detail-equipments-title');
    const detailEquipmentsList = document.getElementById('detail-equipments-list');
    const notes = document.getElementById('detail-notes');

    const closeDetailModal = () => {
        detailModal.classList.add('hidden');
    };

    detailModal.querySelectorAll('.btn-close-detail-modal').forEach(btn => {
        btn.addEventListener('click', closeDetailModal);
    });

    detailModal.addEventListener('click', (e) => {
        if (e.target === detailModal) {
            closeDetailModal();
        }
    });

    document.querySelectorAll('.btn-view-item').forEach(btn => {
        btn.addEventListener('click', () => {
            const data = btn.dataset;
            const currentId = Number(data.id);

            if (statusIcon) statusIcon.textContent = data.statusIcon || '🟢';
            if (itemName) itemName.textContent = data.name || '配置詳細';
            if (itemCode) itemCode.textContent = `識別コード: ${data.code || '—'}`;
            if (areaName) areaName.textContent = data.area || '—';
            if (statusLabel) statusLabel.textContent = `${data.statusIcon || '🟢'} ${data.statusLabel || '確定'}`;
            if (typeLabel) typeLabel.textContent = `${data.typeIcon || ''} ${data.typeLabel || '—'}`;
            if (boothTypeLabel) boothTypeLabel.textContent = data.boothTypeLabel || '—';

            // 出展・出店者情報 (ブース時のみ)
            if (data.type === 'booth' && data.vendorName) {
                if (vendorSection) vendorSection.classList.remove('hidden');
                if (vendorName) vendorName.textContent = data.vendorName;
                if (vendorContactPerson) {
                    vendorContactPerson.textContent = data.vendorContactPerson ? `担当: ${data.vendorContactPerson}` : '';
                }
                if (vendorContact) {
                    vendorContact.textContent = data.vendorContact ? `連絡先: ${data.vendorContact}` : '';
                }

                // 複数ブース展開情報のレンダリング（色分け表示）
                let booths = [];
                try {
                    booths = JSON.parse(data.vendorBooths || '[]');
                } catch (e) {
                    booths = [];
                }

                if (multipleContainer && boothsCount && boothsList) {
                    if (booths.length > 1) {
                        multipleContainer.classList.remove('hidden');
                        boothsCount.textContent = booths.length;
                        boothsList.innerHTML = '';

                        booths.forEach(b => {
                            const isCurrent = Number(b.id) === currentId;
                            const card = document.createElement('div');
                            card.className = isCurrent
                                ? 'p-2 rounded-xl bg-indigo-50/90 border border-indigo-300 ring-1 ring-indigo-200 text-xs shadow-2xs'
                                : 'p-2 rounded-xl bg-white border border-slate-200 text-xs hover:bg-slate-50 transition shadow-2xs';

                            card.innerHTML = `
                                <div class="flex items-center justify-between mb-1">
                                    <div class="flex items-center space-x-1.5 min-w-0">
                                        <span class="font-mono font-bold ${isCurrent ? 'text-indigo-900' : 'text-slate-800'} text-[11px] px-1.5 py-0.2 bg-white rounded border border-slate-200 shrink-0">
                                            ${b.code}
                                        </span>
                                        <span class="font-bold truncate ${isCurrent ? 'text-indigo-950' : 'text-slate-800'}">
                                            ${b.name || '(名称未設定)'}
                                        </span>
                                    </div>
                                    <div class="flex items-center space-x-1 shrink-0">
                                        <span class="px-1.5 py-0.2 rounded text-[9px] border font-bold ${b.status_badge || 'bg-slate-50 text-slate-700 border-slate-300'}">
                                            ${b.status_icon || '🟢'} ${b.status_label || '確定'}
                                        </span>
                                        ${isCurrent 
                                            ? '<span class="px-1.5 py-0.2 rounded text-[9px] bg-indigo-600 text-white font-bold shrink-0">📍 閲覧中</span>' 
                                            : '<span class="px-1.5 py-0.2 rounded text-[9px] bg-slate-100 text-slate-600 shrink-0">他配置</span>'}
                                    </div>
                                </div>
                                <div class="flex flex-wrap items-center gap-1.5 text-[10px] text-slate-500">
                                    <span>📍 ${b.area || '通り'}</span>
                                    <span>•</span>
                                    <span class="px-1 rounded ${b.category_badge || 'bg-slate-100'}">${b.category_label || ''}</span>
                                    <span>•</span>
                                    <span>${b.type_label || '—'}</span>
                                </div>
                                ${b.notes ? `<div class="text-[10px] text-slate-600 mt-1 pl-1 border-l-2 ${isCurrent ? 'border-indigo-400' : 'border-slate-200'} truncate">${b.notes}</div>` : ''}
                            `;
                            boothsList.appendChild(card);
                        });
                    } else {
                        multipleContainer.classList.add('hidden');
                    }
                }
            } else {
                if (vendorSection) vendorSection.classList.add('hidden');
                if (multipleContainer) multipleContainer.classList.add('hidden');
            }

            if (location) location.textContent = data.location || '—';

            if (detailEquipmentsSection && detailEquipmentsList) {
                detailEquipmentsList.replaceChildren();
                const hasGoza = Boolean(data.gozaApplicationId);
                let equipRows = [];
                try {
                    equipRows = JSON.parse(hasGoza ? (data.gozaEquipments || '[]') : (data.equipments || '[]'));
                } catch {
                    equipRows = [];
                }

                if (Array.isArray(equipRows) && equipRows.length > 0) {
                    if (detailEquipmentsTitle) {
                        detailEquipmentsTitle.textContent = hasGoza
                            ? '🎪 使用資機材（ござ市申込貸出備品・自動連動）'
                            : '📦 使用資機材（資機材マスター紐づけ）';
                    }
                    equipRows.forEach((eq) => {
                        const row = document.createElement('div');
                        row.className = 'flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-[11px]';

                        const left = document.createElement('div');
                        left.className = 'min-w-0';
                        const nameEl = document.createElement('span');
                        nameEl.className = 'font-bold text-slate-800';
                        nameEl.textContent = eq.name || '—';
                        left.appendChild(nameEl);

                        if (eq.specification) {
                            const specEl = document.createElement('span');
                            specEl.className = 'ml-1.5 font-mono text-[10px] text-slate-500';
                            specEl.textContent = eq.specification;
                            left.appendChild(specEl);
                        }
                        if (eq.notes) {
                            const noteEl = document.createElement('span');
                            noteEl.className = 'ml-1.5 text-[10px] text-slate-500';
                            noteEl.textContent = `(${eq.notes})`;
                            left.appendChild(noteEl);
                        }

                        const right = document.createElement('span');
                        right.className = 'font-mono font-bold text-indigo-700 shrink-0';
                        right.textContent = `${eq.quantity || 1} ${eq.unit || '個'}`;

                        row.appendChild(left);
                        row.appendChild(right);
                        detailEquipmentsList.appendChild(row);
                    });
                    detailEquipmentsSection.classList.remove('hidden');
                } else {
                    detailEquipmentsSection.classList.add('hidden');
                }
            }

            if (notes) notes.textContent = data.notes || '—';

            detailModal.classList.remove('hidden');
        });
    });

    // ESCキーで閉じる
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !detailModal.classList.contains('hidden')) {
            closeDetailModal();
        }
    });
}

/**
 * 登録・編集兼用フォームモーダルの制御 (2列対称レイアウト)
 */
function initItemFormModal() {
    const modal = document.getElementById('itemEditModal');
    const form = document.getElementById('itemEditForm');
    if (!modal || !form) return;

    const modalIcon = document.getElementById('modalFormIcon');
    const modalTitle = document.getElementById('modalFormTitle');
    const modalCodeBadge = document.getElementById('modalItemCodeBadge');
    const modalSubmitBtn = document.getElementById('modalSubmitBtn');
    const modalCloseBtn = document.getElementById('modalCloseBtn');
    const modalCancelBtn = document.getElementById('modalCancelBtn');

    // フォーム入力項目
    const formMethod = document.getElementById('itemFormMethod');
    const inputType = document.getElementById('inputItemType');
    const inputStatus = document.getElementById('inputItemStatus');
    const inputCode = document.getElementById('inputItemCode');
    const selectArea = document.getElementById('selectItemArea');
    const inputName = document.getElementById('inputItemName');
    const rowVendor = document.getElementById('rowVendorSelect');
    const selectVendor = document.getElementById('selectVendor');
    const selectBoothCategory = document.getElementById('selectBoothCategory');
    const selectFacilityType = document.getElementById('selectFacilityType');
    const selectBoothType = document.getElementById('selectBoothType');
    const gozaBoothFieldsWrapper = document.getElementById('gozaBoothFieldsWrapper');
    const selectGozaApplication = document.getElementById('selectGozaApplication');
    const inputBoothUnits = document.getElementById('inputBoothUnits');
    const selectFireUsageType = document.getElementById('selectFireUsageType');
    const chkOwnStorefront = document.getElementById('chkOwnStorefront');
    const chkInStoreHandwash = document.getElementById('chkInStoreHandwash');
    const inputLocation = document.getElementById('inputLocation');
    const textareaNotes = document.getElementById('textareaNotes');
    const boothEquipmentsGozaNotice = document.getElementById('boothEquipmentsGozaNotice');
    const boothEquipmentsEditor = document.getElementById('boothEquipmentsEditor');
    const boothEquipmentsRows = document.getElementById('boothEquipmentsRows');
    const boothEquipmentsEmptyHint = document.getElementById('boothEquipmentsEmptyHint');
    const btnAddBoothEquipmentRow = document.getElementById('btnAddBoothEquipmentRow');

    // 種別トグルボタン
    const typeBtnBooth = document.getElementById('typeBtnBooth');
    const typeBtnFacility = document.getElementById('typeBtnFacility');

    // ステータストグルボタン
    const statusBtnConfirmed = document.getElementById('statusBtnConfirmed');
    const statusBtnTentative = document.getElementById('statusBtnTentative');
    const btnAutoSuggestCode = document.getElementById('btnAutoSuggestCode');

    let nextCodes = { by_area: {}, by_facility_type: {}, default_booth: 'A01' };
    try {
        if (form.dataset.nextCodes) {
            nextCodes = JSON.parse(form.dataset.nextCodes);
        }
    } catch {
        // ignore parse errors
    }

    let masterEquipments = [];
    try {
        if (form.dataset.masterEquipments) {
            masterEquipments = JSON.parse(form.dataset.masterEquipments);
        }
    } catch {
        masterEquipments = [];
    }

    const updateEquipmentsEmptyHint = () => {
        if (!boothEquipmentsEmptyHint || !boothEquipmentsRows) return;
        const hasRows = boothEquipmentsRows.children.length > 0;
        boothEquipmentsEmptyHint.classList.toggle('hidden', hasRows);
    };

    const reindexEquipmentRows = () => {
        if (!boothEquipmentsRows) return;
        Array.from(boothEquipmentsRows.children).forEach((rowEl, idx) => {
            const selectEl = rowEl.querySelector('.booth-equip-select');
            const qtyEl = rowEl.querySelector('.booth-equip-qty');
            const noteEl = rowEl.querySelector('.booth-equip-note');
            if (selectEl) selectEl.name = `equipments[${idx}][equipment_id]`;
            if (qtyEl) qtyEl.name = `equipments[${idx}][quantity]`;
            if (noteEl) noteEl.name = `equipments[${idx}][notes]`;
        });
    };

    const appendEquipmentRow = (preset = null) => {
        if (!boothEquipmentsRows) return;

        const row = document.createElement('div');
        row.className = 'flex flex-wrap sm:flex-nowrap items-center gap-1.5 bg-white border border-sky-200 rounded-lg p-1.5';

        const selectEl = document.createElement('select');
        selectEl.className = 'booth-equip-select flex-1 min-w-[180px] bg-slate-50 border border-slate-300 rounded-md py-1 px-2 text-xs text-slate-800 focus:bg-white focus:ring-1 focus:ring-indigo-500';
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
        if (preset && preset.equipment_id) {
            selectEl.value = String(preset.equipment_id);
        }

        const qtyEl = document.createElement('input');
        qtyEl.type = 'number';
        qtyEl.min = '1';
        qtyEl.max = '999';
        qtyEl.value = preset && preset.quantity ? String(preset.quantity) : '1';
        qtyEl.className = 'booth-equip-qty w-16 bg-slate-50 border border-slate-300 rounded-md py-1 px-2 text-xs font-mono font-bold text-right text-slate-800 focus:bg-white focus:ring-1 focus:ring-indigo-500';
        qtyEl.placeholder = '数量';

        const noteEl = document.createElement('input');
        noteEl.type = 'text';
        noteEl.maxLength = 255;
        noteEl.value = preset && preset.notes ? String(preset.notes) : '';
        noteEl.className = 'booth-equip-note w-32 sm:w-36 bg-slate-50 border border-slate-300 rounded-md py-1 px-2 text-xs text-slate-700 focus:bg-white focus:ring-1 focus:ring-indigo-500';
        noteEl.placeholder = '用途メモ';

        const removeBtn = document.createElement('button');
        removeBtn.type = 'button';
        removeBtn.className = 'px-2 py-1 bg-red-50 hover:bg-red-100 text-red-600 border border-red-200 rounded-md text-[11px] font-bold transition cursor-pointer shrink-0';
        removeBtn.textContent = '✕';
        removeBtn.title = '行を削除';
        removeBtn.addEventListener('click', () => {
            row.remove();
            reindexEquipmentRows();
            updateEquipmentsEmptyHint();
        });

        row.appendChild(selectEl);
        row.appendChild(qtyEl);
        row.appendChild(noteEl);
        row.appendChild(removeBtn);
        boothEquipmentsRows.appendChild(row);
        reindexEquipmentRows();
        updateEquipmentsEmptyHint();
    };

    const renderEquipmentRows = (items) => {
        if (!boothEquipmentsRows) return;
        boothEquipmentsRows.replaceChildren();
        if (Array.isArray(items)) {
            items.forEach((item) => appendEquipmentRow(item));
        }
        updateEquipmentsEmptyHint();
    };

    const syncGozaEquipmentLock = () => {
        const isGozaLinked = inputType.value === 'booth' && Boolean(selectGozaApplication?.value);
        if (boothEquipmentsGozaNotice) {
            boothEquipmentsGozaNotice.classList.toggle('hidden', !isGozaLinked);
        }
        if (boothEquipmentsEditor) {
            boothEquipmentsEditor.classList.toggle('hidden', isGozaLinked);
        }
        if (btnAddBoothEquipmentRow) {
            btnAddBoothEquipmentRow.classList.toggle('hidden', isGozaLinked);
        }
        if (boothEquipmentsRows) {
            boothEquipmentsRows.querySelectorAll('select, input').forEach((el) => {
                el.disabled = isGozaLinked;
            });
        }
    };

    btnAddBoothEquipmentRow?.addEventListener('click', () => {
        appendEquipmentRow();
    });

    let isCreateMode = false;
    let isCodeAutoFilled = false;

    const resolveSuggestedCode = () => {
        if (inputType.value === 'facility') {
            const facType = selectFacilityType?.value || '';
            return nextCodes.by_facility_type?.[facType] || 'EQ-01';
        }
        const areaId = selectArea?.value || '';
        return (areaId && nextCodes.by_area?.[areaId]) || nextCodes.default_booth || 'A01';
    };

    const applyAutoSuggestedCode = (force = false) => {
        if (!inputCode) return;
        if (force || (isCreateMode && (inputCode.value.trim() === '' || isCodeAutoFilled))) {
            inputCode.value = resolveSuggestedCode();
            isCodeAutoFilled = true;
        }
    };

    inputCode?.addEventListener('input', () => {
        isCodeAutoFilled = false;
    });

    btnAutoSuggestCode?.addEventListener('click', () => {
        applyAutoSuggestedCode(true);
        inputCode?.focus();
    });

    const updateTypeUI = (type) => {
        inputType.value = type;
        if (type === 'booth') {
            typeBtnBooth.className = 'item-type-toggle-btn flex-1 py-1.5 px-2 rounded-md text-xs font-bold transition flex items-center justify-center space-x-1 cursor-pointer bg-white text-indigo-700 shadow-2xs border border-indigo-200';
            typeBtnFacility.className = 'item-type-toggle-btn flex-1 py-1.5 px-2 rounded-md text-xs font-bold transition flex items-center justify-center space-x-1 cursor-pointer text-slate-500 hover:text-slate-700 border border-transparent';
            if (rowVendor) rowVendor.classList.remove('hidden');
            if (gozaBoothFieldsWrapper) gozaBoothFieldsWrapper.classList.remove('hidden');
            if (selectBoothCategory) selectBoothCategory.classList.remove('hidden');
            if (selectFacilityType) selectFacilityType.classList.add('hidden');
        } else {
            typeBtnBooth.className = 'item-type-toggle-btn flex-1 py-1.5 px-2 rounded-md text-xs font-bold transition flex items-center justify-center space-x-1 cursor-pointer text-slate-500 hover:text-slate-700 border border-transparent';
            typeBtnFacility.className = 'item-type-toggle-btn flex-1 py-1.5 px-2 rounded-md text-xs font-bold transition flex items-center justify-center space-x-1 cursor-pointer bg-white text-cyan-800 shadow-2xs border border-cyan-300';
            if (rowVendor) rowVendor.classList.add('hidden');
            if (gozaBoothFieldsWrapper) gozaBoothFieldsWrapper.classList.add('hidden');
            if (selectBoothCategory) selectBoothCategory.classList.add('hidden');
            if (selectFacilityType) selectFacilityType.classList.remove('hidden');
        }
        // ブース形態(selectBoothType)は出店・設備共通で常時有効
        syncGozaEquipmentLock();
    };

    const updateStatusUI = (status) => {
        inputStatus.value = status;
        if (status === 'confirmed') {
            statusBtnConfirmed.className = 'status-toggle-btn flex-1 py-1.5 px-2 rounded-md text-xs font-bold transition flex items-center justify-center space-x-1 cursor-pointer bg-white text-emerald-700 shadow-2xs border border-emerald-200';
            statusBtnTentative.className = 'status-toggle-btn flex-1 py-1.5 px-2 rounded-md text-xs font-bold transition flex items-center justify-center space-x-1 cursor-pointer text-slate-500 hover:text-slate-700 border border-transparent';
        } else {
            statusBtnConfirmed.className = 'status-toggle-btn flex-1 py-1.5 px-2 rounded-md text-xs font-bold transition flex items-center justify-center space-x-1 cursor-pointer text-slate-500 hover:text-slate-700 border border-transparent';
            statusBtnTentative.className = 'status-toggle-btn flex-1 py-1.5 px-2 rounded-md text-xs font-bold transition flex items-center justify-center space-x-1 cursor-pointer bg-white text-amber-700 shadow-2xs border border-amber-200';
        }
    };

    typeBtnBooth?.addEventListener('click', () => {
        updateTypeUI('booth');
        applyAutoSuggestedCode(false);
    });
    typeBtnFacility?.addEventListener('click', () => {
        updateTypeUI('facility');
        applyAutoSuggestedCode(false);
    });
    selectArea?.addEventListener('change', () => applyAutoSuggestedCode(false));
    selectFacilityType?.addEventListener('change', () => applyAutoSuggestedCode(false));

    statusBtnConfirmed?.addEventListener('click', () => updateStatusUI('confirmed'));
    statusBtnTentative?.addEventListener('click', () => updateStatusUI('tentative'));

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

    const closeModal = () => {
        modal.classList.add('hidden');
    };

    modalCloseBtn?.addEventListener('click', closeModal);
    modalCancelBtn?.addEventListener('click', closeModal);
    modal.addEventListener('click', (e) => {
        if (e.target === modal) closeModal();
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
            closeModal();
        }
    });

    // 新規登録モーダル起動
    const btnCreate = document.getElementById('btnOpenCreateItemModal');
    btnCreate?.addEventListener('click', () => {
        isCreateMode = true;
        isCodeAutoFilled = false;
        form.action = form.dataset.storeUrl;
        formMethod.value = 'POST';

        if (modalIcon) modalIcon.textContent = '➕';
        if (modalTitle) modalTitle.textContent = '新規配置の登録';
        if (modalCodeBadge) modalCodeBadge.textContent = '';
        if (modalSubmitBtn) modalSubmitBtn.textContent = '➕ 新規登録する';

        // フィールドリセット
        inputCode.value = '';
        syncAreaOptions('');
        selectArea.value = '';
        inputName.value = '';
        if (selectVendor) selectVendor.value = '';
        if (selectGozaApplication) selectGozaApplication.value = '';
        if (inputBoothUnits) inputBoothUnits.value = '';
        if (selectFireUsageType) selectFireUsageType.value = '';
        if (chkOwnStorefront) chkOwnStorefront.checked = false;
        if (chkInStoreHandwash) chkInStoreHandwash.checked = false;
        if (selectBoothCategory) selectBoothCategory.selectedIndex = 0;
        if (selectFacilityType) selectFacilityType.selectedIndex = 0;
        if (selectBoothType) selectBoothType.selectedIndex = 0;
        inputLocation.value = '';
        textareaNotes.value = '';
        renderEquipmentRows([]);

        updateTypeUI('booth');
        updateStatusUI('confirmed');
        applyAutoSuggestedCode(true);
        syncGozaEquipmentLock();

        modal.classList.remove('hidden');
        setTimeout(() => inputCode.focus(), 50);
    });

    // 編集モーダル起動
    document.querySelectorAll('[data-action="open-edit-modal"]').forEach(btn => {
        btn.addEventListener('click', () => {
            isCreateMode = false;
            isCodeAutoFilled = false;
            const data = btn.dataset;
            form.action = `${form.dataset.baseUpdateUrl}/${data.id}`;
            formMethod.value = 'PUT';

            if (modalIcon) modalIcon.textContent = '✏️';
            if (modalTitle) modalTitle.textContent = '配置情報の編集';
            if (modalCodeBadge) modalCodeBadge.textContent = `(${data.code})`;
            if (modalSubmitBtn) modalSubmitBtn.textContent = '💾 変更を保存する';

            inputCode.value = data.code || '';
            syncAreaOptions(data.areaId || '');
            selectArea.value = data.areaId || '';
            inputName.value = data.name || '';
            inputLocation.value = data.location || '';
            textareaNotes.value = data.notes || '';

            const itemType = data.type || 'booth';
            updateTypeUI(itemType);
            updateStatusUI(data.status || 'confirmed');

            if (selectBoothType) selectBoothType.value = data.boothType || 'tent';

            if (itemType === 'booth') {
                if (selectVendor) selectVendor.value = data.vendorId || '';
                if (selectBoothCategory) selectBoothCategory.value = data.category || '';
                if (selectGozaApplication) selectGozaApplication.value = data.gozaApplicationId || '';
                if (inputBoothUnits) inputBoothUnits.value = data.boothUnits || '';
                if (selectFireUsageType) selectFireUsageType.value = data.fireUsageType || '';
                if (chkOwnStorefront) chkOwnStorefront.checked = data.isOwnStorefront === '1';
                if (chkInStoreHandwash) chkInStoreHandwash.checked = data.hasInStoreHandwash === '1';
            } else {
                if (selectFacilityType) selectFacilityType.value = data.category || '';
                if (selectGozaApplication) selectGozaApplication.value = '';
                if (inputBoothUnits) inputBoothUnits.value = '';
                if (selectFireUsageType) selectFireUsageType.value = '';
                if (chkOwnStorefront) chkOwnStorefront.checked = false;
                if (chkInStoreHandwash) chkInStoreHandwash.checked = false;
            }

            let parsedEquipments = [];
            try {
                parsedEquipments = JSON.parse(data.equipments || '[]');
            } catch {
                parsedEquipments = [];
            }
            renderEquipmentRows(parsedEquipments);
            syncGozaEquipmentLock();

            modal.classList.remove('hidden');
            setTimeout(() => inputCode.focus(), 50);
        });
    });

    // ござ市申込セレクト変更時の自動補完
    selectGozaApplication?.addEventListener('change', () => {
        syncGozaEquipmentLock();
        const opt = selectGozaApplication.options[selectGozaApplication.selectedIndex];
        if (!opt || !opt.value) return;
        const d = opt.dataset;
        if (selectVendor && d.vendorId) selectVendor.value = d.vendorId;
        if (inputName && !inputName.value && d.vendorName) inputName.value = d.vendorName;
        if (inputBoothUnits && d.boothUnits) inputBoothUnits.value = d.boothUnits;
        if (selectFireUsageType && d.fireUsageType) selectFireUsageType.value = d.fireUsageType;
        if (chkOwnStorefront) chkOwnStorefront.checked = d.isOwnStorefront === '1';
        if (chkInStoreHandwash) chkInStoreHandwash.checked = d.hasInStoreHandwash === '1';
    });

    // フォーム送信前調整
    form.addEventListener('submit', () => {
        if (inputType.value === 'facility') {
            // 設備時: category に selectFacilityType の値をセット
            let hiddenCategory = form.querySelector('input[name="category"][data-facility-auto]');
            if (!hiddenCategory) {
                hiddenCategory = document.createElement('input');
                hiddenCategory.type = 'hidden';
                hiddenCategory.name = 'category';
                hiddenCategory.dataset.facilityAuto = 'true';
                form.appendChild(hiddenCategory);
            }
            hiddenCategory.value = selectFacilityType.value;

            // ブース用セレクトを無効化
            if (selectBoothCategory) selectBoothCategory.name = '';
            if (selectVendor) selectVendor.value = '';
            if (selectGozaApplication) selectGozaApplication.value = '';
            if (inputBoothUnits) inputBoothUnits.value = '';
            if (selectFireUsageType) selectFireUsageType.value = '';
            if (chkOwnStorefront) chkOwnStorefront.checked = false;
            if (chkInStoreHandwash) chkInStoreHandwash.checked = false;
        } else {
            // ブース時
            if (selectBoothCategory) selectBoothCategory.name = 'category';

            const autoCat = form.querySelector('input[name="category"][data-facility-auto]');
            if (autoCat) autoCat.remove();
        }
        // selectBoothType (booth_type) は常時送信
        if (selectBoothType) selectBoothType.name = 'booth_type';
        reindexEquipmentRows();
        syncGozaEquipmentLock();
    });
}

/**
 * 別日程配置複製モーダル制御
 */
function initCopyLayoutModal() {
    const modal = document.getElementById('copyLayoutModal');
    const openBtn = document.getElementById('btnOpenCopyLayoutModal');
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
