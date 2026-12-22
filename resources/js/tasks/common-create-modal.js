import { ensureEndAfterStart } from './overlap.js';

/**
 * 共通タスク一括登録モーダルを初期化する
 *
 * @param {{ openModal: (id: string) => void, closeModal: (id: string) => void }} ctx
 */
export function initCommonCreateModal(ctx) {
    const modal = document.getElementById('common-create-modal');
    const openBtn = document.getElementById('open-common-create-modal-btn');
    if (!modal) {
        return;
    }

    const checkboxes = Array.from(modal.querySelectorAll('.js-common-group-checkbox'));
    const countEl = modal.querySelector('#common-selected-count');
    const routineCheckbox = modal.querySelector('#common-task-is-routine');
    const taskTypeHidden = modal.querySelector('#common-task-type-hidden');
    const startDateInput = modal.querySelector('#common-task-start-date');
    const startTimeInput = modal.querySelector('#common-task-start-time');
    const endDateInput = modal.querySelector('#common-task-end-date');
    const endTimeInput = modal.querySelector('#common-task-end-time');

    const updateSelectedCount = () => {
        const count = checkboxes.filter((cb) => cb.checked).length;
        if (countEl) {
            countEl.textContent = `${count}件`;
        }
    };

    openBtn?.addEventListener('click', () => {
        updateSelectedCount();
        ctx.openModal('common-create-modal');
    });

    checkboxes.forEach((cb) => cb.addEventListener('change', updateSelectedCount));

    modal.querySelector('#common-select-fullday-btn')?.addEventListener('click', () => {
        checkboxes.forEach((cb) => {
            cb.checked = cb.dataset.laneType === 'full_day';
        });
        updateSelectedCount();
    });

    modal.querySelector('#common-select-unassigned-btn')?.addEventListener('click', () => {
        checkboxes.forEach((cb) => {
            cb.checked = cb.dataset.laneType === 'unassigned';
        });
        updateSelectedCount();
    });

    modal.querySelector('#common-select-all-btn')?.addEventListener('click', () => {
        checkboxes.forEach((cb) => {
            cb.checked = true;
        });
        updateSelectedCount();
    });

    modal.querySelector('#common-deselect-all-btn')?.addEventListener('click', () => {
        checkboxes.forEach((cb) => {
            cb.checked = false;
        });
        updateSelectedCount();
    });

    routineCheckbox?.addEventListener('change', () => {
        if (taskTypeHidden) {
            taskTypeHidden.value = routineCheckbox.checked ? 'routine' : 'spot';
        }
    });

    const handleStartChange = () => {
        if (startDateInput && startTimeInput && endDateInput && endTimeInput) {
            ensureEndAfterStart(startDateInput, startTimeInput, endDateInput, endTimeInput);
        }
    };

    startDateInput?.addEventListener('change', handleStartChange);
    startTimeInput?.addEventListener('change', handleStartChange);

    updateSelectedCount();

    if (modal.dataset.reopenOnError === '1') {
        ctx.openModal('common-create-modal');
    }
}
