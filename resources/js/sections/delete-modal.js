import { parseJsonDataset } from '../utils/dom.js';
import { openModal } from '../utils/modal.js';

/**
 * 担当班マスター 削除確認モーダル
 */
export function initSectionDeleteModal() {
    const modal = document.getElementById('modal-section-delete');
    const form = document.getElementById('section-delete-form');
    const nameEl = document.getElementById('delete-section-name');
    if (!modal || !form) return;

    document.addEventListener('click', (e) => {
        const deleteBtn = e.target.closest('.btn-delete-section');
        if (!deleteBtn) return;

        const section = parseJsonDataset(deleteBtn, 'section');
        if (!section) return;

        form.action = section.destroy_url || '';
        if (nameEl) nameEl.textContent = section.name || '';
        openModal(modal);
    });
}
