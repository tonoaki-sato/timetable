import { requestJsonResult } from '../utils/api.js';
import { initSortableRows } from '../utils/sortable-rows.js';
import { showToast } from '../utils/ui.js';

/**
 * レンタル料内訳表 グループ設定モーダル制御（DOM API のみ使用）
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
    let selectedMasterIds = new Set();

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
    };

    const applyMasterSearch = () => {
        if (!mastersList || !masterSearch) {
            return;
        }
        const keyword = masterSearch.value.trim().toLowerCase();
        mastersList.querySelectorAll('label').forEach((row) => {
            const haystack = row.dataset.searchText || '';
            row.classList.toggle('hidden', keyword !== '' && !haystack.includes(keyword));
        });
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
                const isAssignedElsewhere = item.assigned_group_id !== null && Number(item.assigned_group_id) !== Number(editingGroupId);
                const row = document.createElement('label');
                row.className = 'flex items-center justify-between gap-2 px-3 py-2 text-xs hover:bg-slate-50 cursor-pointer';
                row.dataset.searchText = `${item.name} ${item.area_name} ${item.category_label} ${item.label_top} ${item.label_bottom}`.toLowerCase();

                const left = document.createElement('div');
                left.className = 'flex items-center gap-2 min-w-0';

                const cb = document.createElement('input');
                cb.type = 'checkbox';
                cb.name = 'booth_facility_master_ids[]';
                cb.value = String(item.id);
                cb.className = 'rounded border-slate-300 text-indigo-600 focus:ring-indigo-500';
                cb.checked = selectedMasterIds.has(Number(item.id));
                if (isAssignedElsewhere && !cb.checked) {
                    cb.disabled = true;
                    row.classList.add('opacity-55');
                }
                cb.addEventListener('change', () => {
                    const numId = Number(item.id);
                    if (cb.checked) {
                        selectedMasterIds.add(numId);
                    } else {
                        selectedMasterIds.delete(numId);
                    }
                });

                const textWrap = document.createElement('div');
                textWrap.className = 'min-w-0';

                const title = document.createElement('div');
                title.className = 'font-bold text-slate-800 truncate';
                title.textContent = `${item.category_icon} ${item.name}`;

                const meta = document.createElement('div');
                meta.className = 'text-[10px] text-slate-500 truncate';
                meta.textContent = `${item.area_name} ／ ${item.category_label}`;

                textWrap.append(title, meta);
                left.append(cb, textWrap);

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

                row.append(left, right);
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
        selectedMasterIds = new Set();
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
            selectedMasterIds = new Set((g.master_ids || []).map((id) => Number(id)));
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

    // submit時に disabled の display_mode が送られない問題を回避
    form?.addEventListener('submit', () => {
        if (displayModeSelect && displayModeSelect.disabled) {
            displayModeSelect.disabled = false;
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
