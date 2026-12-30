import { parseJsonDataset } from '../utils/dom.js';
import { openModal } from '../utils/modal.js';

/**
 * スタッフ削除確認モーダル
 */
export function initStaffDeleteModal() {
    const modal = document.getElementById('modal-staff-delete');
    const form = document.getElementById('staff-delete-form');
    const nameEl = document.getElementById('delete-staff-name');

    if (!modal || !form) {
        return;
    }

    document.addEventListener('click', (e) => {
        const deleteBtn = e.target.closest('.btn-delete-staff');
        if (!deleteBtn) {
            return;
        }

        const staff = parseJsonDataset(deleteBtn.closest('tr.staff-row'), 'staff');
        if (!staff) {
            return;
        }

        form.action = staff.destroy_url || '';
        if (nameEl) {
            nameEl.textContent = staff.name || '';
        }
        openModal(modal);
    });
}
