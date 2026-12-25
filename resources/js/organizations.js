import { confirmDialog, showToast } from './utils/ui.js';
import { initSortableRows } from './utils/sortable-rows.js';
import { requestJsonResult } from './utils/api.js';

/**
 * 組織管理 (Organization Management) JavaScript モジュール
 * - タブ切り替え（組織一覧 ↔ 組織図ビュー）
 * - 組織一覧ドラッグ＆ドロップ並び替え
 * - 詳細モーダル（閲覧専用・JSON取得）
 * - 登録・編集モーダル（2カラム、スタッフ追加/削除、スタッフDnD並び替え）
 * - 削除確認
 * - 厳格なCSP（インラインスクリプト/スタイル禁止）に完全準拠
 */

document.addEventListener('DOMContentLoaded', () => {
    const appEl = document.getElementById('organizations-app');
    const endpoints = {
        storeUrl: appEl?.dataset.storeUrl || '',
        baseUrl: (appEl?.dataset.baseUrl || '').replace(/\/$/, ''),
        reorderUrl: appEl?.dataset.reorderUrl || '',
    };

    initOrganizationTabs();
    initOrganizationTableReorder(endpoints.reorderUrl);
    initDetailModal(endpoints.baseUrl);
    initFormModal(endpoints);
    initDeleteAction(endpoints.baseUrl);
});

/**
 * 1. タブ切り替え制御
 */
function initOrganizationTabs() {
    const tabButtons = document.querySelectorAll('.tab-button');
    const tabContents = document.querySelectorAll('.tab-content');

    tabButtons.forEach((button) => {
        button.addEventListener('click', () => {
            const targetId = button.dataset.tabTarget;
            if (!targetId) return;

            tabButtons.forEach((btn) => {
                btn.classList.remove('border-indigo-600', 'text-indigo-600');
                btn.classList.add('border-transparent', 'text-slate-500');
            });
            button.classList.add('border-indigo-600', 'text-indigo-600');
            button.classList.remove('border-transparent', 'text-slate-500');

            tabContents.forEach((content) => {
                content.classList.add('hidden');
            });
            const targetContent = document.getElementById(targetId);
            if (targetContent) {
                targetContent.classList.remove('hidden');
            }
        });
    });
}

/**
 * 2. 組織一覧テーブルのドラッグ＆ドロップ並び替え
 */
function initOrganizationTableReorder(reorderUrl) {
    const tableBody = document.getElementById('organizations-table-body');
    if (!tableBody || !reorderUrl) return;

    initSortableRows(tableBody, {
        itemSelector: 'tr[data-unit-id]',
        idDataKey: 'unitId',
        setDraggable: true,
        onReorder: async (rows) => {
            const ids = rows
                .map((r) => parseInt(r.dataset.unitId || '', 10))
                .filter((id) => !Number.isNaN(id) && id > 0);

            try {
                const { ok, message } = await requestJsonResult(reorderUrl, {
                    method: 'POST',
                    body: { ids },
                });

                if (ok) {
                    showToast('並び順を更新しました', 'success');
                } else {
                    showToast(message || '並び順の更新に失敗しました', 'error');
                }
            } catch (error) {
                console.error('並び順更新通信エラー:', error);
                showToast('並び順の更新中に通信エラーが発生しました', 'error');
            }
        },
    });
}

/**
 * 3. 詳細モーダル（閲覧専用）
 */
function initDetailModal(baseUrl) {
    const modal = document.getElementById('organization-detail-modal');
    if (!modal || !baseUrl) return;

    document.addEventListener('click', async (e) => {
        const trigger = e.target.closest('[data-open-detail-modal]');
        if (!trigger) return;

        const unitId = trigger.dataset.openDetailModal;
        if (!unitId) return;

        try {
            const response = await fetch(`${baseUrl}/${unitId}`, {
                headers: { Accept: 'application/json' },
            });
            if (!response.ok) return;

            const data = await response.json();
            const unit = data.unit;

            document.getElementById('detail-modal-name').textContent = unit.name || '-';
            document.getElementById('detail-modal-parent').textContent = data.parent_name || 'なし（最上位）';
            document.getElementById('detail-modal-short-description').textContent = unit.short_description || '-';
            document.getElementById('detail-modal-description').textContent = unit.description || '（詳細説明はありません）';

            const staffContainer = document.getElementById('detail-modal-staff-container');
            staffContainer.innerHTML = '';
            if (data.staff && data.staff.length > 0) {
                data.staff.forEach((staff) => {
                    const badge = document.createElement('span');
                    badge.className = 'px-2.5 py-1 bg-white text-slate-800 border border-slate-200 rounded-lg text-xs font-medium shadow-xs';
                    badge.textContent = staff.display_name || staff.name;
                    staffContainer.appendChild(badge);
                });
            } else {
                staffContainer.innerHTML = '<span class="text-slate-400 italic text-xs">担当スタッフは設定されていません</span>';
            }

            modal.classList.remove('hidden');
        } catch (err) {
            console.error('詳細データの取得に失敗しました:', err);
            showToast('詳細データの取得に失敗しました', 'error');
        }
    });

    modal.querySelectorAll('[data-close-detail-modal]').forEach((el) => {
        el.addEventListener('click', () => {
            modal.classList.add('hidden');
        });
    });

    modal.addEventListener('click', (e) => {
        if (e.target === modal) {
            modal.classList.add('hidden');
        }
    });
}

/**
 * 4. 登録・編集モーダル
 */
