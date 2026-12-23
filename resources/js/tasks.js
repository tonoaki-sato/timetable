import { initTaskFilters } from './tasks/filter.js';
import { initGroupModals } from './tasks/group-modals.js';
import { initAssignSectionModal } from './tasks/assign-section-modal.js';
import { initSingleTaskModals } from './tasks/single-modals.js';
import { initCommonCreateModal } from './tasks/common-create-modal.js';

function openModal(modalId) {
    const el = document.getElementById(modalId);
    if (!el) {
        return;
    }
    el.classList.remove('hidden');
    document.body.classList.add('overflow-hidden');
}

function closeModal(modalId) {
    const el = document.getElementById(modalId);
    if (!el) {
        return;
    }
    el.classList.add('hidden');
    const anyVisible = Array.from(document.querySelectorAll('[role="dialog"]')).some(
        (dialog) => !dialog.classList.contains('hidden')
    );
    if (!anyVisible) {
        document.body.classList.remove('overflow-hidden');
    }
}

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

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            document.querySelectorAll('[role="dialog"]:not(.hidden)').forEach((dialog) => {
                if (dialog.id) {
                    closeModal(dialog.id);
                }
            });
        }
    });

    document.querySelectorAll('.js-task-delete-form').forEach((form) => {
        form.addEventListener('submit', (e) => {
            const title = form.dataset.taskTitle || 'このタスク';
            if (!window.confirm(`作業タスク「${title}」を削除しますか？`)) {
                e.preventDefault();
            }
        });
    });

    initTaskFilters();
    initGroupModals(ctx);
    initAssignSectionModal(ctx);
    initSingleTaskModals(ctx);
    initCommonCreateModal(ctx);
});
