import { requestJsonResult } from '../utils/api.js';
import { closeModal, openModal } from '../utils/modal.js';
import { confirmDialog, showToast } from '../utils/ui.js';
import { createStaffRowManager } from './staff-rows.js';

/**
 * 組織管理 登録・編集モーダル & 削除確認
 */
export function initOrganizationFormModal(endpoints) {
    const modal = document.getElementById('organization-form-modal');
    const form = document.getElementById('organization-form');
    if (!modal || !form) return;

    const btnOpenCreate = document.getElementById('btn-open-create-modal');
    const staffListContainer = document.getElementById('form-staff-list');
    const btnAddStaffRow = document.getElementById('btn-add-staff-row');
    const errorAlert = document.getElementById('form-error-alert');
    const { clearRows, addStaffRow } = createStaffRowManager(staffListContainer);

    if (btnOpenCreate) {
        btnOpenCreate.addEventListener('click', () => {
            form.reset();
            document.getElementById('form-unit-id').value = '';
            document.getElementById('form-method-override').value = 'POST';
            document.getElementById('form-modal-title').textContent = '組織・係の登録';
            document.getElementById('btn-submit-text').textContent = '登録する';
            form.action = endpoints.storeUrl;
            errorAlert.classList.add('hidden');
            clearRows();

            const parentSelect = document.getElementById('form-parent-id');
            if (parentSelect) {
                Array.from(parentSelect.options).forEach((opt) => {
                    opt.disabled = false;
                });
            }

            openModal(modal);
        });
    }

    document.addEventListener('click', async (e) => {
        const trigger = e.target.closest('[data-open-edit-modal]');
        if (!trigger) return;

        const unitId = trigger.dataset.openEditModal;
        if (!unitId || !endpoints.baseUrl) return;

        try {
            const result = await requestJsonResult(`${endpoints.baseUrl}/${unitId}/edit`, { method: 'GET' });
            if (!result.ok) return;

            const data = result.data;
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

            clearRows();
            if (data.staff && data.staff.length > 0) {
                data.staff.forEach((staff) => {
                    addStaffRow(staff.id);
                });
            }

            openModal(modal);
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

    modal.querySelectorAll('[data-close-form-modal]').forEach((el) => {
        el.addEventListener('click', () => closeModal(modal));
    });

    modal.addEventListener('click', (e) => {
        if (e.target === modal) {
            closeModal(modal);
        }
    });
}

export function initOrganizationDeleteAction(baseUrl) {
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
            { variant: 'danger', title: '削除の確認', confirmText: '削除する' },
        );
        if (!confirmed) return;

        deleteForm.action = `${baseUrl}/${unitId}`;
        deleteForm.submit();
    });
}
