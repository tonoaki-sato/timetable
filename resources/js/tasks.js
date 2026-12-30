import { closeModal, openModal } from './utils/modal.js';
import { confirmDialog } from './utils/ui.js';
import { initTaskFilters } from './tasks/filter.js';
import { initGroupModals } from './tasks/group-modals.js';
import { initAssignSectionModal } from './tasks/assign-section-modal.js';
import { initSingleTaskModals } from './tasks/single-modals.js';
import { initCommonCreateModal } from './tasks/common-create-modal.js';

document.addEventListener('DOMContentLoaded', () => {
    const ctx = { openModal, closeModal };

    document.querySelectorAll('.js-modal-close').forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetId = btn.dataset.modalTarget;
            if (targetId) {
                closeModal(targetId);
            }
        });
    });

    document.querySelectorAll('.js-task-delete-form').forEach((form) => {
        form.addEventListener('submit', async (e) => {
            if (form.dataset.confirmBypassed === '1') {
                delete form.dataset.confirmBypassed;
                return;
            }
            e.preventDefault();
            const title = form.dataset.taskTitle || 'このタスク';
            const ok = await confirmDialog(`作業タスク「${title}」を削除しますか？`, {
                variant: 'danger',
                confirmText: '削除する',
            });
            if (ok) {
                form.dataset.confirmBypassed = '1';
                form.submit();
            }
        });
    });

    initTaskFilters();
    initGroupModals(ctx);
    initAssignSectionModal(ctx);
    initSingleTaskModals(ctx);
    initCommonCreateModal(ctx);
});
