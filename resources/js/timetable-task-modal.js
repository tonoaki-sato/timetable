import { initCommonCreateModal } from './timetable-task-modal/common-create-modal.js';
import { initSingleTaskModals } from './timetable-task-modal/single-modals.js';
import { initTaskListFilters } from './timetable-task-modal/task-list-filters.js';

document.addEventListener('DOMContentLoaded', () => {
    const openModal = (modalId) => {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
        }
    };

    const closeModal = (modalId) => {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.add('hidden');
            const anyOpen = document.querySelectorAll('[role="dialog"]:not(.hidden)').length > 0;
            if (!anyOpen) {
                document.body.classList.remove('overflow-hidden');
            }
        }
    };

    document.querySelectorAll('.js-modal-close').forEach((el) => {
        el.addEventListener('click', () => {
            const targetId = el.dataset.modalTarget;
            if (targetId) {
                closeModal(targetId);
            }
        });
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            ['task-form-modal', 'task-detail-modal', 'common-create-modal'].forEach(closeModal);
        }
    });

    document.querySelectorAll('.js-task-delete-form').forEach((form) => {
        form.addEventListener('submit', (e) => {
            const title = form.dataset.taskTitle || 'このタスク';
            if (!window.confirm(`「${title}」を削除してもよろしいですか？`)) {
                e.preventDefault();
            }
        });
    });

    const filterState = initTaskListFilters();
    const modalContext = {
        openModal,
        closeModal,
        getActiveFilterLaneId: filterState.getActiveFilterLaneId,
    };

    initSingleTaskModals(modalContext);
    initCommonCreateModal(modalContext);
});