function initFormModal(endpoints) {
    const modal = document.getElementById('organization-form-modal');
    const form = document.getElementById('organization-form');
    if (!modal || !form) return;

    const btnOpenCreate = document.getElementById('btn-open-create-modal');
    const staffListContainer = document.getElementById('form-staff-list');
    const btnAddStaffRow = document.getElementById('btn-add-staff-row');
    const errorAlert = document.getElementById('form-error-alert');

    if (btnOpenCreate) {
        btnOpenCreate.addEventListener('click', () => {
            form.reset();
            document.getElementById('form-unit-id').value = '';
            document.getElementById('form-method-override').value = 'POST';
            document.getElementById('form-modal-title').textContent = '組織・係の登録';
            document.getElementById('btn-submit-text').textContent = '登録する';
            form.action = endpoints.storeUrl;
            errorAlert.classList.add('hidden');
            staffListContainer.innerHTML = '';

            const parentSelect = document.getElementById('form-parent-id');
            if (parentSelect) {
                Array.from(parentSelect.options).forEach((opt) => {
                    opt.disabled = false;
                });
            }

            modal.classList.remove('hidden');
        });
    }

    document.addEventListener('click', async (e) => {
        const trigger = e.target.closest('[data-open-edit-modal]');
        if (!trigger) return;

        const unitId = trigger.dataset.openEditModal;
        if (!unitId || !endpoints.baseUrl) return;

        try {
            const response = await fetch(`${endpoints.baseUrl}/${unitId}/edit`, {
                headers: { Accept: 'application/json' },
            });
            if (!response.ok) return;

            const data = await response.json();
            const unit = data.unit;

            form.reset();
            document.getElementById('form-unit-id').value = unit.id;
            document.getElementById('form-method-override').value = 'PUT';
            document.getElementById('form-modal-title').textContent = '組織・係の編集';
            document.getElementById('btn-submit-text').textContent = '更新する';
            form.action = `${endpoints.baseUrl}/${unit.id}`;
            errorAlert.classList.add('hidden');

            const parentSelect = document.getElementById('form-parent-id');
            if (parentSelect) {
                parentSelect.value = unit.parent_id || '';
                Array.from(parentSelect.options).forEach((opt) => {
                    opt.disabled = opt.value === String(unit.id);
                });
            }

            document.getElementById('form-name').value = unit.name || '';
            document.getElementById('form-short-description').value = unit.short_description || '';
            document.getElementById('form-description').value = unit.description || '';

            staffListContainer.innerHTML = '';
            if (data.staff && data.staff.length > 0) {
                data.staff.forEach((staff) => {
                    addStaffRow(staff.id);
                });
            }

            modal.classList.remove('hidden');
        } catch (err) {
            console.error('編集データの取得に失敗しました:', err);
            showToast('編集データの取得に失敗しました', 'error');
        }
    });

    if (btnAddStaffRow) {
        btnAddStaffRow.addEventListener('click', () => {
            addStaffRow();
        });
    }

    function addStaffRow(selectedStaffId = '') {
        const template = document.getElementById('staff-options-template');
        if (!template) return;

        const row = document.createElement('div');
        row.className = 'staff-row-item flex items-center space-x-2 p-1.5 bg-white rounded-xl border border-slate-200 shadow-2xs group cursor-default';
        row.setAttribute('draggable', 'true');

        row.innerHTML = `
            <span class="staff-drag-handle text-slate-300 hover:text-slate-600 cursor-grab active:cursor-grabbing text-base px-1" title="ドラッグして並び替え">
                ⠿
            </span>
            <select name="staff_ids[]" class="flex-1 py-1.5 px-2.5 text-xs rounded-lg border border-slate-200 bg-white focus:outline-hidden focus:ring-1 focus:ring-indigo-500">
                ${template.innerHTML}
            </select>
            <button type="button" class="btn-remove-staff p-1 text-slate-400 hover:text-red-500 rounded-md transition cursor-pointer" title="削除">
                ✕
            </button>
        `;

        if (selectedStaffId) {
            const select = row.querySelector('select');
            if (select) {
                select.value = selectedStaffId;
            }
        }

        row.querySelector('.btn-remove-staff').addEventListener('click', () => {
            row.remove();
        });

        staffListContainer.appendChild(row);
    }

    initSortableRows(staffListContainer, {
        itemSelector: '.staff-row-item',
        dragClass: 'opacity-40 bg-indigo-50',
    });

    modal.querySelectorAll('[data-close-form-modal]').forEach((el) => {
        el.addEventListener('click', () => {
            modal.classList.add('hidden');
        });
    });

    modal.addEventListener('click', (e) => {
        if (e.target === modal) {
            modal.classList.add('hidden');
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            modal.classList.add('hidden');
            const detailModal = document.getElementById('organization-detail-modal');
            if (detailModal) detailModal.classList.add('hidden');
        }
    });
}

/**
 * 5. 削除確認・実行
 */
function initDeleteAction(baseUrl) {
    const deleteForm = document.getElementById('delete-organization-form');
    if (!deleteForm || !baseUrl) return;

    document.addEventListener('click', async (e) => {
        const trigger = e.target.closest('[data-delete-unit]');
        if (!trigger) return;

        const unitId = trigger.dataset.deleteUnit;
        const unitName = trigger.dataset.unitName || '該当組織';
        if (!unitId) return;

        const confirmed = await confirmDialog(
            `組織「${unitName}」を削除してもよろしいですか？\n※配下に属する子組織もすべて連動して削除されます。`,
            { variant: 'danger', title: '削除の確認', confirmText: '削除する' }
        );
        if (!confirmed) return;

        deleteForm.action = `${baseUrl}/${unitId}`;
        deleteForm.submit();
    });
}
