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

    const checkboxes = Array.from(modal.querySelectorAll('.js-common-lane-checkbox'));
    const countBadge = modal.querySelector('#common-selected-count');
    const selectFulldayBtn = modal.querySelector('#common-select-fullday-btn');
    const selectAllBtn = modal.querySelector('#common-select-all-btn');
    const deselectAllBtn = modal.querySelector('#common-deselect-all-btn');
    const routineCheckbox = modal.querySelector('#common-task-is-routine');
    const taskTypeHidden = modal.querySelector('#common-task-type-hidden');
    const startInput = modal.querySelector('#common-task-start');
    const endInput = modal.querySelector('#common-task-end');

    const updateSelectedCount = () => {
        if (!countBadge) {
            return;
        }
        const checkedCount = checkboxes.filter((cb) => cb.checked).length;
        countBadge.textContent = `${checkedCount}班`;
    };

    checkboxes.forEach((cb) => {
        cb.addEventListener('change', updateSelectedCount);
    });

    selectFulldayBtn?.addEventListener('click', () => {
        checkboxes.forEach((cb) => {
            cb.checked = cb.dataset.laneType !== 'time_slot';
        });
        updateSelectedCount();
    });

    selectAllBtn?.addEventListener('click', () => {
        checkboxes.forEach((cb) => {
            cb.checked = true;
        });
        updateSelectedCount();
    });

    deselectAllBtn?.addEventListener('click', () => {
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

    startInput?.addEventListener('change', () => {
        if (startInput && endInput) {
            ensureEndAfterStart(startInput, endInput);
        }
    });

    openBtn?.addEventListener('click', () => {
        updateSelectedCount();
        ctx.openModal('common-create-modal');
    });

    updateSelectedCount();

    if (modal.dataset.reopenOnError === '1') {
        ctx.openModal('common-create-modal');
    }
}
