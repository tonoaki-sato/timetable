import { requestJsonResult } from '../utils/api.js';
import { initSortableRows } from '../utils/sortable-rows.js';
import { showToast } from '../utils/ui.js';

/**
 * レンタル料内訳表 グループ設定モーダル制御（DOM API のみ使用・Strict CSP 準拠）
 */
export function initGroupModals() {
    const configEl = document.getElementById('breakdown-group-editor-config');
    if (!configEl) {
        return;
    }

    let payload = null;
    try {
        payload = JSON.parse(configEl.dataset.payload || 'null');
    } catch {
        return;
    }
    if (!payload) {
        return;
    }

    const deleteForm = document.getElementById('form-breakdown-group-delete');
    const groupMap = new Map((payload.groups || []).map((g) => [Number(g.id), g]));

    let hasReorderedGroups = false;
    let isReorderingGroups = false;

    const openModal = (id) => document.getElementById(id)?.classList.remove('hidden');
    const closeModal = (id) => {
        document.getElementById(id)?.classList.add('hidden');
        if (id === 'modal-breakdown-group-manager' && hasReorderedGroups) {
            hasReorderedGroups = false;
            window.location.reload();
        }
    };

    document.querySelectorAll('[data-close-modal]').forEach((btn) => {
        btn.addEventListener('click', () => closeModal(btn.dataset.closeModal));
    });

    document.getElementById('btn-open-group-manager')?.addEventListener('click', () => {
        openModal('modal-breakdown-group-manager');
    });
    document.querySelectorAll('.btn-trigger-group-manager').forEach((btn) => {
        btn.addEventListener('click', () => openModal('modal-breakdown-group-manager'));
    });

    const form = document.getElementById('form-breakdown-group');
    const hiddenInputsWrap = document.getElementById('group-items-hidden-inputs');
    const methodInput = document.getElementById('group-form-method');
    const titleEl = document.getElementById('group-form-title');
    const subLabelInput = document.getElementById('group-sub-label');
    const nameInput = document.getElementById('group-name');
    const displayModeSelect = document.getElementById('group-display-mode');
    const aggregationModeSelect = document.getElementById('group-aggregation-mode');
    const aggregationWrap = document.getElementById('group-aggregation-mode-wrap');
    const showSummaryWrap = document.getElementById('group-show-summary-wrap');
    const showSummaryCheckbox = document.getElementById('group-show-summary');
    const autoGozaCheckbox = document.getElementById('group-auto-goza');
    const isVisibleCheckbox = document.getElementById('group-is-visible');
    const gozaAutoInfo = document.getElementById('group-goza-auto-info');
    const mastersPanel = document.getElementById('group-masters-panel');
    const mastersList = document.getElementById('group-masters-list');
    const masterSearch = document.getElementById('group-master-search');

    let editingGroupId = null;
    /** @type {Map<number, { is_visible: boolean, custom_header_top: string, custom_header_bottom: string }>} */
    let selectedItemsMap = new Map();

    const isExpandMode = () => !autoGozaCheckbox?.checked && displayModeSelect?.value !== 'aggregate';

    const syncItemOptionPanels = () => {
        const showOptions = isExpandMode();
        mastersList?.querySelectorAll('[data-item-options-panel="1"]').forEach((panel) => {
            const masterId = Number(panel.dataset.masterId);
            const shouldShow = showOptions && selectedItemsMap.has(masterId);
            panel.classList.toggle('hidden', !shouldShow);
        });
    };

    const syncFormModeVisibility = () => {
        const autoGoza = Boolean(autoGozaCheckbox?.checked);
        if (autoGoza && displayModeSelect) {
            displayModeSelect.value = 'aggregate';
            displayModeSelect.disabled = true;
        } else if (displayModeSelect) {
            displayModeSelect.disabled = false;
        }

        const isAggregate = autoGoza || displayModeSelect?.value === 'aggregate';
        showSummaryWrap?.classList.toggle('hidden', isAggregate);
        aggregationWrap?.classList.toggle('hidden', !isAggregate);
        gozaAutoInfo?.classList.toggle('hidden', !autoGoza);
        mastersPanel?.classList.toggle('hidden', autoGoza);
        syncItemOptionPanels();
    };

    const applyMasterSearch = () => {
        if (!mastersList || !masterSearch) {
            return;
        }
        const keyword = masterSearch.value.trim().toLowerCase();
        mastersList.querySelectorAll('[data-master-row="1"]').forEach((row) => {
            const haystack = row.dataset.searchText || '';
            row.classList.toggle('hidden', keyword !== '' && !haystack.includes(keyword));
        });
    };

    const buildItemOptionsPanel = (item, state) => {
        const panel = document.createElement('div');
        panel.dataset.itemOptionsPanel = '1';
        panel.dataset.masterId = String(item.id);
        panel.className = 'mt-2 ml-6 p-2.5 rounded-lg bg-slate-50 border border-slate-200 space-y-2';
        if (!isExpandMode() || !selectedItemsMap.has(Number(item.id))) {
            panel.classList.add('hidden');
        }

        const visLabel = document.createElement('label');
        visLabel.className = 'inline-flex items-center space-x-2 cursor-pointer text-[11px]';

        const visCheckbox = document.createElement('input');
        visCheckbox.type = 'checkbox';
        visCheckbox.className = 'rounded border-slate-300 text-indigo-600 focus:ring-indigo-500';
        visCheckbox.checked = state.is_visible;
        visCheckbox.addEventListener('change', () => {
            const current = selectedItemsMap.get(Number(item.id));
            if (current) {
                current.is_visible = visCheckbox.checked;
            }
        });

        const visText = document.createElement('span');
        visText.className = 'font-semibold text-slate-700';
        visText.textContent = '列を表示（OFFでも数量はグループ計・全体計に計上）';

        visLabel.append(visCheckbox, visText);

        const inputsGrid = document.createElement('div');
        inputsGrid.className = 'grid grid-cols-1 sm:grid-cols-2 gap-2';

        const topWrap = document.createElement('div');
        const topLabel = document.createElement('div');
        topLabel.className = 'text-[10px] font-bold text-slate-600 mb-0.5';
        topLabel.textContent = '1段目表示名（任意）';
        const topInput = document.createElement('input');
        topInput.type = 'text';
        topInput.maxLength = 100;
        topInput.value = state.custom_header_top;
        topInput.placeholder = `自動: ${item.label_top || item.name}`;
        topInput.className = 'w-full px-2 py-1 border border-slate-300 rounded bg-white text-[11px] focus:outline-none focus:ring-1 focus:ring-indigo-500';
        topInput.addEventListener('input', () => {
            const current = selectedItemsMap.get(Number(item.id));
            if (current) {
                current.custom_header_top = topInput.value;
            }
        });
        topWrap.append(topLabel, topInput);

        const bottomWrap = document.createElement('div');
        const bottomLabel = document.createElement('div');
        bottomLabel.className = 'text-[10px] font-bold text-slate-600 mb-0.5';
        bottomLabel.textContent = '2段目表示名（任意）';
        const bottomInput = document.createElement('input');
        bottomInput.type = 'text';
        bottomInput.maxLength = 100;
        bottomInput.value = state.custom_header_bottom;
        bottomInput.placeholder = `自動: ${item.label_bottom || ''}`;
        bottomInput.className = 'w-full px-2 py-1 border border-slate-300 rounded bg-white text-[11px] focus:outline-none focus:ring-1 focus:ring-indigo-500';
        bottomInput.addEventListener('input', () => {
            const current = selectedItemsMap.get(Number(item.id));
            if (current) {
                current.custom_header_bottom = bottomInput.value;
            }
        });
        bottomWrap.append(bottomLabel, bottomInput);

        inputsGrid.append(topWrap, bottomWrap);
        panel.append(visLabel, inputsGrid);

        return panel;
    };

    const renderMasterCandidates = () => {
        if (!mastersList) {
            return;
        }
        const candidates = payload.master_candidates || [];
        const fragment = document.createDocumentFragment();

        if (candidates.length === 0) {
            const empty = document.createElement('div');
            empty.className = 'px-3 py-4 text-center text-[11px] text-slate-400';
            empty.textContent = '選択可能なブース・設備マスターがありません。';
            fragment.append(empty);
        } else {
            for (const item of candidates) {
                const numId = Number(item.id);
                const isAssignedElsewhere = item.assigned_group_id !== null && Number(item.assigned_group_id) !== Number(editingGroupId);
                const vendorName = String(item.vendor_name || '').trim();
                const currentState = selectedItemsMap.get(numId) || {
                    is_visible: true,
                    custom_header_top: '',
                    custom_header_bottom: '',
                };

                const row = document.createElement('div');
                row.dataset.masterRow = '1';
                row.className = 'px-3 py-2 text-xs hover:bg-slate-50/70';
                row.dataset.searchText = `${item.name} ${vendorName} ${item.area_name} ${item.category_label} ${item.label_top} ${item.label_bottom}`.toLowerCase();

                const headerLine = document.createElement('div');
                headerLine.className = 'flex items-center justify-between gap-2';

                const leftLabel = document.createElement('label');
                leftLabel.className = 'flex items-center gap-2 min-w-0 cursor-pointer flex-1';

                const cb = document.createElement('input');
                cb.type = 'checkbox';
                cb.className = 'rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 shrink-0';
                cb.checked = selectedItemsMap.has(numId);
                if (isAssignedElsewhere && !cb.checked) {
                    cb.disabled = true;
                    row.classList.add('opacity-55');
                    leftLabel.classList.remove('cursor-pointer');
                }

                const textWrap = document.createElement('div');
                textWrap.className = 'min-w-0';

                const title = document.createElement('div');
                title.className = 'font-bold text-slate-800 truncate';
                title.textContent = `${item.category_icon} ${item.name}`;

                const meta = document.createElement('div');
                meta.className = 'text-[10px] text-slate-500 truncate flex flex-wrap items-center gap-x-1.5';

                if (vendorName !== '') {
                    const vendorBadge = document.createElement('span');
                    vendorBadge.className = 'inline-flex items-center px-1.5 py-0 rounded bg-emerald-50 text-emerald-800 border border-emerald-200 font-semibold';
                    vendorBadge.textContent = `出展者: ${vendorName}`;
                    meta.append(vendorBadge);
                }

                const locationText = document.createElement('span');
                locationText.textContent = `${item.area_name} ／ ${item.category_label}`;
                meta.append(locationText);

                textWrap.append(title, meta);
                leftLabel.append(cb, textWrap);

                const right = document.createElement('div');
                right.className = 'flex items-center gap-1.5 shrink-0';

                const qtyBadge = document.createElement('span');
                qtyBadge.className = item.rental_qty_sum > 0
                    ? 'px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200 text-[10px] font-mono font-bold'
                    : 'px-1.5 py-0.5 rounded bg-slate-100 text-slate-500 border border-slate-200 text-[10px] font-mono';
                qtyBadge.textContent = `${item.rental_qty_sum}点`;
                right.append(qtyBadge);

                if (isAssignedElsewhere) {
                    const badge = document.createElement('span');
                    badge.className = 'px-1.5 py-0.5 rounded bg-amber-50 text-amber-800 border border-amber-200 text-[10px] font-bold max-w-[140px] truncate';
                    badge.textContent = `所属済: ${item.assigned_group_label}`;
                    right.append(badge);
                }

                headerLine.append(leftLabel, right);

                const optionsPanel = buildItemOptionsPanel(item, currentState);

                cb.addEventListener('change', () => {
                    if (cb.checked) {
                        if (!selectedItemsMap.has(numId)) {
                            selectedItemsMap.set(numId, {
                                is_visible: true,
                                custom_header_top: '',
                                custom_header_bottom: '',
                            });
                        }
                    } else {
                        selectedItemsMap.delete(numId);
                    }
                    optionsPanel.classList.toggle('hidden', !(isExpandMode() && cb.checked));
                });

                row.append(headerLine, optionsPanel);
                fragment.append(row);
            }
        }

        mastersList.replaceChildren(fragment);
        applyMasterSearch();
    };

    const openCreateGroupModal = () => {
        if (!form) {
            return;
        }
        editingGroupId = null;
        selectedItemsMap = new Map();
        form.action = payload.endpoints.store_group;
        methodInput.value = 'POST';
        titleEl.textContent = 'グループを追加';
        subLabelInput.value = '';
        nameInput.value = '';
        displayModeSelect.value = 'expand';
        aggregationModeSelect.value = 'sum';
        showSummaryCheckbox.checked = true;
        autoGozaCheckbox.checked = false;
        isVisibleCheckbox.checked = true;
        if (masterSearch) {
            masterSearch.value = '';
        }
        syncFormModeVisibility();
        renderMasterCandidates();
        openModal('modal-breakdown-group-form');
    };

    document.getElementById('btn-open-new-group')?.addEventListener('click', openCreateGroupModal);
    document.getElementById('btn-empty-create-group')?.addEventListener('click', openCreateGroupModal);

    document.querySelectorAll('.btn-edit-group').forEach((btn) => {
        btn.addEventListener('click', () => {
            const g = groupMap.get(Number(btn.dataset.groupId));
            if (!g || !form) {
                return;
            }
            editingGroupId = Number(g.id);
            selectedItemsMap = new Map();
            for (const item of g.items || []) {
                selectedItemsMap.set(Number(item.booth_facility_master_id), {
                    is_visible: item.is_visible !== false,
                    custom_header_top: String(item.custom_header_top || ''),
                    custom_header_bottom: String(item.custom_header_bottom || ''),
                });
            }
            form.action = g.update_url;
            methodInput.value = 'PUT';
            titleEl.textContent = 'グループを編集';
            subLabelInput.value = g.sub_label || '';
            nameInput.value = g.name || '';
            displayModeSelect.value = g.display_mode || 'expand';
            aggregationModeSelect.value = g.aggregation_mode || 'sum';
            showSummaryCheckbox.checked = Boolean(g.show_summary_column);
            autoGozaCheckbox.checked = Boolean(g.auto_include_goza);
            isVisibleCheckbox.checked = Boolean(g.is_visible);
            if (masterSearch) {
                masterSearch.value = '';
            }
            syncFormModeVisibility();
            renderMasterCandidates();
            openModal('modal-breakdown-group-form');
        });
    });

    displayModeSelect?.addEventListener('change', syncFormModeVisibility);
    autoGozaCheckbox?.addEventListener('change', () => {
        if (autoGozaCheckbox.checked && aggregationModeSelect) {
            aggregationModeSelect.value = 'peak_day';
        }
        syncFormModeVisibility();
    });
    masterSearch?.addEventListener('input', applyMasterSearch);

    // submit時に disabled の display_mode と構造化 items[] hidden input を構築
    form?.addEventListener('submit', () => {
        if (displayModeSelect && displayModeSelect.disabled) {
            displayModeSelect.disabled = false;
        }
        if (hiddenInputsWrap) {
            const fragment = document.createDocumentFragment();
            if (!autoGozaCheckbox?.checked) {
                let idx = 0;
                for (const [masterId, state] of selectedItemsMap.entries()) {
                    const addHidden = (name, value) => {
                        const input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = name;
                        input.value = String(value);
                        fragment.append(input);
                    };
                    addHidden(`items[${idx}][booth_facility_master_id]`, masterId);
                    addHidden(`items[${idx}][is_visible]`, state.is_visible ? '1' : '0');
                    addHidden(`items[${idx}][custom_header_top]`, state.custom_header_top);
                    addHidden(`items[${idx}][custom_header_bottom]`, state.custom_header_bottom);
                    idx++;
                }
            }
            hiddenInputsWrap.replaceChildren(fragment);
        }
    });

    document.querySelectorAll('.btn-delete-group').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!deleteForm) {
                return;
            }
            const label = btn.dataset.label || '対象グループ';
            if (!window.confirm(`グループ「${label}」を削除しますか？`)) {
                return;
            }
            deleteForm.action = btn.dataset.deleteUrl || '';
            deleteForm.submit();
        });
    });

    const listContainer = document.getElementById('breakdown-groups-list');
    if (listContainer) {
        initSortableRows(listContainer, {
            itemSelector: '.breakdown-group-row',
            idDataKey: 'groupId',
            canDrag: () => !isReorderingGroups,
            onReorder: async (rows, { revert }) => {
                const groupIds = rows
                    .map((el) => Number(el.dataset.groupId))
                    .filter((id) => !Number.isNaN(id) && id > 0);

                if (groupIds.length === 0) {
                    return;
                }

                isReorderingGroups = true;
                try {
                    const { ok, data, message } = await requestJsonResult(payload.endpoints.reorder_groups, {
                        method: 'POST',
                        body: {
                            festival_edition_id: payload.edition_id,
                            group_ids: groupIds,
                        },
                    });

                    if (!ok || data.success === false) {
                        revert();
                        showToast(message || '並び替えの保存に失敗しました。', 'error');
                        return;
                    }

                    hasReorderedGroups = true;
                    showToast(
                        data.message || 'グループの表示順を更新しました。モーダルを閉じると内訳表へ反映されます。',
                        'success',
                    );
                } catch (err) {
                    revert();
                    showToast(err instanceof Error ? err.message : '並び替えの保存に失敗しました。', 'error');
                } finally {
                    isReorderingGroups = false;
                }
            },
        });
    }
}
